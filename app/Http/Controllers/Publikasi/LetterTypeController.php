<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publikasi;

use App\Enums\OfficialPosition;
use App\Http\Controllers\Controller;
use App\Models\LetterType;
use App\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the letter-service catalogue behind /services (srs f-02).
 *
 * a service is more than a description: it carries the requirements a citizen
 * must attach and the questions they are asked, so this screen edits all three
 * together. changing them here changes the public catalogue, the request form
 * and the checklist the operator verifies against, which is why every save is
 * written to the audit trail.
 *
 * deleting is deliberately restricted. a type with submissions against it is
 * part of the record of letters already issued, so it can only be deactivated —
 * that hides it from the catalogue while leaving the history intact.
 */
class LetterTypeController extends Controller
{
    /** the input types the request form knows how to render. */
    private const FIELD_TYPES = ['text', 'textarea', 'number', 'date', 'select'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        return Inertia::render('publikasi/LetterTypes', [
            'types' => Inertia::defer(fn () => $this->catalogue($request)),
            'filter' => ['search' => $request->string('search')->toString()],
            'counts' => [
                'total' => LetterType::query()->count(),
                'active' => LetterType::query()->where('active', true)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('publikasi/LetterTypeForm', [
            'letterType' => null,
            'options' => $this->options(),
        ]);
    }

    public function edit(LetterType $letterType): Response
    {
        $letterType->load(['requirements' => fn ($q) => $q->orderBy('sort_order'), 'fields' => fn ($q) => $q->orderBy('sort_order')]);

        return Inertia::render('publikasi/LetterTypeForm', [
            'letterType' => [
                'id' => $letterType->id,
                ...$letterType->only([
                    'code', 'slug', 'name', 'description', 'legal_basis', 'classification_code',
                    'estimated_days', 'fee', 'responsible_unit', 'icon', 'body_template',
                    'active', 'sort_order',
                ]),
                'signer_position' => $letterType->signer_position->value,
                'requirements' => $letterType->requirements
                    ->map(fn ($r): array => [
                        'name' => $r->name,
                        'note' => $r->note,
                        'required' => (bool) $r->required,
                    ])->values()->all(),
                'fields' => $letterType->fields
                    ->map(fn ($f): array => [
                        'key' => $f->key,
                        'label' => $f->label,
                        'type' => $f->type,
                        'required' => (bool) $f->required,
                        'hint' => $f->hint,
                        'options' => implode(', ', (array) ($f->options ?? [])),
                    ])->values()->all(),
            ],
            'options' => $this->options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $letterType = LetterType::create($this->attributes($data));
        $this->syncChildren($letterType, $data);

        $this->audit->log('letter_type.create', $letterType, "Jenis surat {$letterType->name} ditambahkan.");
        $this->toast('Jenis surat ditambahkan.');

        return to_route('publikasi.letter-types.index');
    }

    public function update(Request $request, LetterType $letterType): RedirectResponse
    {
        $data = $this->validated($request, $letterType);
        $letterType->update($this->attributes($data));
        $this->syncChildren($letterType, $data);

        $this->audit->log('letter_type.update', $letterType, "Jenis surat {$letterType->name} diperbarui.");
        $this->toast('Jenis surat diperbarui.');

        return to_route('publikasi.letter-types.index');
    }

    /**
     * show or hide a service without touching the letters already issued.
     */
    public function toggle(LetterType $letterType): RedirectResponse
    {
        $letterType->update(['active' => ! $letterType->active]);

        $this->audit->log(
            'letter_type.update',
            $letterType,
            $letterType->active
                ? "Jenis surat {$letterType->name} ditampilkan di portal."
                : "Jenis surat {$letterType->name} disembunyikan dari portal.",
        );
        $this->toast($letterType->active ? 'Jenis surat ditampilkan.' : 'Jenis surat disembunyikan.');

        return back();
    }

    public function destroy(LetterType $letterType): RedirectResponse
    {
        // a type with history is evidence of letters already issued; removing it
        // would orphan those records, so it may only be hidden.
        if ($letterType->submissions()->exists()) {
            $this->toast('Jenis surat ini sudah pernah diajukan warga, jadi tidak dapat dihapus. Sembunyikan saja dari portal.', 'error');

            return back();
        }

        $name = $letterType->name;
        $letterType->delete();

        $this->audit->log('letter_type.delete', description: "Jenis surat {$name} dihapus.");
        $this->toast('Jenis surat dihapus.');

        return to_route('publikasi.letter-types.index');
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function catalogue(Request $request)
    {
        return LetterType::query()
            ->withCount('submissions')
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through($this->presentRow(...));
    }

    /**
     * @return array<string, mixed>
     */
    private function presentRow(LetterType $type): array
    {
        return [
            'id' => $type->id,
            'code' => $type->code,
            'slug' => $type->slug,
            'name' => $type->name,
            'description' => $type->description,
            'estimated_days' => $type->estimated_days,
            'fee' => $type->feeLabel(),
            'active' => (bool) $type->active,
            'signer' => $type->signer_position->label(),
            'submissions' => $type->submissions_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'fieldTypes' => array_map(
                fn (string $type): array => ['value' => $type, 'label' => match ($type) {
                    'text' => 'Teks singkat',
                    'textarea' => 'Teks panjang',
                    'number' => 'Angka',
                    'date' => 'Tanggal',
                    'select' => 'Pilihan',
                }],
                self::FIELD_TYPES,
            ),
            'signerPositions' => OfficialPosition::options(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?LetterType $letterType = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('letter_types', 'code')->ignore($letterType?->id)],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-]+$/', Rule::unique('letter_types', 'slug')->ignore($letterType?->id)],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1000'],
            'legal_basis' => ['nullable', 'string', 'max:500'],
            'classification_code' => ['nullable', 'string', 'max:40'],
            'estimated_days' => ['required', 'integer', 'min:0', 'max:60'],
            'fee' => ['required', 'integer', 'min:0'],
            'responsible_unit' => ['nullable', 'string', 'max:120'],
            'signer_position' => ['required', Rule::enum(OfficialPosition::class)],
            'icon' => ['nullable', 'string', 'max:60'],
            'body_template' => ['nullable', 'string', 'max:8000'],
            'active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],

            'requirements' => ['array', 'max:20'],
            'requirements.*.name' => ['required', 'string', 'max:160'],
            'requirements.*.note' => ['nullable', 'string', 'max:300'],
            'requirements.*.required' => ['boolean'],

            'fields' => ['array', 'max:20'],
            'fields.*.key' => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9_]*$/'],
            'fields.*.label' => ['required', 'string', 'max:160'],
            'fields.*.type' => ['required', Rule::in(self::FIELD_TYPES)],
            'fields.*.required' => ['boolean'],
            'fields.*.hint' => ['nullable', 'string', 'max:300'],
            'fields.*.options' => ['nullable', 'string', 'max:600'],
        ], [
            'slug.regex' => 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.',
            'fields.*.key.regex' => 'Kunci kolom diawali huruf kecil dan hanya boleh huruf, angka, dan garis bawah.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'code' => $data['code'],
            // an omitted or empty slug is derived from the name, so the office
            // never has to think about urls; a supplied one is kept as typed.
            // note the key is absent entirely when the field is not submitted,
            // so this reads with `??` rather than comparing against null.
            'slug' => ($data['slug'] ?? '') !== '' ? $data['slug'] : Str::slug($data['name']),
            'name' => $data['name'],
            // only legal_basis and responsible_unit are nullable in the schema;
            // the rest are NOT NULL, so an omitted field becomes an empty string
            // rather than a constraint violation. `icon` keeps the table default
            // so a service always has something to draw.
            'description' => $data['description'] ?? '',
            'legal_basis' => $data['legal_basis'] ?? null,
            'classification_code' => $data['classification_code'] ?? '',
            'estimated_days' => $data['estimated_days'],
            'fee' => $data['fee'],
            'responsible_unit' => $data['responsible_unit'] ?? null,
            'signer_position' => $data['signer_position'],
            'icon' => ($data['icon'] ?? '') !== '' ? $data['icon'] : 'file-text',
            'body_template' => $data['body_template'] ?? '',
            'active' => $data['active'] ?? false,
            'sort_order' => $data['sort_order'],
        ];
    }

    /**
     * bring the requirements and questions in line with what the form submitted.
     *
     * requirements are matched on their name and only the ones the editor
     * actually removed are deleted. they used to be dropped and rebuilt on
     * every save, and `attachments.requirement_id` is `null on delete` — so
     * saving any edit at all, a reworded description included, cut every file
     * already uploaded for this service loose from the requirement it
     * satisfied. requests sitting in the queue then reported their documents
     * missing, and a citizen asked to replace one file could no longer resubmit
     * at all, because nothing counted as uploaded any more.
     *
     * questions are still rebuilt: answers are stored on the submission itself,
     * keyed by the field key, so no row points at a `form_fields` id.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncChildren(LetterType $letterType, array $data): void
    {
        $kept = [];

        foreach (array_values($data['requirements'] ?? []) as $order => $requirement) {
            $kept[] = $letterType->requirements()->updateOrCreate(
                ['name' => $requirement['name']],
                [
                    'note' => $requirement['note'] ?? null,
                    'required' => $requirement['required'] ?? true,
                    'sort_order' => $order + 1,
                ],
            )->id;
        }

        $letterType->requirements()->whereNotIn('id', $kept)->delete();

        $letterType->fields()->delete();
        foreach (array_values($data['fields'] ?? []) as $order => $field) {
            $options = trim((string) ($field['options'] ?? ''));

            $letterType->fields()->create([
                'key' => $field['key'],
                'label' => $field['label'],
                'type' => $field['type'],
                'required' => $field['required'] ?? true,
                'hint' => $field['hint'] ?? null,
                // stored as a list; the editor takes them comma separated.
                'options' => $field['type'] === 'select' && $options !== ''
                    ? array_values(array_filter(array_map('trim', explode(',', $options))))
                    : null,
                'sort_order' => $order + 1,
            ]);
        }
    }
}
