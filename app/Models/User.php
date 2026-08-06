<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Concerns\HasBlindIndex;
use App\Concerns\WithBlindIndex;
use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Support\PersonalData;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $username
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Role $role
 * @property AccountStatus $account_status
 * @property string|null $nik
 * @property string|null $nik_hash
 * @property string|null $phone
 * @property int|null $resident_id
 * @property string|null $id_card_path
 * @property string|null $position
 * @property OfficialPosition|null $official_position
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property string|null $rejection_reason
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Resident|null $resident
 */
#[Fillable(['name', 'email', 'username', 'password', 'nik', 'phone', 'role', 'account_status', 'position', 'official_position', 'resident_id', 'id_card_path'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'nik', 'nik_hash'])]
class User extends Authenticatable implements PasskeyUser, WithBlindIndex
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasBlindIndex, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @return array<string, string>
     */
    public function blindIndexMap(): array
    {
        return ['nik' => 'nik_hash'];
    }

    /**
     * get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => Role::class,
            'account_status' => AccountStatus::class,
            'official_position' => OfficialPosition::class,
            'nik' => 'encrypted',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Resident, $this>
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'applicant_id');
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    /**
     * whether this user may sign letters routed to the given office — an
     * official holding that exact position (srs f-08.3).
     */
    public function signsFor(OfficialPosition $position): bool
    {
        return $this->role->canValidate() && $this->official_position === $position;
    }

    /**
     * an unverified account may keep drafts but cannot submit them (br-05).
     */
    public function isActive(): bool
    {
        return $this->account_status === AccountStatus::Active;
    }

    /**
     * printed beneath the signature block on an issued letter.
     */
    public function positionLabel(): string
    {
        return $this->position ?? $this->role->label();
    }

    public function maskedNik(): string
    {
        return PersonalData::maskNik($this->nik);
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeNik(Builder $query, string $nik): void
    {
        $query->where('nik_hash', PersonalData::index($nik));
    }

    /**
     * the shape a username must take.
     *
     * it has to start with a letter, which is what keeps it from ever colliding
     * with a nik: a nik is sixteen digits, so no valid username can be mistaken
     * for one. that is what lets the sign-in form accept either identifier in a
     * single field without guessing (see {@see self::looksLikeNik()}).
     *
     * kept here rather than inline in a form request so the rule the
     * administrator is validated against and the rule the login resolver relies
     * on can never drift apart.
     */
    public const USERNAME_REGEX = '/^[a-z][a-z0-9._-]{2,31}$/';

    /**
     * whether an identifier typed into the sign-in form is a nik rather than a
     * username. sixteen digits is the fixed, legally defined nik length.
     */
    public static function looksLikeNik(string $identifier): bool
    {
        return preg_match('/^\d{16}$/', $identifier) === 1;
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopeUsername(Builder $query, string $username): void
    {
        $query->where('username', Str::lower(trim($username)));
    }
}
