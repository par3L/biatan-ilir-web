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
            // used by the e-surat number as the `K-BTN` segment, mirroring the
            // office's handwritten format.
            'district_code' => 'BTN',
            'postal_code' => '77372',
            'office_address' => 'Jln. Poros Talisayan RT.001 Kode Pos 77372',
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
            // the place google searches for on the /location map. searching the
            // named area makes google draw the administrative boundary it holds
            // for it. tune this string if the outline does not appear — a more
            // specific query ("…, Kecamatan Biatan, Kabupaten Berau") usually
            // helps google resolve the right place.
            'map_query' => 'Biatan Ilir, Kecamatan Biatan, Kabupaten Berau, Kalimantan Timur',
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
            /*
             * the village is divided into rukun tetangga and nothing else —
             * there are no dusun here, so the register, the letters and the
             * portal all address a resident by rt alone.
             *
             * rt 04 is the one worth naming: roughly three hours from the
             * office, which is the whole reason a citizen would rather request
             * a letter through this portal than travel in for it.
             */
            'rt_count' => 5,
            'rt_note' => 'Kampung Biatan Ilir terbagi atas 5 rukun tetangga (RT 001–RT 005), tanpa pembagian dusun. RT 004 merupakan wilayah terjauh, sekitar 3 jam perjalanan dari kantor kampung.',
            'note' => 'Titik koordinat dan jarak bersifat perkiraan untuk keperluan orientasi, bukan acuan pengukuran resmi.',
        ]);

        /*
         * the landing page copy. it lives here rather than in the vue template
         * so staff publikasi can rewrite it from the dashboard without a deploy.
         * the portal falls back to these same words when a field is cleared, so
         * the page is never left with an empty heading.
         */
        Setting::set('home_hero', [
            'eyebrow' => '',
            'headline' => 'Selamat datang di Kampung Biatan Ilir',
            'description' => 'Kampung pesisir di hilir Sungai Biatan yang berbatasan langsung dengan Selat Makassar. Warganya hidup dari perkebunan, pertanian, dan hasil laut, dengan tradisi gotong royong yang masih terpelihara.',
            'image' => null,
            'primary_label' => 'Kenali kampung kami',
            'primary_href' => '/profile',
            'secondary_label' => 'Layanan e-surat warga',
            'secondary_href' => '/services',
            'highlights' => [
                ['label' => 'Wilayah', 'value' => 'Lima RT di sepanjang jalan poros dan tepi sungai'],
                ['label' => 'Potensi', 'value' => 'Kopi, kelapa, hasil laut, dan kerajinan rotan'],
                ['label' => 'Pelayanan', 'value' => 'Pengajuan surat daring, gratis untuk warga'],
            ],
        ]);

        Setting::set('home_sections', [
            'statistics' => [
                'eyebrow' => 'Kampung dalam angka',
                'title' => 'Gambaran singkat Kampung Biatan Ilir',
                'description' => 'Setiap angka disertai sumber dan tanggal pembaruan agar dapat dipertanggungjawabkan.',
            ],
            'services' => [
                'eyebrow' => 'Layanan e-surat',
                'title' => 'Layanan yang paling sering diminta warga',
                'description' => 'Semua layanan gratis. Anda hanya perlu akun terverifikasi dan berkas persyaratan dalam bentuk foto atau PDF.',
            ],
            'potential' => [
                'eyebrow' => 'Potensi kampung',
                'title' => 'Produk dan destinasi yang dapat Anda kunjungi',
                'description' => 'Hasil bumi, kerajinan, dan tempat wisata yang dikelola warga Biatan Ilir.',
            ],
            'news' => [
                'eyebrow' => 'Kabar kampung',
                'title' => 'Berita dan pengumuman terbaru',
                'description' => 'Informasi resmi dari pemerintah kampung untuk warga.',
            ],
        ]);
    }
}
