<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OfficialPosition;
use App\Support\PortalCache;
use Database\Factories\LetterTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * a letter the office can issue, described entirely as data so a new service
 * can be added without a code change (srs f-04.2, nf-21).
 *
 * @property int $id
 * @property string $code
 * @property string $slug
 * @property string $name
 * @property string $description
 * @property string|null $legal_basis
 * @property string $classification_code
 * @property int $estimated_days
 * @property int $fee
 * @property string|null $responsible_unit
 * @property OfficialPosition $signer_position
 * @property string $icon
 * @property string $body_template
 * @property bool $active
 * @property int $sort_order
 * @property-read Collection<int, FormField> $fields
 * @property-read Collection<int, DocumentRequirement> $requirements
 */
#[Table('letter_types')]
#[Fillable([
    'code', 'slug', 'name', 'description', 'legal_basis', 'classification_code',
    'estimated_days', 'fee', 'responsible_unit', 'signer_position', 'icon', 'body_template',
    'active', 'sort_order',
])]
class LetterType extends Model
{
    /** @use HasFactory<LetterTypeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'estimated_days' => 'integer',
            'fee' => 'integer',
            'signer_position' => OfficialPosition::class,
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<FormField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<DocumentRequirement, $this>
     */
    public function requirements(): HasMany
    {
        return $this->hasMany(DocumentRequirement::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    /**
     * say "gratis" explicitly when nothing is charged (content guide §7).
     */
    public function feeLabel(): string
    {
        return $this->fee === 0
            ? 'Gratis'
            : 'Rp '.number_format($this->fee, 0, ',', '.');
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * the landing page caches its six services, so adding, editing, hiding or
     * removing a letter type must drop that cache to keep the portal in step.
     */
    protected static function booted(): void
    {
        static::saved(fn () => PortalCache::flush(PortalCache::HOME_SERVICES));
        static::deleted(fn () => PortalCache::flush(PortalCache::HOME_SERVICES));
    }
}
