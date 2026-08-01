<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\FormField;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a request form against its configured schema (SRS F-04.5).
 *
 * The client mirrors these rules for immediate feedback, but the server builds
 * them from the same `form_fields` rows that generated the form, so a tampered
 * payload cannot slip past.
 */
class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route-level policies handle authorisation; see SubmissionController.
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'purpose' => ['required', 'string', 'min:5', 'max:500'],
            'form_data' => ['array'],
        ];

        foreach ($this->letterType()->fields as $field) {
            $rules['form_data.'.$field->key] = $field->rules();
        }

        return $rules;
    }

    /**
     * Field labels come from the schema, so error messages name the field the
     * citizen actually sees rather than `form_data.business_name`.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $labels = ['purpose' => 'keperluan'];

        foreach ($this->letterType()->fields as $field) {
            $labels['form_data.'.$field->key] = mb_strtolower($field->label);
        }

        return $labels;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'purpose.required' => 'Tuliskan untuk apa surat ini akan digunakan.',
            'purpose.min' => 'Tuliskan keperluan sedikit lebih jelas, minimal 5 karakter.',
        ];
    }

    /**
     * Only answers to configured fields are kept — anything else in the payload
     * is discarded rather than stored.
     *
     * @return array<string, mixed>
     */
    public function formData(): array
    {
        $keys = $this->letterType()->fields->pluck('key')->all();

        /** @var array<string, mixed> $filled */
        $filled = $this->validated()['form_data'] ?? [];

        return array_intersect_key($filled, array_flip($keys));
    }

    public function letterType(): LetterType
    {
        $type = $this->route('letterType');

        if ($type instanceof LetterType) {
            return $type->loadMissing('fields');
        }

        /** @var Submission $submission */
        $submission = $this->route('submission');

        return $submission->letterType->loadMissing('fields');
    }

    /**
     * Trim every submitted answer so stray whitespace never reaches a letter.
     */
    protected function prepareForValidation(): void
    {
        $data = $this->input('form_data');

        if (is_array($data)) {
            $this->merge([
                'form_data' => array_map(
                    fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
                    $data,
                ),
            ]);
        }
    }

    /**
     * Values used to pre-fill the form from the population register (F-04.3).
     *
     * @return array<string, string>
     */
    public static function prefill(FormField $field, ?Resident $resident): array
    {
        if ($resident === null || $field->prefill === null) {
            return [];
        }

        $value = $resident->getAttribute($field->prefill);

        return is_scalar($value) ? [$field->key => (string) $value] : [];
    }
}
