<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A published statistic.
 *
 * `source` and `updated_on` are not optional: a number without its source and
 * date is the fastest way to lose a reader's trust
 * (design system §4, SRS BR-02).
 *
 * @property int $id
 * @property string $label
 * @property string $value
 * @property string|null $unit
 * @property string|null $delta
 * @property string $source
 * @property Carbon $updated_on
 * @property string $category
 * @property bool $public
 * @property int $sort_order
 */
#[Table('village_statistics')]
#[Fillable([
    'label', 'value', 'unit', 'delta', 'source', 'updated_on',
    'category', 'public', 'sort_order',
])]
class VillageStatistic extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'updated_on' => 'date',
            'public' => 'boolean',
        ];
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublic(Builder $query): void
    {
        $query->where('public', true);
    }
}
