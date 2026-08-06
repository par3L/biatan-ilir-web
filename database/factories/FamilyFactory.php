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
        $hamlet = fake()->randomElement(['Dusun Ilir Jaya', 'Dusun Sido Mulyo', 'Dusun Muara Baru']);

        return [
            'family_card_no' => fake()->unique()->numerify('6405############'),
            'address' => 'Jalan '.fake()->streetName().' No. '.fake()->numberBetween(1, 80),
            'hamlet' => $hamlet,
            'rt' => sprintf('RT %02d', fake()->numberBetween(1, 6)),
        ];
    }
}
