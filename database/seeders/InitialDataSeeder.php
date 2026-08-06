<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * production initial data — the baseline a real deployment needs on first
 * install, and nothing more:
 *
 *   - village identity, profile copy and location  (VillageSettingsSeeder)
 *   - the leadership structure                      (VillageOfficialSeeder)
 *   - published statistics                          (VillageStatisticSeeder)
 *   - the letter service catalogue                  (LetterTypeSeeder)
 *   - a single super admin account to log in with
 *
 * it deliberately excludes all demonstration data — no sample citizens, no
 * population-register rows, no editorial content, no submissions. those belong
 * to {@see DatabaseSeeder}, which is for local development only. the office adds
 * its own residents (via the register screens), news and products (via the
 * publikasi cms), and staff accounts (via user administration) after install.
 *
 * run:  php artisan db:seed --class=InitialDataSeeder
 * idempotent — safe to re-run; existing rows are updated, not duplicated, and an
 * existing admin is left untouched.
 */
class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        // reference data. each of these is already idempotent
        // (updateorcreate / Setting::set), so re-running only refreshes values.
        $this->call([
            VillageSettingsSeeder::class,
            VillageOfficialSeeder::class,
            VillageStatisticSeeder::class,
            LetterTypeSeeder::class,
        ]);

        $this->createInitialAdmin();
    }

    /**
     * create the first super admin so the office can log in and configure the
     * rest. credentials come from the environment; when no password is set a
     * strong one is generated and printed once — never a hard-coded default.
     */
    private function createInitialAdmin(): void
    {
        /** @var string $email */
        $email = config('install.admin.email');

        if (User::query()->where('email', $email)->exists()) {
            $this->command->warn("Akun Super Admin {$email} sudah ada — dilewati.");

            return;
        }

        // a configured password supports automated installs; otherwise a strong
        // random one is generated and shown once below.
        $configured = config('install.admin.password');
        $generated = $configured === null || $configured === '';
        $password = $generated ? Str::password(16) : (string) $configured;

        $user = new User;
        $user->forceFill([
            'name' => (string) config('install.admin.name'),
            'email' => $email,
            'password' => Hash::make($password),
            'role' => Role::SuperAdmin,
            'account_status' => AccountStatus::Active,
            'position' => 'Administrator Sistem',
            'email_verified_at' => now(),
        ])->save();

        $this->command->info("Super Admin dibuat: {$email}");

        if ($generated) {
            $this->command->warn("Kata sandi awal: {$password}");
            $this->command->warn('Catat kata sandi ini sekarang, lalu segera ganti setelah login pertama.');
        }
    }
}
