<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Family;
use App\Models\Resident;
use Illuminate\Database\Seeder;

/**
 * A sample population register so the staff screens have something to work
 * with. Real deployment loads this from the office's own data (SRS F-06.7).
 */
class PopulationSeeder extends Seeder
{
    public function run(): void
    {
        Family::factory()
            ->count(45)
            ->create()
            ->each(function (Family $family): void {
                Resident::factory()
                    ->head()
                    ->create([
                        'family_id' => $family->id,
                        'address' => $family->address,
                        'hamlet' => $family->hamlet,
                        'rt' => $family->rt,
                    ]);

                Resident::factory()
                    ->count(random_int(1, 4))
                    ->create([
                        'family_id' => $family->id,
                        'address' => $family->address,
                        'hamlet' => $family->hamlet,
                        'rt' => $family->rt,
                    ]);
            });
    }
}
