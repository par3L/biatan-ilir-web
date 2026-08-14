<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Resident;
use App\Models\Submission;
use App\Rules\NikNotRegistered;
use App\Services\AuditLogger;
use App\Services\ResidentExporter;
use App\Services\ResidentImporter;
use App\Support\PersonalData;
use App\Support\ResidentSheet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * the population register (srs m-06).
 *
 * list views show a masked nik; the full number appears only on the detail
 * page and that read is written to the audit trail (f-06.10, nf-18).
 */
class ResidentController extends Controller
{
    /**
     * every rukun tetangga in the village.
     *
     * biatan ilir has no dusun — five rt and nothing above them — so this is
     * the whole of its internal geography, and the register offers exactly
     * these rather than a free-text area field somebody can mistype.
     */
    private const RTS = ['RT 001', 'RT 002', 'RT 003', 'RT 004', 'RT 005'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Resident::class);

        $search = $request->string('search')->toString();

        return Inertia::render('staff/residents/Index', [
            /*
         * deferred: this list is the expensive part of the screen, while the
         * filters and counters around it are cheap. inertia renders the shell
         * first and fetches this on its own straight after, which is what gives
         * the list its skeleton — on first load and on every page or filter
         * change alike. the query lives in a closure so it only runs for that
         * follow-up request.
         */
            'residents' => Inertia::defer(fn () => $this->residentPage($request, $search)),
            'filter' => $request->only(['search', 'rt', 'gender', 'education', 'occupation', 'marital_status', 'residency_status']),
            'choices' => $this->filterChoices(),
            'statistics' => $this->statistics(),
            // the import screen documents itself from the same column contract
            // the importer matches against, so the two can never drift apart.
            'sheet' => ResidentSheet::guide(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Resident::class);

        return Inertia::render('staff/residents/Form', [
            'resident' => null,
            'choices' => $this->filterChoices(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Resident::class);

        $data = $this->validated($request);
        $resident = Resident::create($this->withoutFamily($data));
        $this->syncFamily($resident, $data);

        $this->audit->log('resident.create', $resident, "Data warga {$resident->name} ditambahkan.");
        $this->toast('Data warga tersimpan.');

        return to_route('staff.residents.show', $resident);
    }

    /**
     * resident detail, including family members and their service history
     * (srs f-06.4).
     */
    public function show(Resident $resident): Response
    {
        $this->authorize('view', $resident);

        $resident->load('family.members', 'user:id,resident_id,email,account_status');

        // revealing the full identifier is itself a recorded event.
        $this->audit->logDataAccess($resident, "Membuka data lengkap warga {$resident->name}.");

        $history = Submission::query()
            ->with('letterType:id,name')
            ->where('resident_id', $resident->id)
            ->latest()
            ->take(20)
            ->get()
            ->map(fn (Submission $submission): array => [
                'ticket_no' => $submission->ticket_no,
                'type' => $submission->letterType->name,
                'status_label' => $submission->status->label(),
                'tone' => $submission->status->tone(),
                'icon' => $submission->status->icon(),
                'date' => $submission->created_at?->translatedFormat('d F Y'),
            ]);

        return Inertia::render('staff/residents/Detail', [
            'resident' => [
                'id' => $resident->id,
                'name' => $resident->name,
                'nik' => $resident->nik,
                'birth_place' => $resident->birth_place,
                'birth_date' => $resident->birth_date?->translatedFormat('d F Y'),
                'age' => $resident->age(),
                'gender' => $resident->gender === 'L' ? 'Laki-laki' : 'Perempuan',
                'religion' => $resident->religion,
                'education' => $resident->education,
                'occupation' => $resident->occupation,
                'marital_status' => $resident->marital_status,
                'nationality' => $resident->nationality,
                'address' => $resident->address,
                'rt' => $resident->rt,
                'residency_status' => $resident->residency_status,
                'family_card_no' => $resident->family?->family_card_no,
                'has_account' => $resident->user !== null,
                'account_email' => $resident->user?->email,
            ],
            'family' => $resident->family?->members
                ->reject(fn (Resident $member): bool => $member->id === $resident->id)
                ->map(fn (Resident $member): array => [
                    'id' => $member->id,
                    'name' => $member->name,
                    'nik' => $member->maskedNik(),
                    'age' => $member->age(),
                ])->values(),
            'history' => $history,
        ]);
    }

    public function edit(Resident $resident): Response
    {
        $this->authorize('update', $resident);

        return Inertia::render('staff/residents/Form', [
            'resident' => [
                'id' => $resident->id,
                ...$resident->only([
                    'name', 'birth_place', 'gender', 'religion', 'education',
                    'occupation', 'marital_status', 'nationality',
                    'address', 'rt', 'residency_status',
                ]),
                'nik' => $resident->nik,
                'birth_date' => $resident->birth_date?->toDateString(),
                'family_card_no' => $resident->family?->family_card_no,
            ],
            'choices' => $this->filterChoices(),
        ]);
    }

    public function update(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorize('update', $resident);

        $data = $this->validated($request, $resident);
        $old = $resident->only(['name', 'address', 'rt', 'occupation', 'residency_status']);

        $resident->update($this->withoutFamily($data));
        $this->syncFamily($resident, $data);

        $this->audit->log(
            action: 'resident.update',
            entity: $resident,
            description: "Data warga {$resident->name} diperbarui.",
            oldValues: $old,
            newValues: $resident->only(['name', 'address', 'rt', 'occupation', 'residency_status']),
        );

        $this->toast('Perubahan data warga tersimpan.');

        return to_route('staff.residents.show', $resident);
    }

    /**
     * soft delete with a mandatory reason (srs br-06).
     */
    public function destroy(Request $request, Resident $resident): RedirectResponse
    {
        $this->authorize('delete', $resident);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'reason.required' => 'Sebutkan alasan penghapusan data.',
        ]);

        $resident->update(['deletion_reason' => $data['reason']]);
        $this->audit->log('resident.delete', $resident, "Data warga {$resident->name} dihapus. Alasan: {$data['reason']}");
        $resident->delete();

        $this->toast('Data warga dinonaktifkan dari daftar.', 'info');

        return to_route('staff.residents.index');
    }

    /**
     * personal-data export must state its purpose, and the export is logged
     * (srs f-06.8, br-07).
     *
     * the file follows whatever search and filters the operator had applied, so
     * "ekspor" means "give me what I am looking at" rather than "give me the
     * whole register" — the narrower the export, the less personal data leaves
     * the building.
     */
    public function export(Request $request, ResidentExporter $exporter): BinaryFileResponse
    {
        $this->authorize('export', Resident::class);

        $data = $request->validate([
            'purpose' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'purpose.required' => 'Sebutkan tujuan penggunaan data yang diekspor.',
        ]);

        $query = $this->registerQuery($request, $request->string('search')->toString());
        $count = (clone $query)->count();

        // logged before the file is built, so an export that fails halfway
        // still leaves a trace that somebody asked for the data.
        $this->audit->logExport('Data warga', $count, $data['purpose']);

        $path = $exporter->write($query);

        return response()
            ->download($path, sprintf('data-warga-%s.xlsx', now()->format('Ymd-His')))
            ->deleteFileAfterSend();
    }

    /**
     * the empty spreadsheet an operator fills in before importing.
     */
    public function template(ResidentExporter $exporter): BinaryFileResponse
    {
        $this->authorize('create', Resident::class);

        return response()
            ->download($exporter->template(), 'template-import-warga.xlsx')
            ->deleteFileAfterSend();
    }

    /**
     * bulk-load the register from a spreadsheet (srs f-06.2).
     *
     * the response is deliberately shaped like a report rather than a yes/no:
     * on failure the operator gets the spreadsheet row number and the reason
     * for every rejected row, because "impor gagal" alone would leave them
     * guessing at a file they cannot see from here.
     */
    public function import(Request $request, ResidentImporter $importer): RedirectResponse
    {
        $this->authorize('create', Resident::class);

        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx,csv,txt'],
        ], [
            'file.required' => 'Pilih berkas .xlsx atau .csv terlebih dahulu.',
            'file.mimes' => 'Format berkas harus .xlsx atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        try {
            $result = $importer->import($file->getRealPath(), (string) $file->getClientOriginalExtension());
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        Inertia::flash('importResult', $result->toArray());

        // a missing required column is not a bad row — it is the wrong file, or
        // a header the office renamed. nothing is imported and the operator
        // stays on the upload dialog with the column names in front of them.
        if ($result->missingColumns !== []) {
            $this->toast('Kolom wajib tidak ditemukan. Periksa judul kolom pada berkas.', 'error');

            return back();
        }

        if ($result->nothingUsable()) {
            $this->toast('Tidak ada baris yang dapat diimpor. Periksa daftar di bawah.', 'error');

            return back();
        }

        if ($result->partial()) {
            // deliberately a warning rather than a success: rows were dropped,
            // and an operator who reads only the toast still needs to know that
            // before they close the dialog and assume the register is complete.
            $this->toast(
                "{$result->imported} data warga diimpor, {$result->skipped()} baris dilewati.",
                'warning',
            );

            return back();
        }

        $this->toast("{$result->imported} data warga berhasil diimpor.");

        return to_route('staff.residents.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Resident $resident = null): array
    {
        return $request->validate([
            'nik' => [
                'required', 'string', 'digits:16',
                new NikNotRegistered(Resident::class, $resident?->id, 'NIK ini sudah terdaftar pada data warga lain.'),
            ],
            'name' => ['required', 'string', 'max:120'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'religion' => ['nullable', 'string', 'max:30'],
            'education' => ['nullable', 'string', 'max:40'],
            'occupation' => ['nullable', 'string', 'max:60'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'nationality' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'rt' => ['required', Rule::in(self::RTS)],
            'residency_status' => ['required', Rule::in(['tetap', 'pindah', 'meninggal'])],
            'family_card_no' => ['nullable', 'string', 'digits:16'],
        ], [
            'nik.digits' => 'NIK harus terdiri dari 16 angka.',
            'family_card_no.digits' => 'Nomor Kartu Keluarga harus terdiri dari 16 angka.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withoutFamily(array $data): array
    {
        unset($data['family_card_no']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncFamily(Resident $resident, array $data): void
    {
        $familyCardNo = $data['family_card_no'] ?? null;

        if (! is_string($familyCardNo) || $familyCardNo === '') {
            return;
        }

        $family = Family::query()->familyCardNo($familyCardNo)->first()
            ?? Family::create([
                'family_card_no' => $familyCardNo,
                'address' => (string) ($data['address'] ?? '-'),
                'rt' => (string) $data['rt'],
            ]);

        $resident->update(['family_id' => $family->id]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function filterChoices(): array
    {
        return [
            'rt' => self::RTS,
            'religion' => ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan'],
            'education' => ['Tidak/Belum Sekolah', 'SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3'],
            'occupation' => [
                'Petani/Perkebunan', 'Nelayan', 'Pedagang', 'Karyawan Swasta', 'Wiraswasta',
                'Pegawai Negeri Sipil', 'Mengurus Rumah Tangga', 'Pelajar/Mahasiswa', 'Belum/Tidak Bekerja',
            ],
            'marital_status' => ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'],
            'residency_status' => ['tetap', 'pindah', 'meninggal'],
        ];
    }

    /**
     * aggregate figures for the register dashboard (srs f-06.9).
     *
     * @return array<string, mixed>
     */
    private function statistics(): array
    {
        // total, male and female are three readings of the same scan, so they
        // are taken in one pass rather than as three separate `count(*)`.
        $totals = Resident::query()
            ->selectRaw(
                'count(*) as total,'
                .' sum(case when gender = ? then 1 else 0 end) as male,'
                .' sum(case when gender = ? then 1 else 0 end) as female',
                ['L', 'P'],
            )
            ->first();

        return [
            'total' => (int) ($totals->total ?? 0),
            'male' => (int) ($totals->male ?? 0),
            'female' => (int) ($totals->female ?? 0),
            'families' => Family::count(),
            'by_rt' => Resident::query()
                ->selectRaw('rt, count(*) as total')
                ->whereNotNull('rt')
                ->groupBy('rt')
                ->orderBy('rt')
                ->get()
                ->map(fn (Resident $row): array => [
                    'label' => (string) $row->rt,
                    'total' => (int) $row->getAttribute('total'),
                ])
                ->all(),
        ];
    }

    /**
     * one page of the resident register, already presented for the table.
     *
     * a method rather than an inline closure so the return type can be written
     * down: the paginator's value template is invariant, and `through()` swaps
     * each model for an array, so without a declared type phpstan cannot accept
     * the closure's own inferred shape.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function residentPage(Request $request, string $search)
    {
        return $this->registerQuery($request, $search)
            ->with('family:id,family_card_no,rt')
            // id breaks the tie: two residents sharing a name would otherwise
            // be ordered however the database felt like it that request, and a
            // row can drift between pages as the operator pages through.
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through($this->presentResidentRow(...));
    }

    /**
     * the register narrowed by the operator's current search and filters.
     *
     * shared by the list and the export so that "ekspor" always means the rows
     * on screen. keeping one definition also keeps the two from drifting: a
     * filter added to the table would otherwise silently widen every export.
     *
     * @return Builder<Resident>
     */
    private function registerQuery(Request $request, string $search): Builder
    {
        return Resident::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                // a nik or kk number is encrypted, so it can only be matched
                // exactly through the blind index. names use a like search.
                $digits = PersonalData::normalize($search);

                if (preg_match('/^\d{16}$/', $digits) === 1) {
                    $query->where(function (Builder $q) use ($digits): void {
                        $q->where('nik_hash', PersonalData::index($digits))
                            ->orWhereHas('family', fn ($f) => $f->where('family_card_no_hash', PersonalData::index($digits)));
                    });

                    return;
                }

                $query->where('name', 'like', "%{$search}%");
            })
            ->when($request->filled('rt'), fn (Builder $q) => $q->where('rt', $request->string('rt')->toString()))
            ->when($request->filled('gender'), fn (Builder $q) => $q->where('gender', $request->string('gender')->toString()))
            ->when($request->filled('education'), fn (Builder $q) => $q->where('education', $request->string('education')->toString()))
            ->when($request->filled('occupation'), fn (Builder $q) => $q->where('occupation', $request->string('occupation')->toString()))
            ->when($request->filled('marital_status'), fn (Builder $q) => $q->where('marital_status', $request->string('marital_status')->toString()))
            ->when($request->filled('residency_status'), fn (Builder $q) => $q->where('residency_status', $request->string('residency_status')->toString()));
    }

    /**
     * present a resident for the table.
     *
     * @return array<string, mixed>
     */
    private function presentResidentRow(Resident $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'nik' => $item->maskedNik(),
            'gender' => $item->gender,
            'age' => $item->age(),
            'rt' => $item->rt,
            'occupation' => $item->occupation,
            'residency_status' => $item->residency_status,
        ];
    }
}
