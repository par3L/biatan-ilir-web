<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Support\PersonalData;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps the blind-index column of an encrypted identifier in sync.
 *
 * Encrypted columns cannot be searched or constrained, so each one is paired
 * with a keyed hash. Maintaining that pairing here means no caller can forget
 * it and write a row that is impossible to look up.
 */
trait HasBlindIndex
{
    public static function bootHasBlindIndex(): void
    {
        static::saving(function (Model $model): void {
            if (! $model instanceof WithBlindIndex) {
                return;
            }

            foreach ($model->blindIndexMap() as $column => $indexColumn) {
                if (! $model->isDirty($column)) {
                    continue;
                }

                $value = $model->getAttribute($column);

                $model->setAttribute(
                    $indexColumn,
                    ($value === null || $value === '') ? null : PersonalData::index((string) $value),
                );
            }
        });
    }

    /**
     * Plaintext column => blind-index column.
     *
     * @return array<string, string>
     */
    abstract public function blindIndexMap(): array;
}
