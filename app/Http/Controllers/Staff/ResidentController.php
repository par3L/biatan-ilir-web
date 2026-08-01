<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Resident;
use App\Models\Submission;
use App\Rules\NikNotRegistered;
use App\Services\AuditLogger;
use App\Support\PersonalData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The population register (SRS M-06).
 *
 * List views show a masked NIK; the full number appears only on the detail
 * page and that read is written to the audit trail (F-06.10, NF-18).
 */
class ResidentController extends Controller
{
    private const HAMLETS = ['Dusun Ilir Jaya', 'Dusun Sido Mulyo', 'Dusun Muara Baru'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Resident::class);

        $search = $request->string('search')->toString();

        $residents = Resident::query()
            ->with('family:id,family_card_no,hamlet')
            ->when($search !== '', function ($query) use ($search): void {
                // A NIK or KK number is encrypted, so it can only be matched
                // exactly through the blind index. Names use a LIKE search.
                $digits = PersonalData::normalize($search);

                if (preg_match('/^\d{16}$/', $digits) === 1) {
                    $query->where(function ($q) use ($digits): void {
                        $q->where('nik_hash', PersonalData::index($digits))
                            ->orWhereHas('family', fn ($f) => $f->where('family_card_no_hash', PersonalData::index($digits)));
                    });

                    return;
                }

                $query->where('name', 'like', "%{$search}%");
            })
            ->when($request->filled('hamlet'), fn ($q) => $q->where('hamlet', $request->string('hamlet')->toString()))
            ->when($request->filled('gender'), fn ($q) => $q->where('gender', $request->string('gender')->toString()))
            ->when($request->filled('education'), fn ($q) => $q->where('education', $request->string('education')->toString()))
            ->when($request->filled('occupation'), fn ($q) => $q->where('occupation', $request->string('occupation')->toString()))
            ->when($request->filled('marital_status'), fn ($q) => $q->where('marital_status', $request->string('marital_status')->toString()))
            ->when($request->filled('residency_status'), fn ($q) => $q->where('residency_status', $request->string('residency_status')->toString()))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Resident $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'nik' => $item->maskedNik(),
                'gender' => $item->gender,
                'age' => $item->age(),
                'hamlet' => $item->hamlet,
                'rt' => $item->rt,
                'occupation' => $item->occupation,
                'residency_status' => $item->residency_status,
            ]);

        return Inertia::render('staff/residents/Index', [
            'residents' => $residents,
            'filter' => $request->only(['search', 'hamlet', 'gender', 'education', 'occupation', 'marital_status', 'residency_status']),
            'choices' => $this->filterChoices(),
            'statistics' => $this->statistics(),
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
     * Resident detail, including family members and their service history
     * (SRS F-06.4).
     */
    public function show(Resident $resident): Response
    {
        $this->authorize('view', $resident);

        $resident->load('family.members', 'user:id,resident_id,email,account_status');

        // Revealing the full identifier is itself a recorded event.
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
                'family_relationship' => $resident->family_relationship,
                'nationality' => $resident->nationality,
                'address' => $resident->address,
                'hamlet' => $resident->hamlet,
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
                    'relationship' => $member->family_relationship,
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
                    'occupation', 'marital_status', 'family_relationship', 'nationality',
                    'address', 'hamlet', 'rt', 'residency_status',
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
        $old = $resident->only(['name', 'address', 'hamlet', 'rt', 'occupation', 'residency_status']);

        $resident->update($this->withoutFamily($data));
        $this->syncFamily($resident, $data);

        $this->audit->log(
            action: 'resident.update',
            entity: $resident,
            description: "Data warga {$resident->name} diperbarui.",
            oldValues: $old,
            newValues: $resident->only(['name', 'address', 'hamlet', 'rt', 'occupation', 'residency_status']),
        );

        $this->toast('Perubahan data warga tersimpan.');

        return to_route('staff.residents.show', $resident);
    }

    /**
     * Soft delete with a mandatory reason (SRS BR-06).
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
     * Personal-data export must state its purpose, and the export is logged
     * (SRS F-06.8, BR-07).
     */
    public function export(Request $request): RedirectResponse
    {
        $this->authorize('export', Resident::class);

        $data = $request->validate([
            'purpose' => ['required', 'string', 'min:10', 'max:255'],
        ], [
            'purpose.required' => 'Sebutkan tujuan penggunaan data yang diekspor.',
        ]);

        $count = Resident::count();
        $this->audit->logExport('Data warga', $count, $data['purpose']);

        $this->toast("Permintaan ekspor {$count} baris tercatat pada log audit dan akan diproses petugas.", 'info');

        return back();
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
            'family_relationship' => ['nullable', 'string', 'max:40'],
            'nationality' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'hamlet' => ['required', 'string', 'max:60'],
            'rt' => ['nullable', 'string', 'max:10'],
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
                'hamlet' => (string) $data['hamlet'],
                'rt' => $data['rt'] ?? null,
            ]);

        $resident->update(['family_id' => $family->id]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function filterChoices(): array
    {
        return [
            'hamlet' => self::HAMLETS,
            'religion' => ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Kepercayaan'],
            'education' => ['Tidak/Belum Sekolah', 'SD', 'SMP', 'SMA/SMK', 'D3', 'S1', 'S2', 'S3'],
            'occupation' => [
                'Petani/Perkebunan', 'Nelayan', 'Pedagang', 'Karyawan Swasta', 'Wiraswasta',
                'Pegawai Negeri Sipil', 'Mengurus Rumah Tangga', 'Pelajar/Mahasiswa', 'Belum/Tidak Bekerja',
            ],
            'marital_status' => ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'],
            'residency_status' => ['tetap', 'pindah', 'meninggal'],
            'family_relationship' => ['Kepala Keluarga', 'Istri', 'Anak', 'Famili Lain', 'Lainnya'],
        ];
    }

    /**
     * Aggregate figures for the register dashboard (SRS F-06.9).
     *
     * @return array<string, mixed>
     */
    private function statistics(): array
    {
        return [
            'total' => Resident::count(),
            'male' => Resident::where('gender', 'L')->count(),
            'female' => Resident::where('gender', 'P')->count(),
            'families' => Family::count(),
            'by_hamlet' => Resident::query()
                ->selectRaw('hamlet, count(*) as total')
                ->whereNotNull('hamlet')
                ->groupBy('hamlet')
                ->orderBy('hamlet')
                ->get()
                ->map(fn (Resident $row): array => [
                    'label' => (string) $row->hamlet,
                    'total' => (int) $row->getAttribute('total'),
                ])
                ->all(),
        ];
    }
}
