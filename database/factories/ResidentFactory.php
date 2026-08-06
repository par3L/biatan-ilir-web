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
            'family_relationship' => fake()->randomElement(['Kepala Keluarga', 'Istri', 'Anak']),
            'nationality' => 'WNI',
            'address' => 'Jalan '.fake()->streetName().' No. '.fake()->numberBetween(1, 80),
            'hamlet' => fake()->randomElement(['Dusun Ilir Jaya', 'Dusun Sido Mulyo', 'Dusun Muara Baru']),
            'rt' => sprintf('RT %02d', fake()->numberBetween(1, 6)),
            'residency_status' => 'tetap',
        ];
    }

    public function head(): static
    {
        return $this->state(fn (array $attributes): array => [
            'family_relationship' => 'Kepala Keluarga',
            'marital_status' => 'Kawin',
        ]);
    }
}
