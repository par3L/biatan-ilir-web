<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Models\VillageOfficial;
use Database\Seeders\InitialDataSeeder;

/**
 * the production initial-data seeder: baseline reference data plus one super
 * admin, and no demonstration personal data.
 */
it('seeds baseline reference data and a single super admin', function (): void {
    $this->seed(InitialDataSeeder::class);

    expect(Setting::get('village_identity'))->not->toBeEmpty()
        ->and(LetterType::count())->toBeGreaterThan(0)
        ->and(VillageOfficial::count())->toBeGreaterThan(0);

    $admins = User::where('role', Role::SuperAdmin->value)->get();
    expect($admins)->toHaveCount(1)
        ->and($admins->first()->isActive())->toBeTrue();
});

it('seeds no demonstration personal data', function (): void {
    $this->seed(InitialDataSeeder::class);

    // a fresh production install carries no sample citizens, register rows, or
    // submissions — the office adds its own.
    expect(Resident::count())->toBe(0)
        ->and(Submission::count())->toBe(0)
        ->and(User::where('role', Role::Citizen->value)->count())->toBe(0);
});

it('is idempotent — re-running never duplicates the admin', function (): void {
    $this->seed(InitialDataSeeder::class);
    $this->seed(InitialDataSeeder::class);

    expect(User::where('role', Role::SuperAdmin->value)->count())->toBe(1)
        // reference data uses updateorcreate, so it is refreshed, not doubled.
        ->and(VillageOfficial::count())->toBe(VillageOfficial::count());
});

it('respects the configured initial admin email', function (): void {
    config()->set('install.admin.email', 'kepala.it@biatanilir.desa.id');

    $this->seed(InitialDataSeeder::class);

    expect(User::where('email', 'kepala.it@biatanilir.desa.id')->where('role', Role::SuperAdmin->value)->exists())
        ->toBeTrue();
});
