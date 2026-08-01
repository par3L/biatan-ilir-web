<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\LetterNumbering;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Sequence counter per year and classification code.
 *
 * Only {@see LetterNumbering} touches this table, and always
 * inside a locked transaction.
 *
 * @property int $id
 * @property int $year
 * @property string $classification_code
 * @property int $last_sequence
 */
#[Table('number_sequences')]
#[Fillable(['year', 'classification_code', 'last_sequence'])]
class NumberSequence extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_sequence' => 'integer',
        ];
    }
}
