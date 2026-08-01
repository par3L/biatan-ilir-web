<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\VillageStatistic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Statistics for the profile page (SRS F-01.5, BR-02).
 *
 * Every figure carries its source and the date it was last updated. The sample
 * rows below are development placeholders and say so in `source` — publishing a
 * number that looks official but is not is worse than publishing nothing.
 */
class VillageStatisticSeeder extends Seeder
{
    public function run(): void
    {
        $source = 'Data contoh pengembangan sistem — belum diverifikasi kantor desa';
        $date = Carbon::create(2026, 7, 1);

        $statistics = [
            ['label' => 'Jumlah penduduk', 'value' => '2.148', 'unit' => 'jiwa', 'delta' => '+38 dari 2025', 'category' => 'kependudukan'],
            ['label' => 'Kepala keluarga', 'value' => '612', 'unit' => 'KK', 'delta' => '+11 dari 2025', 'category' => 'kependudukan'],
            ['label' => 'Luas wilayah', 'value' => '48,6', 'unit' => 'km²', 'category' => 'wilayah'],
            ['label' => 'Jumlah dusun', 'value' => '3', 'unit' => 'dusun', 'category' => 'wilayah'],
            ['label' => 'Laki-laki', 'value' => '1.104', 'unit' => 'jiwa', 'category' => 'kependudukan'],
            ['label' => 'Perempuan', 'value' => '1.044', 'unit' => 'jiwa', 'category' => 'kependudukan'],
            ['label' => 'Usia produktif (15–64 th)', 'value' => '1.421', 'unit' => 'jiwa', 'category' => 'kependudukan'],
            ['label' => 'Bekerja di sektor perkebunan', 'value' => '46', 'unit' => '%', 'category' => 'ekonomi'],
        ];

        foreach ($statistics as $order => $data) {
            VillageStatistic::updateOrCreate(
                ['label' => $data['label']],
                [...$data, 'source' => $source, 'updated_on' => $date, 'sort_order' => $order, 'public' => true],
            );
        }
    }
}
