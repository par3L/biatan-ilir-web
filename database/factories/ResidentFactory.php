<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Family;
use App\Models\Resident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Resident>
 */
class ResidentFactory extends Factory
{
    protected $model = Resident::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gender = fake()->randomElement(['L', 'P']);

        return [
            'family_id' => Family::factory(),
            'nik' => fake()->unique()->numerify('6405############'),
            'name' => fake()->name($gender === 'L' ? 'male' : 'female'),
            'birth_place' => fake()->randomElement(['Biatan Ilir', 'Tanjung Redeb', 'Talisayan', 'Biatan Lempake']),
            'birth_date' => fake()->dateTimeBetween('-70 years', '-17 years'),
            'gender' => $gender,
            'religion' => fake()->randomElement(['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha']),
            'education' => fake()->randomElement(['Tidak/Belum Sekolah', 'SD', 'SMP', 'SMA/SMK', 'D3', 'S1']),
            'occupation' => fake()->randomElement([
                'Petani/Perkebunan', 'Nelayan', 'Pedagang', 'Karyawan Swasta',
                'Wiraswasta', 'Pegawai Negeri Sipil', 'Mengurus Rumah Tangga', 'Pelajar/Mahasiswa',
            ]),
            'marital_status' => fake()->randomElement(['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati']),
            'nationality' => 'WNI',
            'address' => 'Jalan '.fake()->streetName().' No. '.fake()->numberBetween(1, 80),
            'rt' => sprintf('RT %03d', fake()->numberBetween(1, 5)),
            'residency_status' => 'tetap',
        ];
    }

    /**
     * a married adult.
     *
     * this was `head()`, and set a "Kepala Keluarga" relationship. the register
     * no longer records who heads a family — there is no reliable way to decide
     * it — so what remains is the part callers actually needed: an adult old
     * enough to apply for a letter in their own name.
     */
    public function married(): static
    {
        return $this->state(fn (array $attributes): array => [
            'marital_status' => 'Kawin',
        ]);
    }
}
