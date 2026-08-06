<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasBlindIndex;
use App\Concerns\WithBlindIndex;
use App\Policies\ResidentPolicy;
use App\Support\PersonalData;
use Database\Factories\ResidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * a resident in the village population register.
 *
 * @property int $id
 * @property int|null $family_id
 * @property string $nik
 * @property string $nik_hash
 * @property string $name
 * @property string|null $birth_place
 * @property Carbon|null $birth_date
 * @property string|null $gender
 * @property string|null $religion
 * @property string|null $education
 * @property string|null $occupation
 * @property string|null $marital_status
 * @property string|null $family_relationship
 * @property string $nationality
 * @property string|null $address
 * @property string|null $hamlet
 * @property string|null $rt
 * @property string $residency_status
 * @property string|null $deletion_reason
 * @property-read Family|null $family
 */
#[Table('residents')]
#[Fillable([
    'family_id', 'nik', 'name', 'birth_place', 'birth_date', 'gender',
    'religion', 'education', 'occupation', 'marital_status', 'family_relationship',
    'nationality', 'address', 'hamlet', 'rt', 'residency_status',
    'died_at', 'moved_at',
])]
#[Hidden(['nik_hash'])]
#[UsePolicy(ResidentPolicy::class)]
class Resident extends Model implements WithBlindIndex
{
    /** @use HasFactory<ResidentFactory> */
    use HasBlindIndex, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    public function blindIndexMap(): array
    {
        return ['nik' => 'nik_hash'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
            'birth_date' => 'date',
            'died_at' => 'date',
            'moved_at' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Family, $this>
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * @return HasOne<User, $this>
     */
    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function maskedNik(): string
    {
        return PersonalData::maskNik($this->nik);
    }

    public function age(): ?int
    {
        return $this->birth_date?->age;
    }

    /**
     * exact-match lookup through the blind index. encrypted columns cannot be
     * searched with like, so partial nik search is deliberately unsupported.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeNik(Builder $query, string $nik): void
    {
        $query->where('nik_hash', PersonalData::index($nik));
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeAlive(Builder $query): void
    {
        $query->where('residency_status', 'tetap');
    }
}
