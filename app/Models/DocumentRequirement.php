<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A document a citizen must attach for a given letter type.
 *
 * @property int $id
 * @property int $letter_type_id
 * @property string $name
 * @property string|null $note
 * @property bool $required
 * @property int $sort_order
 */
#[Table('document_requirements')]
#[Fillable(['letter_type_id', 'name', 'note', 'required', 'sort_order'])]
class DocumentRequirement extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }

    /**
     * @return BelongsTo<LetterType, $this>
     */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'requirement_id');
    }
}
