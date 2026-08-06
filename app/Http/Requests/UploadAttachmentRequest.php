<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * validates an uploaded supporting document (srs f-05.1, f-05.7).
 */
class UploadAttachmentRequest extends FormRequest
{
    /**
     * maximum size per file, in kilobytes.
     */
    public const MAX_KB = 5120;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');

        return [
            // `File::types()` inspects the file's actual content, so renaming
            // an executable to .jpg does not get it past validation.
            'file' => [
                'required',
                File::types(['jpg', 'jpeg', 'png', 'pdf'])->max(self::MAX_KB),
            ],
            'requirement_id' => [
                'required',
                Rule::exists('document_requirements', 'id')
                    ->where('letter_type_id', $submission->letter_type_id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas yang akan diunggah.',
            'file.max' => 'Ukuran berkas maksimal 5 MB. Kompres atau foto ulang dengan resolusi lebih kecil.',
            'file.mimes' => 'Format berkas harus JPG, PNG, atau PDF.',
            'requirement_id.exists' => 'Persyaratan yang dipilih tidak sesuai dengan jenis surat ini.',
        ];
    }
}
