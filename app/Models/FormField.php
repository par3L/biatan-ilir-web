<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One configurable field on a request form.
 *
 * @property int $id
 * @property int $letter_type_id
 * @property string $key
 * @property string $label
 * @property string $type
 * @property bool $required
 * @property string|null $validation_rules
 * @property array<int, string>|null $options
 * @property string|null $hint
 * @property string|null $prefill
 * @property int $sort_order
 */
#[Table('form_fields')]
#[Fillable([
    'letter_type_id', 'key', 'label', 'type', 'required', 'validation_rules',
    'options', 'hint', 'prefill', 'sort_order',
])]
class FormField extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'required' => 'boolean',
            'options' => 'array',
        ];
    }

    /**
     * @return BelongsTo<LetterType, $this>
     */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /**
     * Server-side validation rules for this field. Client-side rules mirror
     * these, but the server is the authority (SRS F-04.5).
     *
     * @return list<string>
     */
    public function rules(): array
    {
        $rules = [$this->required ? 'required' : 'nullable'];

        // Each constraint is its own array element: Laravel only splits a
        // pipe-delimited string when rules are given as a single string, not
        // when they arrive in array form, so `'string|max:255'` as one element
        // would be read as a bogus `string|max` rule.
        $rules = [...$rules, ...match ($this->type) {
            'date' => ['date'],
            'number' => ['numeric'],
            'tel' => ['string', 'max:20'],
            'textarea' => ['string', 'max:2000'],
            default => ['string', 'max:255'],
        }];

        if ($this->type === 'select' && $this->options !== null) {
            $rules[] = 'in:'.implode(',', $this->options);
        }

        if ($this->validation_rules !== null && $this->validation_rules !== '') {
            foreach (explode('|', $this->validation_rules) as $extra) {
                $rules[] = $extra;
            }
        }

        return $rules;
    }
}
