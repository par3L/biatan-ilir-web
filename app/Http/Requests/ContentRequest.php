<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ContentType;
use App\Models\Content;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * validates a piece of public content authored by staff publikasi
 * (srs f-01.7). used for both creation and editing.
 */
class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // the /publikasi routes are already gated to publishing staff.
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $content = $this->route('content');
        $ignoreId = $content instanceof Content ? $content->id : null;

        return [
            'type' => ['required', Rule::enum(ContentType::class)],
            'title' => ['required', 'string', 'max:200'],
            // optional: derived from the title when left blank. must stay unique
            // because it is the public url of the article.
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('contents', 'slug')->ignore($ignoreId)],
            'summary' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'max:4096'],
            'remove_image' => ['boolean'],
            // free-form key/value facts shown on product & tourism detail pages
            // (producer, price, opening hours…). news rarely uses these.
            'meta' => ['array'],
            'meta.*.key' => ['required_with:meta.*.value', 'nullable', 'string', 'max:60'],
            'meta.*.value' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'summary.required' => 'Tuliskan ringkasan singkat untuk kartu dan pratinjau.',
            'body.required' => 'Isi konten tidak boleh kosong.',
            'slug.unique' => 'Slug ini sudah dipakai konten lain. Pilih yang lain.',
            'image.image' => 'Berkas harus berupa gambar (JPG, PNG, atau WebP).',
            'image.max' => 'Ukuran gambar maksimal 4 MB.',
        ];
    }

    /**
     * collapse the key/value repeater into the stored `meta` map, dropping any
     * blank rows. returns null when nothing meaningful was entered.
     *
     * @return array<string, string>|null
     */
    public function metaMap(): ?array
    {
        /** @var list<array{key?: string|null, value?: string|null}> $rows */
        $rows = $this->validated()['meta'] ?? [];

        $map = [];
        foreach ($rows as $row) {
            $key = trim((string) ($row['key'] ?? ''));
            $value = trim((string) ($row['value'] ?? ''));

            if ($key !== '' && $value !== '') {
                $map[$key] = $value;
            }
        }

        return $map === [] ? null : $map;
    }
}
