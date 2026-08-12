<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContentType;
use App\Models\Content;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * local products, destinations and news for the public portal
 * (srs f-01.3, f-01.4, f-01.6).
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $slugs = [];

        foreach ([...$this->products(), ...$this->tourism(), ...$this->news()] as $order => $data) {
            $slug = Str::slug($data['title']);
            $slugs[] = $slug;

            Content::updateOrCreate(
                ['slug' => $slug],
                [
                    ...$data,
                    'slug' => $slug,
                    'status' => 'published',
                    'sort_order' => $order,
                ],
            );
        }

        /*
         * drop entries this seeder no longer publishes.
         *
         * the upsert matches on the slug, so retitling an entry creates a new
         * row and orphans the old one. that is not theoretical: renaming
         * "Pendataan ulang penduduk dimulai di tiga dusun" left the original on
         * the public news page long after the kampung was documented as having
         * no dusun at all.
         *
         * scoped to `author_id is null`, which is what separates a seeded row
         * from one an editor wrote — every article created through /publikasi
         * carries its author. without that scope, reseeding would silently
         * delete the office's own writing.
         */
        Content::query()
            ->whereNull('author_id')
            ->whereNotIn('slug', $slugs)
            ->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function products(): array
    {
        return [
            [
                'type' => ContentType::Product,
                'title' => 'Kopi Robusta Biatan',
                'category' => 'Perkebunan',
                'summary' => 'Kopi robusta yang ditanam di lahan perbukitan kampung, diolah secara semi-basah oleh kelompok tani setempat.',
                'body' => "Kopi robusta dari Biatan Ilir tumbuh di lahan perbukitan pada ketinggian sedang dengan curah hujan yang cukup sepanjang tahun. Buah dipetik secara selektif, hanya yang benar-benar merah, lalu diolah dengan metode semi-basah untuk menghasilkan rasa yang bersih dengan tingkat kepahitan sedang.\n\nPengolahan dilakukan oleh kelompok tani kampung yang juga menyediakan kemasan 200 gram dan 500 gram untuk oleh-oleh. Pembeli dalam jumlah besar dapat memesan langsung melalui kontak pelaku usaha.",
                'meta' => [
                    'producer' => 'Kelompok Tani Ilir Makmur',
                    'contact' => '(0554) 000-1234',
                    'price' => 'Rp 35.000 – Rp 80.000 per kemasan',
                    'availability' => 'Sepanjang tahun, panen raya Juni–Agustus',
                ],
            ],
            [
                'type' => ContentType::Product,
                'title' => 'Amplang Ikan Tenggiri',
                'category' => 'Olahan Perikanan',
                'summary' => 'Kerupuk ikan khas pesisir Kalimantan Timur, dibuat dari tenggiri segar hasil tangkapan nelayan kampung.',
                'body' => "Amplang adalah camilan khas pesisir Kalimantan Timur berbahan dasar ikan tenggiri yang dicampur tepung tapioka, lalu digoreng hingga renyah. Di Biatan Ilir, amplang diproduksi oleh kelompok usaha bersama ibu-ibu kampung dengan bahan baku dari tangkapan nelayan setempat.\n\nProduk dikemas dalam ukuran 250 gram dan tersedia dalam varian original serta pedas. Umur simpan mencapai tiga bulan bila disimpan dalam kemasan tertutup.",
                'meta' => [
                    'producer' => 'KUB Mekar Bahari',
                    'contact' => '(0554) 000-1234',
                    'price' => 'Rp 25.000 per 250 gram',
                    'availability' => 'Produksi mingguan',
                ],
            ],
            [
                'type' => ContentType::Product,
                'title' => 'Anyaman Rotan Biatan',
                'category' => 'Kerajinan',
                'summary' => 'Tikar, bakul, dan tas anyaman rotan dengan motif geometris yang diwariskan turun-temurun.',
                'body' => "Kerajinan anyaman rotan di Biatan Ilir masih dikerjakan dengan tangan menggunakan rotan yang diambil secara terbatas dari kawasan hutan sekitar. Motif geometris yang digunakan merupakan pola yang diwariskan antargenerasi dan kini juga menjadi identitas visual kampung.\n\nProduk yang tersedia meliputi tikar duduk, bakul serbaguna, dan tas jinjing. Pemesanan dalam jumlah tertentu dapat menyesuaikan ukuran dan motif.",
                'meta' => [
                    'producer' => 'Sanggar Kriya Ilir',
                    'contact' => '(0554) 000-1234',
                    'price' => 'Rp 50.000 – Rp 350.000',
                    'availability' => 'Pesanan 1–2 minggu',
                ],
            ],
            [
                'type' => ContentType::Product,
                'title' => 'Kelapa dan Minyak Kelapa Kampung',
                'category' => 'Pertanian',
                'summary' => 'Kelapa butir dan minyak kelapa yang diolah secara tradisional tanpa bahan tambahan.',
                'body' => "Kebun kelapa tersebar di hampir seluruh wilayah kampung dan menjadi salah satu sumber penghasilan rumah tangga. Selain dijual dalam bentuk butir, sebagian warga mengolahnya menjadi minyak kelapa kampung dengan cara dipanaskan perlahan tanpa bahan tambahan.\n\nMinyak kelapa kampung ini digunakan untuk konsumsi rumah tangga dan mulai dipasarkan ke luar kampung dalam kemasan botol 500 ml.",
                'meta' => [
                    'producer' => 'Kelompok Wanita Tani Sido Mulyo',
                    'contact' => '(0554) 000-1234',
                    'price' => 'Rp 30.000 per 500 ml',
                    'availability' => 'Sepanjang tahun',
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tourism(): array
    {
        return [
            [
                'type' => ContentType::Tourism,
                'title' => 'Pantai Muara Biatan',
                'category' => 'Wisata Pantai',
                'summary' => 'Hamparan pasir di muara Sungai Biatan dengan panorama matahari terbit menghadap Selat Makassar.',
                'body' => "Pantai Muara Biatan berada di titik pertemuan Sungai Biatan dengan Selat Makassar. Karakter pantainya landai dengan pasir berwarna terang, cocok untuk berjalan santai pada pagi hari. Matahari terbit di pantai ini menjadi daya tarik utama bagi pengunjung yang datang lebih awal.\n\nDi sekitar pantai terdapat gugusan pohon kelapa dan beberapa warung sederhana milik warga. Kegiatan yang umum dilakukan pengunjung antara lain memancing, berkemah terbatas, serta menyaksikan aktivitas nelayan saat perahu kembali dari melaut.",
                'meta' => [
                    'location' => 'RT 004, Kampung Biatan Ilir',
                    'coordinates' => ['lat' => 1.2081, 'lng' => 118.1305],
                    'operating_hours' => 'Setiap hari, 06.00 – 18.00 WITA',
                    'ticket' => 'Gratis, tersedia kotak sumbangan pemeliharaan',
                    'facilities' => ['Area parkir', 'Warung makan', 'Musala', 'Toilet umum', 'Gazebo'],
                    'route' => 'Dari kantor kampung, ikuti jalan poros ke arah timur sekitar 3 km hingga papan penunjuk Muara Baru, lalu belok kiri 800 meter.',
                    'manager' => 'Pokdarwis Biatan Ilir',
                    'contact' => '(0554) 000-1234',
                ],
            ],
            [
                'type' => ContentType::Tourism,
                'title' => 'Susur Sungai Biatan',
                'category' => 'Wisata Alam',
                'summary' => 'Perjalanan perahu menyusuri sungai melewati vegetasi tepian dan permukiman nelayan.',
                'body' => "Susur Sungai Biatan menawarkan perjalanan dengan perahu ketinting milik warga menyusuri aliran sungai yang membelah kampung. Sepanjang perjalanan pengunjung melewati vegetasi tepian sungai, area tambak, serta permukiman yang menghadap langsung ke air.\n\nWaktu terbaik untuk menyusuri sungai adalah pagi hari sebelum pukul sembilan atau sore menjelang matahari terbenam, saat aktivitas warga di tepi sungai terlihat paling hidup. Perjalanan berlangsung sekitar satu jam dan sebaiknya dipesan sehari sebelumnya.",
                'meta' => [
                    'location' => 'Dermaga RT 001, Kampung Biatan Ilir',
                    'coordinates' => ['lat' => 1.2043, 'lng' => 118.1098],
                    'operating_hours' => 'Setiap hari, 07.00 – 17.00 WITA (pesan H-1)',
                    'ticket' => 'Rp 150.000 per perahu (maksimal 5 orang)',
                    'facilities' => ['Perahu ketinting', 'Pelampung', 'Pemandu warga lokal'],
                    'route' => 'Dermaga berada 500 meter dari kantor kampung, dapat ditempuh berjalan kaki.',
                    'manager' => 'Pokdarwis Biatan Ilir',
                    'contact' => '(0554) 000-1234',
                ],
            ],
            [
                'type' => ContentType::Tourism,
                'title' => 'Kebun Kopi Rakyat Ilir Jaya',
                'category' => 'Agrowisata',
                'summary' => 'Kunjungan kebun kopi rakyat, dari memetik buah merah hingga mencicipi seduhan di lokasi.',
                'body' => "Kebun kopi rakyat di RT 001 membuka kunjungan bagi pengunjung yang ingin mengenal proses budi daya kopi dari dekat. Kegiatan mencakup pengenalan tanaman, praktik memetik buah merah pada musim panen, serta demonstrasi pengolahan pascapanen.\n\nKunjungan ditutup dengan mencicipi seduhan kopi hasil kebun langsung di lokasi. Rombongan di atas sepuluh orang disarankan menghubungi pengelola terlebih dahulu.",
                'meta' => [
                    'location' => 'RT 001, Kampung Biatan Ilir',
                    'coordinates' => ['lat' => 1.1987, 'lng' => 118.0951],
                    'operating_hours' => 'Senin – Sabtu, 08.00 – 16.00 WITA',
                    'ticket' => 'Rp 25.000 per orang termasuk seduhan kopi',
                    'facilities' => ['Pemandu kebun', 'Area istirahat', 'Toilet', 'Penjualan kopi kemasan'],
                    'route' => 'Sekitar 4 km dari kantor kampung ke arah barat, jalan dapat dilalui kendaraan roda dua dan roda empat.',
                    'manager' => 'Kelompok Tani Ilir Makmur',
                    'contact' => '(0554) 000-1234',
                ],
            ],
        ];
    }

    /**
     * news items covering real, published events in the kampung.
     *
     * every entry is written from named reporting and carries that reporting in
     * `meta` — outlet, url, date — because a village portal restating what a
     * newspaper wrote without saying so is passing off somebody else's work,
     * and because a reader who wants the original should be one click away.
     * the text is summarised rather than copied for the same reason.
     *
     * photographs follow a narrower rule than the text. only pictures published
     * by a government body about this kampung are stored and shown, credited on
     * the article; pieces from private outlets are linked but their photographs
     * are left alone, since nothing gives the kampung the right to republish
     * them. `image` is therefore null on those, and the card and detail page
     * both fall back cleanly.
     *
     * @return list<array<string, mixed>>
     */
    private function news(): array
    {
        return [
            [
                'type' => ContentType::News,
                'title' => 'Wakil Bupati serap aspirasi warga soal jalan dan layanan dasar',
                'category' => 'Pemerintahan',
                'summary' => 'Wakil Bupati Berau Gamalis menemui warga Biatan Ulu dan Biatan Ilir, mendengar keluhan jalan penghubung yang rusak serta kebutuhan fasilitas pendidikan dan kesehatan.',
                'body' => "Wakil Bupati Berau Gamalis mengunjungi masyarakat Kampung Biatan Ulu dan Biatan Ilir pada Minggu, 9 Agustus 2026, didampingi Camat Biatan. Kunjungan itu digunakan untuk mendengar langsung persoalan yang dihadapi warga kedua kampung.\n\nPersoalan jalan menjadi keluhan utama. Jalan alternatif yang menghubungkan Biatan Ulu dengan Biatan Lempake dalam kondisi rusak dan membutuhkan perbaikan. Saat ini perjalanan dari Biatan Ilir menuju ibu kota kecamatan memakan waktu sekitar satu jam melalui jalur luar; bila jalan alternatif diperbaiki, waktu tempuh diperkirakan dapat dipangkas menjadi sekitar 45 menit.\n\nSelain infrastruktur jalan, warga menyampaikan kebutuhan peningkatan fasilitas pendidikan dan pelayanan kesehatan. Kepala Kampung Biatan Ulu, Samsul, menyampaikan aspirasi tersebut mewakili warga.",
                'published_at' => Carbon::create(2026, 8, 10, 9, 0),
                'meta' => [
                    'source' => 'Portal Berau',
                    'source_url' => 'https://portalberau.online/2026/08/10/temui-warga-biatan-ulu-dan-ilir-wabup-gamalis-serap-aspirasi-soal-jalan-hingga-layanan-dasar/',
                    'reported_on' => '10 Agustus 2026',
                ],
            ],
            [
                'type' => ContentType::News,
                'title' => 'Rapat koordinasi lintas sektor perkuat kelembagaan kampung',
                'category' => 'Pemerintahan',
                'summary' => 'Kecamatan Biatan menggelar rapat koordinasi kelembagaan kampung dan lintas sektor untuk memperkuat komunikasi antar unsur pemerintah kampung dan pemangku kepentingan.',
                'body' => "Kecamatan Biatan menggelar Rapat Koordinasi Kelembagaan Kampung dan Lintas Sektor pada 31 Mei 2026. Pertemuan diarahkan untuk memperkuat sinergi antar lembaga dan unsur masyarakat dalam mendukung pembangunan serta pelayanan publik di kampung.\n\nHadir dalam pertemuan tersebut Camat Biatan Rusdiansyah, S.Sos, Sekretaris Camat Budi Dharma Putra, S.STP., M.I.P, Kapospol Biatan Aipda Harby Murdani, S.E, perwakilan Koramil Sertu Taslim, Kepala Kampung Biatan Ilir Abdul Hafid, serta Kepala KUA Biatan Abdul Bais, S.Sos.I.\n\nUnsur masyarakat yang turut hadir meliputi para Ketua RT, Badan Permusyawaratan Kampung, kelompok pemuda, kelompok perempuan, tenaga kesehatan, pendamping kampung, dan tokoh masyarakat setempat.",
                'published_at' => Carbon::create(2026, 5, 31, 13, 0),
                'image' => '/images/static/news/rakor-lintas-sektor.webp',
                'meta' => [
                    'source' => 'Humas Polres Berau',
                    'source_url' => 'https://www.polresberau.com/perkuat-sinergi-kampung-kecamatan-biatan-gelar-rapat-koordinasi-lintas-sektor/',
                    'photo_credit' => 'Foto: Humas Polres Berau',
                    'reported_on' => '31 Mei 2026',
                ],
            ],
            [
                'type' => ContentType::News,
                'title' => 'Bupati Berau dan Kutai Timur bahas konflik tapal batas',
                'category' => 'Pemerintahan',
                'summary' => 'Persoalan batas wilayah antara Kampung Biatan Ilir dan Kampung Melawai yang berlangsung sekitar 12 tahun dibawa ke tingkat provinsi dan Kementerian Dalam Negeri.',
                'body' => "Bupati Berau dan Bupati Kutai Timur membahas konflik tapal batas yang menyangkut wilayah Kampung Biatan Ilir pada awal Maret 2026. Persoalan batas antara Kampung Biatan Ilir dan Kampung Melawai di Kutai Timur, khususnya pada kawasan Semindal, telah berlangsung sekitar dua belas tahun.\n\nPemerintah Kabupaten Berau menilai prosedur administratif yang benar tidak ditempuh ketika muncul rencana pemekaran Kampung Melawai, sehingga menimbulkan keresahan di kalangan warga Semindal.\n\nKedua kepala daerah sepakat meminta mediasi Pemerintah Provinsi Kalimantan Timur dan mendorong percepatan penetapan batas melalui Kementerian Dalam Negeri, agar diperoleh kepastian hukum dan konflik sosial tidak berlanjut.",
                'published_at' => Carbon::create(2026, 3, 6, 10, 0),
                'meta' => [
                    'source' => 'Beranda Post',
                    'source_url' => 'https://berandapost.com/2026/03/06/bupati-berau-dan-kutim-bahas-konflik-tapal-batas-biatan-ilir/',
                    'reported_on' => '6 Maret 2026',
                ],
            ],
            [
                'type' => ContentType::News,
                'title' => 'Kampung Biatan Ilir rayakan Hari Jadi ke-98',
                'category' => 'Pemerintahan',
                'summary' => 'Sekretaris Daerah Kabupaten Berau membuka peringatan Hari Jadi ke-98 Kampung Biatan Ilir. Kampung yang kini berstatus Kampung Maju itu dikenal dengan madu kelulut dan wisata air panas asin.',
                'body' => "Sekretaris Daerah Kabupaten Berau, Muhammad Said, mewakili Bupati Berau Hj. Sri Juniarsih Mas, membuka peringatan Hari Jadi ke-98 Kampung Biatan Ilir pada 10 November 2025. Peringatan digelar di lapangan sepak bola kampung dan dihadiri jajaran pemerintah kecamatan, perangkat kampung, tokoh masyarakat, serta warga.\n\nKepala Kampung Biatan Ilir, Abdul Hafid, menyampaikan terima kasih atas kehadiran Sekretaris Daerah dan menyebut peringatan ini sebagai titik balik bagi semua pihak untuk berperan aktif membangun serta menjaga capaian kampung. Ia mendorong pengembangan potensi wisata kampung agar lebih dikenal luas.\n\nDalam sambutan Bupati, Pemerintah Kabupaten Berau mengapresiasi status Kampung Maju yang telah diraih Biatan Ilir, sekaligus mengingatkan agar capaian itu tidak membuat berpuas diri. Potensi khas kampung disebut secara langsung: madu kelulut dan wisata air panas asin. Sektor pariwisata dan penguatan UMKM ditetapkan sebagai prioritas pengembangan.\n\nRangkaian peringatan mencakup kegiatan sunatan massal, peresmian Gedung PKK, serta fasilitas budidaya ikan sistem bioflok.",
                'published_at' => Carbon::create(2025, 11, 10, 11, 0),
                'image' => '/images/static/news/hari-jadi-ke-98.webp',
                'meta' => [
                    'source' => 'Diskominfo Kabupaten Berau',
                    'source_url' => 'https://beraukab.go.id/news/biatan-ilir-rayakan-ulang-tahun-ke-98-pemerintah-tekankan-pentingnya-sinergi-dan-pembangunan-berkelanjutan',
                    'photo_credit' => 'Foto: Diskominfo Kabupaten Berau',
                    'reported_on' => '10 November 2025',
                ],
            ],
            [
                'type' => ContentType::News,
                'title' => 'Pemkab mediasi sengketa lahan warga dengan yayasan',
                'category' => 'Pemerintahan',
                'summary' => 'Pemerintah Kabupaten Berau memediasi sengketa lahan antara warga Kampung Biatan Ilir dan Yayasan Al-Itisham, dengan agenda peninjauan lapangan setelah Idulfitri.',
                'body' => "Pemerintah Kabupaten Berau memediasi sengketa lahan antara warga Kampung Biatan Ilir dan Yayasan Al-Itisham pada Maret 2025. Asisten Pemerintahan menyatakan inti persoalan terletak pada kejelasan riwayat kepemilikan lahan, sehingga perkara ini lebih menyerupai ketidaklengkapan dokumen daripada sengketa kepemilikan yang sederhana.\n\nPemerintah kabupaten berkomitmen melakukan peninjauan langsung ke lapangan setelah Idulfitri dan meminta kedua pihak menyiapkan dokumen pendukung. Pemerintah juga menyanggupi pendampingan mengenai prosedur pendaftaran dokumen pertanahan yang benar.\n\nMediasi menekankan pencarian solusi yang dapat diterima kedua pihak, bukan memihak salah satu.",
                'published_at' => Carbon::create(2025, 3, 13, 14, 0),
                'image' => '/images/static/news/mediasi-lahan.webp',
                'meta' => [
                    'source' => 'Diskominfo Kabupaten Berau',
                    'source_url' => 'https://www.beraukab.go.id/index.php/news/pemkab-mediasi-persoalan-sengketa-lahan-masyarakat-kampung-biatan-ilir-dan-yayasan',
                    'photo_credit' => 'Foto: Diskominfo Kabupaten Berau',
                    'reported_on' => '13 Maret 2025',
                ],
            ],
        ];
    }
}
