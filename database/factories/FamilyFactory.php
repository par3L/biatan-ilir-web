<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    protected $model = Family::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'family_card_no' => fake()->unique()->numerify('6405############'),
            'address' => 'Jalan '.fake()->streetName().' No. '.fake()->numberBetween(1, 80),
            // the village has five rt and no dusun.
            'rt' => sprintf('RT %03d', fake()->numberBetween(1, 5)),
        ];
    }
}
