<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\FormField;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * validates a request form against its configured schema (srs f-04.5).
 *
 * the client mirrors these rules for immediate feedback, but the server builds
 * them from the same `form_fields` rows that generated the form, so a tampered
 * payload cannot slip past.
 */
class StoreSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // route-level policies handle authorisation; see SubmissionController.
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

        // the json api creates against the collection, so the service is named
        // in the body. the web flow puts it in the url, and an update reads it
        // from the submission itself — in those cases the field is absent.
        if ($this->route('letterType') === null && $this->route('submission') === null) {
            $rules['letter_type'] = [
                'required',
                'string',
                Rule::exists('letter_types', 'slug')->where('active', true),
            ];
        }

        $letterType = $this->resolveLetterType();

        if ($letterType !== null) {
            foreach ($letterType->fields as $field) {
                $rules['form_data.'.$field->key] = $field->rules();
            }
        }

        return $rules;
    }

    /**
     * field labels come from the schema, so error messages name the field the
     * citizen actually sees rather than `form_data.business_name`.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $labels = ['purpose' => 'keperluan', 'letter_type' => 'jenis surat'];
        $letterType = $this->resolveLetterType();

        if ($letterType === null) {
            return $labels;
        }

        foreach ($letterType->fields as $field) {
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
     * only answers to configured fields are kept — anything else in the payload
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

    /**
     * the service this request is for. only call once validation has passed —
     * {@see self::resolveLetterType()} is the nullable form used while the rules
     * are still being built.
     */
    public function letterType(): LetterType
    {
        $type = $this->resolveLetterType();

        if ($type === null) {
            // unreachable after validation: `letter_type` is required and must
            // match an active service whenever it is not already in the route.
            throw new InvalidArgumentException('Jenis surat tidak dapat ditentukan dari permintaan ini.');
        }

        return $type;
    }

    /**
     * resolve the service from, in order: the route (web flow), the submission
     * being edited, or the `letter_type` slug in the body (json api create).
     * returns null when it cannot be determined, so validation can report it
     * instead of the request failing with a 500.
     */
    public function resolveLetterType(): ?LetterType
    {
        $type = $this->route('letterType');

        if ($type instanceof LetterType) {
            return $type->loadMissing('fields');
        }

        $submission = $this->route('submission');

        if ($submission instanceof Submission) {
            return $submission->letterType->loadMissing('fields');
        }

        $slug = $this->input('letter_type');

        if (! is_string($slug) || $slug === '') {
            return null;
        }

        return LetterType::query()
            ->active()
            ->with('fields')
            ->where('slug', $slug)
            ->first();
    }

    /**
     * clean every submitted answer before it can reach a letter.
     *
     * this is not cosmetic. these values are interpolated into the body of an
     * official document, so text a citizen types here is text the letter
     * appears to assert. two things are stripped:
     *
     * - invisible characters. `\p{C}` covers control and format codepoints,
     *   including the bidirectional overrides that can make rendered text read
     *   differently from the text that was stored and approved.
     * - line breaks in `purpose`, which the template embeds mid-sentence.
     *   left alone, "sekolah.\n\nYang bersangkutan berhak menerima bantuan
     *   Rp50.000.000." renders as an extra paragraph in the issued letter,
     *   indistinguishable from wording the village actually wrote.
     *
     * answers to configured fields keep their line breaks — a textarea field is
     * allowed to be a paragraph — but lose the invisible characters.
     */
    protected function prepareForValidation(): void
    {
        $purpose = $this->input('purpose');

        if (is_string($purpose)) {
            $this->merge(['purpose' => self::singleLine($purpose)]);
        }

        $data = $this->input('form_data');

        if (is_array($data)) {
            $this->merge([
                'form_data' => array_map(
                    fn (mixed $value): mixed => is_string($value) ? trim(self::stripInvisible($value, keepBreaks: true)) : $value,
                    $data,
                ),
            ]);
        }
    }

    /**
     * collapse a value to a single trimmed line.
     */
    private static function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', self::stripInvisible($value)));
    }

    /**
     * remove control and format codepoints, optionally sparing line breaks.
     */
    private static function stripInvisible(string $value, bool $keepBreaks = false): string
    {
        $pattern = $keepBreaks ? '/[^\P{C}\n]+/u' : '/\p{C}+/u';

        return (string) preg_replace($pattern, $keepBreaks ? '' : ' ', $value);
    }

    /**
     * values used to pre-fill the form from the population register (f-04.3).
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
