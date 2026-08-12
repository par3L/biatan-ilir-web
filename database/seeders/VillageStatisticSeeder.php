<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\VillageStatistic;
use App\Support\PortalCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * statistics for the front page and profile (srs f-01.5, br-02).
 *
 * every figure carries the source it came from and the date that source is
 * good for, because a number on a village portal is read as an official
 * statement. that is also why nothing here is invented: where a real figure
 * could not be found, the row says so in its own `source` rather than carrying
 * a plausible-looking guess.
 *
 * ## where these come from
 *
 * - population and households: the kampung's own 2017 profile, published
 *   through BKKBN's Kampung KB directory. it is the most recent village-level
 *   headcount that is public; the office's current register will be newer and
 *   should replace it through /publikasi.
 * - area, distances and coordinates: the same profile.
 * - rt count: the kampung office, 2026. the 2017 profile records four rt; the
 *   office states five, and the office is the authority on its own geography.
 * - kecamatan-level figures: BPS Berau, "Kecamatan Biatan Dalam Angka 2025".
 * - village status and age: Pemkab Berau, coverage of the 98th anniversary on
 *   10 November 2025 — which also dates the kampung's founding to 1927.
 *
 * ## the first four rows are the front page
 *
 * PortalController takes `->take(4)` for the landing page, so the order of the
 * first four entries is a publishing decision, not a detail: they are the
 * figures a visitor sees before scrolling.
 */
class VillageStatisticSeeder extends Seeder
{
    public function run(): void
    {
        $profil = 'Profil Kampung Biatan Ilir 2017 (BKKBN Kampung KB)';
        $kantor = 'Kantor Kampung Biatan Ilir, 2026';
        $bps = 'BPS Kabupaten Berau — Kecamatan Biatan Dalam Angka 2025';

        $statistics = [
            [
                'label' => 'Jumlah penduduk',
                'value' => '908',
                'unit' => 'jiwa',
                'delta' => '264 rumah tangga',
                'category' => 'kependudukan',
                'source' => $profil,
                'updated_on' => Carbon::create(2017, 12, 31),
            ],
            [
                'label' => 'Luas wilayah',
                'value' => '123,9',
                'unit' => 'km²',
                'delta' => '12.390,5 hektare',
                'category' => 'wilayah',
                'source' => $profil,
                'updated_on' => Carbon::create(2017, 12, 31),
            ],
            [
                'label' => 'Jumlah RT',
                'value' => '5',
                'unit' => 'RT',
                'category' => 'wilayah',
                'source' => $kantor,
                'updated_on' => Carbon::create(2026, 1, 1),
            ],
            /*
             * the front page's fourth card.
             *
             * every public source agrees the kampung lives on its plantations —
             * BPS records sawit and sahang as the dominant crops of Kecamatan
             * Biatan, and the kampung's own potensi is described the same way —
             * but none of them states a share for Biatan Ilir specifically. so
             * the card says what is documented and no more. the office replaces
             * "Mayoritas" with its own figure the moment it has counted.
             */
            [
                'label' => 'Bekerja di sektor perkebunan',
                'value' => 'Mayoritas',
                'unit' => null,
                'delta' => 'sawit, karet, dan sahang',
                'category' => 'ekonomi',
                'source' => $bps.' — persentase pasti menunggu pendataan kantor kampung',
                'updated_on' => Carbon::create(2025, 9, 26),
            ],
            [
                'label' => 'Jarak ke ibu kota kabupaten',
                'value' => '136',
                'unit' => 'km',
                'delta' => 'Tanjung Redeb',
                'category' => 'wilayah',
                'source' => $profil,
                'updated_on' => Carbon::create(2017, 12, 31),
            ],
            [
                'label' => 'Jarak ke ibu kota kecamatan',
                'value' => '4',
                'unit' => 'km',
                'category' => 'wilayah',
                'source' => $profil,
                'updated_on' => Carbon::create(2017, 12, 31),
            ],
            [
                'label' => 'Usia kampung',
                'value' => '98',
                'unit' => 'tahun',
                'delta' => 'berdiri 1927',
                'category' => 'wilayah',
                'source' => 'Pemkab Berau — peringatan Hari Jadi ke-98, 10 November 2025',
                'updated_on' => Carbon::create(2025, 11, 10),
            ],
            [
                'label' => 'Status kampung',
                'value' => 'Maju',
                'unit' => null,
                'category' => 'ekonomi',
                'source' => 'Pemkab Berau, 2025',
                'updated_on' => Carbon::create(2025, 11, 10),
            ],
        ];

        foreach ($statistics as $order => $data) {
            VillageStatistic::updateOrCreate(
                ['label' => $data['label']],
                [...$data, 'sort_order' => $order, 'public' => true],
            );
        }

        /*
         * drop figures this seeder no longer publishes.
         *
         * the upsert above matches on the label, so renaming a figure creates a
         * new row and orphans the old one — reseeding after "Jumlah dusun"
         * became "Jumlah RT" left the portal showing both, one of them counting
         * something the village does not have. nothing outside this seeder
         * writes these rows, so anything not listed here is stale by
         * definition.
         */
        VillageStatistic::query()
            ->whereNotIn('label', array_column($statistics, 'label'))
            ->delete();

        /*
         * the portal caches this list forever and relies on the model's save
         * events to drop it. a mass delete fires no model events, so after a
         * prune the portal kept serving the figures that had just been removed
         * — the landing page went on showing a card this seeder no longer
         * publishes until the cache happened to be cleared by hand.
         */
        PortalCache::flush(PortalCache::STATISTICS);
    }
}
