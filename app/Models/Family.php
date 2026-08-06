<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasBlindIndex;
use App\Concerns\WithBlindIndex;
use App\Support\PersonalData;
use Database\Factories\FamilyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * a family card (kartu keluarga).
 *
 * @property int $id
 * @property string $family_card_no
 * @property string $family_card_no_hash
 * @property string $address
 * @property string $hamlet
 * @property string|null $rt
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table('families')]
#[Fillable(['family_card_no', 'address', 'hamlet', 'rt'])]
#[Hidden(['family_card_no_hash'])]
class Family extends Model implements WithBlindIndex
{
    /** @use HasFactory<FamilyFactory> */
    use HasBlindIndex, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    public function blindIndexMap(): array
    {
        return ['family_card_no' => 'family_card_no_hash'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'family_card_no' => 'encrypted',
        ];
    }

    /**
     * @return HasMany<Resident, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(Resident::class);
    }

    public function head(): ?Resident
    {
        return $this->members()
            ->where('family_relationship', 'Kepala Keluarga')
            ->first();
    }

    public function maskedFamilyCardNo(): string
    {
        return PersonalData::maskNik($this->family_card_no);
    }

    /**
     * exact-match lookup through the blind index.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeFamilyCardNo($query, string $familyCardNo): void
    {
        $query->where('family_card_no_hash', PersonalData::index($familyCardNo));
    }
}
