<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * the current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'role' => Role::Citizen,
            'account_status' => AccountStatus::Active,
            'nik' => fake()->unique()->numerify('6405############'),
            'phone' => '08'.fake()->numerify('##########'),
        ];
    }

    /**
     * a citizen account linked to a row in the population register.
     */
    public function citizen(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::Citizen,
            'account_status' => AccountStatus::Active,
        ])->afterCreating(function (User $user): void {
            if ($user->resident_id !== null) {
                return;
            }

            $resident = Resident::factory()->create([
                'nik' => $user->nik,
                'name' => $user->name,
            ]);

            $user->forceFill(['resident_id' => $resident->id])->save();
        });
    }

    /**
     * a registrant an operator has not yet matched to the register (f-03.3).
     */
    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes): array => [
            'account_status' => AccountStatus::PendingVerification,
        ]);
    }

    /**
     * a ketua rt: a citizen with a register entry that has an rt, plus the rt
     * role — the combination the rt-scoped views require.
     */
    public function rt(string $rt = 'RT 01', string $hamlet = 'Dusun Ilir Jaya'): static
    {
        return $this->citizen()
            ->state(fn (array $attributes): array => ['role' => Role::Rt])
            ->afterCreating(function (User $user) use ($rt, $hamlet): void {
                $user->resident?->forceFill(['rt' => $rt, 'hamlet' => $hamlet])->save();
            });
    }

    public function publikasi(): static
    {
        return $this->withRole(Role::Publikasi, 'Staff Publikasi');
    }

    public function verification(): static
    {
        return $this->withRole(Role::Verification, 'Kaur Pelayanan');
    }

    /**
     * a signing official. defaults to the village head; pass a position to seed
     * a secretary (or another office) whose queue and signing rights are scoped
     * accordingly.
     */
    public function official(OfficialPosition $position = OfficialPosition::VillageHead): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::Official,
            'account_status' => AccountStatus::Active,
            'position' => $position->signatureTitle('Biatan Ilir'),
            'official_position' => $position,
            ...self::staffCredentials(),
        ]);
    }

    public function superAdmin(): static
    {
        return $this->withRole(Role::SuperAdmin, 'Administrator Sistem');
    }

    private function withRole(Role $role, string $position): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => $role,
            'account_status' => AccountStatus::Active,
            'position' => $position,
            ...self::staffCredentials(),
        ]);
    }

    /**
     * how a staff account is identified: a username instead of a nik.
     *
     * the nik is cleared rather than left over from the base definition,
     * because that is what a real staff account looks like — the sign-in
     * resolver refuses a nik for a staff role, so a factory that left one
     * behind would be modelling a state the application never produces.
     *
     * the generated name starts with a letter and stays lowercase so it always
     * satisfies {@see User::USERNAME_REGEX}.
     *
     * @return array<string, string|null>
     */
    private static function staffCredentials(): array
    {
        return [
            'username' => 'staff'.fake()->unique()->numerify('#####'),
            'nik' => null,
        ];
    }

    /**
     * indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
