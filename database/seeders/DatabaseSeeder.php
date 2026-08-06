<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * full demonstration seed for local development — reference data plus sample
 * citizens, a populated register, editorial content, demo accounts and demo
 * submissions, so every screen has something to show.
 *
 * for a real deployment use {@see InitialDataSeeder} instead
 * (`php artisan db:seed --class=InitialDataSeeder`): baseline reference data and
 * a single admin, with no sample personal data.
 *
 * note: this seeder deliberately does not use `WithoutModelEvents`. the blind
 * index that makes an encrypted nik searchable is maintained by a model
 * `saving` hook, so muting model events would write rows that can never be
 * looked up again.
 */
class DatabaseSeeder extends Seeder
{
    /**
     * seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            VillageSettingsSeeder::class,
            VillageOfficialSeeder::class,
            VillageStatisticSeeder::class,
            LetterTypeSeeder::class,
            ContentSeeder::class,
            PopulationSeeder::class,
            AccountSeeder::class,
            SubmissionDemoSeeder::class,
        ]);
    }
}
