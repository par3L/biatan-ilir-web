<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\LetterNumbering;
use Illuminate\Database\Seeder;

/**
 * village identity, profile copy and location details shown on the public
 * portal (srs f-01.1, f-01.2, f-02.3).
 *
 * these are editable settings rather than hard-coded strings, so the office can
 * correct them without a deployment.
 */
class VillageSettingsSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set('village_identity', [
            'village_name' => 'Biatan Ilir',
            'district' => 'Biatan',
            'regency' => 'Berau',
            'province' => 'Kalimantan Timur',
            'village_code' => 'BI',
            'postal_code' => '77373',
            'office_address' => 'Jalan Poros Biatan Ilir, Kecamatan Biatan, Kabupaten Berau, Kalimantan Timur',
            'phone' => '(0554) 000-1234',
            'email' => 'pelayanan@biatanilir.desa.id',
            'service_hours' => [
                ['day' => 'Senin – Kamis', 'hours' => '08.00 – 15.00 WITA'],
                ['day' => 'Jumat', 'hours' => '08.00 – 11.00 WITA'],
                ['day' => 'Sabtu, Minggu & hari libur nasional', 'hours' => 'Tutup'],
            ],
            'letter_number_pattern' => LetterNumbering::DEFAULT_PATTERN,
            'social_media' => [
                ['name' => 'Facebook', 'url' => 'https://facebook.com/', 'icon' => 'facebook'],
                ['name' => 'Instagram', 'url' => 'https://instagram.com/', 'icon' => 'instagram'],
                ['name' => 'YouTube', 'url' => 'https://youtube.com/', 'icon' => 'youtube'],
            ],
        ]);

        Setting::set('village_profile', [
            'head_greeting' => 'Selamat datang di portal resmi Kampung Biatan Ilir. Melalui portal ini warga dapat mengurus surat tanpa harus berkali-kali datang ke kantor kampung, dan siapa pun dapat mengenal potensi kampung kami. Kami membuka diri terhadap masukan agar pelayanan terus membaik.',
            'history' => "Kampung Biatan Ilir tumbuh dari permukiman di bagian hilir aliran Sungai Biatan, tempat penduduk awal bermukim karena sungai menjadi jalur transportasi sekaligus sumber penghidupan. Nama \"Ilir\" sendiri menunjuk pada posisi kampung yang berada di bagian hilir sungai.\n\nSeiring dibukanya jalan poros yang menghubungkan wilayah pesisir selatan Berau, kampung berkembang dari permukiman nelayan dan peladang menjadi kampung dengan kegiatan perkebunan, perikanan, dan perdagangan skala kecil. Kelembagaan kampung kemudian tertata mengikuti ketentuan Undang-Undang Nomor 6 Tahun 2014 tentang Desa.",
            'vision' => 'Terwujudnya Kampung Biatan Ilir yang mandiri, sejahtera, dan berbudaya melalui pelayanan publik yang cepat, transparan, dan berpihak kepada warga.',
            'mission' => [
                'Menyelenggarakan pelayanan administrasi yang cepat, mudah diakses, dan bebas biaya.',
                'Mengembangkan potensi pertanian, perkebunan, dan perikanan sebagai penopang ekonomi warga.',
                'Meningkatkan kualitas sumber daya manusia melalui pendidikan dan pelatihan keterampilan.',
                'Menjaga kelestarian lingkungan pesisir dan daerah aliran Sungai Biatan.',
                'Memperkuat tata kelola pemerintahan kampung yang akuntabel dan partisipatif.',
            ],
            'demographics' => "Sebagian besar warga Kampung Biatan Ilir bekerja di sektor perkebunan dan pertanian, diikuti perikanan tangkap serta perdagangan skala rumah tangga. Struktur usia penduduk didominasi kelompok usia produktif, dengan sebaran permukiman terkonsentrasi di sepanjang jalan poros dan tepi sungai.\n\nKehidupan sosial warga ditandai oleh keberagaman: penduduk asli Kalimantan hidup berdampingan dengan warga pendatang dari berbagai daerah. Keberagaman ini tercermin pada bahasa sehari-hari, kesenian, dan tradisi gotong royong yang masih terpelihara.",
        ]);

        Setting::set('village_location', [
            'coordinates' => ['lat' => 1.2069, 'lng' => 118.1122],
            'zoom' => 12,
            'boundaries' => [
                ['direction' => 'Utara', 'borders' => 'Kampung Biatan Lempake'],
                ['direction' => 'Timur', 'borders' => 'Selat Makassar'],
                ['direction' => 'Selatan', 'borders' => 'Kampung Biatan Bapinang'],
                ['direction' => 'Barat', 'borders' => 'Kawasan hutan dan perkebunan'],
            ],
            'topography' => 'Wilayah kampung berupa dataran rendah pesisir dengan ketinggian rata-rata di bawah 25 meter di atas permukaan laut. Bagian timur berbatasan dengan perairan Selat Makassar, sementara bagian barat berupa dataran bergelombang yang dimanfaatkan untuk perkebunan.',
            'accessibility' => 'Kampung dapat dijangkau melalui jalan poros darat dari Tanjung Redeb menuju wilayah pesisir selatan Berau. Kendaraan roda dua dan roda empat dapat masuk sampai ke pusat kampung sepanjang tahun, meskipun sebagian ruas jalan memerlukan kehati-hatian pada musim hujan.',
            'distances' => [
                ['destination' => 'Ibu kota kecamatan (Biatan Lempake)', 'value' => '± 8 km', 'travel' => '± 15 menit'],
                ['destination' => 'Ibu kota kabupaten (Tanjung Redeb)', 'value' => '± 120 km', 'travel' => '± 3 jam'],
                ['destination' => 'Ibu kota provinsi (Samarinda)', 'value' => '± 480 km', 'travel' => '± 11 jam'],
            ],
            'hamlets' => ['Dusun Ilir Jaya', 'Dusun Sido Mulyo', 'Dusun Muara Baru'],
            'note' => 'Titik koordinat dan jarak bersifat perkiraan untuk keperluan orientasi, bukan acuan pengukuran resmi.',
        ]);
    }
}
