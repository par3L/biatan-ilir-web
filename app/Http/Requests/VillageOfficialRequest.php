<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\VillageOfficial;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * validation for an entry in the village leadership structure (srs f-02.1).
 *
 * the structure is a tree, and the only way to break a tree through a form is
 * to point a branch back at itself. that check lives here rather than in the
 * controller because it is a property of the submitted data, and because the
 * page that renders the structure looks for a single root — a cycle would
 * leave the public page with no head of village at all.
 */
class VillageOfficialRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $official = $this->route('official');
        $currentId = $official instanceof VillageOfficial ? $official->id : null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'position' => ['required', 'string', 'max:120'],
            'supervisor_id' => [
                'nullable',
                'integer',
                Rule::exists('village_officials', 'id'),
                Rule::notIn($currentId === null ? [] : [$currentId]),
                fn (string $attribute, mixed $value, Closure $fail) => $this->rejectCycle($currentId, $value, $fail),
            ],
            'main_duties' => ['nullable', 'string', 'max:1000'],
            'term' => ['nullable', 'string', 'max:40'],
            'office_contact' => ['nullable', 'string', 'max:40'],
            'office_email' => ['nullable', 'email:rfc', 'max:120'],
            'active' => ['boolean'],
            'sort_order' => ['integer', 'min:0', 'max:999'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama perangkat wajib diisi.',
            'position.required' => 'Jabatan wajib diisi.',
            'supervisor_id.not_in' => 'Seorang perangkat tidak dapat menjadi atasan dirinya sendiri.',
            'supervisor_id.exists' => 'Atasan yang dipilih tidak ditemukan.',
            'office_email.email' => 'Format email dinas tidak valid.',
            'photo.image' => 'Foto harus berupa gambar.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    /**
     * walk up from the proposed supervisor; meeting ourselves means the edit
     * would close a loop.
     *
     * @param  Closure(string): mixed  $fail
     */
    private function rejectCycle(?int $currentId, mixed $value, Closure $fail): void
    {
        if ($currentId === null || ! is_numeric($value)) {
            return;
        }

        $seen = [];
        $cursor = (int) $value;

        while ($cursor !== 0 && ! isset($seen[$cursor])) {
            if ($cursor === $currentId) {
                $fail('Perangkat ini sudah menjadi atasan dari pilihan tersebut, sehingga strukturnya akan melingkar.');

                return;
            }

            $seen[$cursor] = true;
            $cursor = (int) VillageOfficial::query()->whereKey($cursor)->value('supervisor_id');
        }
    }
}
