<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A village officer shown on the public leadership page (SRS F-02.1, F-02.2).
 *
 * Only official service contacts are stored here — publishing a personal
 * number would breach data minimisation (BR-03).
 *
 * @property int $id
 * @property string $name
 * @property string $position
 * @property int|null $supervisor_id
 * @property string|null $photo
 * @property string|null $main_duties
 * @property string|null $term
 * @property string|null $office_contact
 * @property string|null $office_email
 * @property bool $active
 * @property int $sort_order
 * @property-read Collection<int, VillageOfficial> $subordinates
 */
#[Table('village_officials')]
#[Fillable([
    'name', 'position', 'supervisor_id', 'photo', 'main_duties', 'term',
    'office_contact', 'office_email', 'active', 'sort_order',
])]
class VillageOfficial extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /**
     * @return BelongsTo<VillageOfficial, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    /**
     * @return HasMany<VillageOfficial, $this>
     */
    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'supervisor_id')->orderBy('sort_order');
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
