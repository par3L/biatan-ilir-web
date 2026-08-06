<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OfficialPosition;
use App\Models\LetterType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LetterType>
 */
class LetterTypeFactory extends Factory
{
    protected $model = LetterType::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Surat Keterangan '.fake()->unique()->word();

        return [
            'code' => Str::upper(fake()->unique()->bothify('SK-???')),
            'slug' => Str::slug($name),
            'name' => $name,
            'description' => fake()->sentence(12),
            'legal_basis' => 'Permendagri No. 47 Tahun 2016',
            'classification_code' => '470',
            'estimated_days' => fake()->numberBetween(1, 3),
            'fee' => 0,
            'responsible_unit' => 'Kaur Pelayanan',
            'signer_position' => OfficialPosition::VillageHead,
            'icon' => 'file-text',
            'body_template' => 'Menerangkan bahwa {name} benar penduduk Kampung Biatan Ilir.',
            'active' => true,
        ];
    }
}
