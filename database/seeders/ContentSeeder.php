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
        foreach ([...$this->products(), ...$this->tourism(), ...$this->news()] as $order => $data) {
            Content::updateOrCreate(
                ['slug' => Str::slug($data['title'])],
                [
                    ...$data,
                    'slug' => Str::slug($data['title']),
                    'status' => 'published',
                    'sort_order' => $order,
                ],
            );
        }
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
                    'location' => 'Dusun Muara Baru, Kampung Biatan Ilir',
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
                    'location' => 'Dermaga Dusun Ilir Jaya',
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
                'body' => "Kebun kopi rakyat di Dusun Ilir Jaya membuka kunjungan bagi pengunjung yang ingin mengenal proses budi daya kopi dari dekat. Kegiatan mencakup pengenalan tanaman, praktik memetik buah merah pada musim panen, serta demonstrasi pengolahan pascapanen.\n\nKunjungan ditutup dengan mencicipi seduhan kopi hasil kebun langsung di lokasi. Rombongan di atas sepuluh orang disarankan menghubungi pengelola terlebih dahulu.",
                'meta' => [
                    'location' => 'Dusun Ilir Jaya, Kampung Biatan Ilir',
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
     * @return list<array<string, mixed>>
     */
    private function news(): array
    {
        return [
            [
                'type' => ContentType::News,
                'title' => 'Layanan surat daring resmi dibuka untuk warga',
                'category' => 'Pengumuman',
                'summary' => 'Mulai bulan ini warga Kampung Biatan Ilir dapat mengajukan surat keterangan secara daring tanpa harus datang berkali-kali ke kantor kampung.',
                'body' => "Pemerintah Kampung Biatan Ilir resmi membuka layanan pengajuan surat secara daring melalui portal kampung. Warga cukup membuat akun, mengisi formulir, dan mengunggah berkas persyaratan dari rumah.\n\nSetiap pengajuan akan diperiksa operator kampung paling lama satu hari kerja, kemudian diteruskan kepada Kepala Kampung untuk ditandatangani. Warga dapat memantau posisi berkasnya kapan saja melalui halaman riwayat pengajuan.\n\nBagi warga yang belum terbiasa menggunakan telepon pintar, pelayanan di kantor kampung tetap dibuka seperti biasa. Operator akan membantu memasukkan pengajuan atas nama warga yang datang langsung.",
                'published_at' => Carbon::create(2026, 7, 21, 8, 0),
            ],
            [
                'type' => ContentType::News,
                'title' => 'Musyawarah kampung bahas prioritas pembangunan 2027',
                'category' => 'Pemerintahan',
                'summary' => 'Musyawarah kampung menyepakati tiga prioritas: perbaikan jalan usaha tani, air bersih, dan penguatan kelompok usaha warga.',
                'body' => "Musyawarah kampung yang dihadiri Badan Permusyawaratan Kampung, ketua RT, kelompok tani, serta perwakilan perempuan menyepakati tiga prioritas pembangunan untuk tahun anggaran berikutnya.\n\nPrioritas pertama adalah perbaikan jalan usaha tani sepanjang jalur perkebunan yang selama ini menyulitkan pengangkutan hasil panen pada musim hujan. Prioritas kedua menyangkut perluasan jaringan air bersih ke rumah warga di Dusun Muara Baru.\n\nPrioritas ketiga adalah penguatan kelompok usaha warga, khususnya pengolahan hasil perikanan dan kopi, melalui pelatihan pengemasan dan pemasaran.",
                'published_at' => Carbon::create(2026, 7, 14, 9, 30),
            ],
            [
                'type' => ContentType::News,
                'title' => 'Pendataan ulang penduduk dimulai di tiga dusun',
                'category' => 'Kependudukan',
                'summary' => 'Petugas mendatangi rumah warga untuk memutakhirkan data kependudukan. Warga diminta menyiapkan KTP dan Kartu Keluarga.',
                'body' => "Pemerintah kampung memulai pendataan ulang penduduk di Dusun Ilir Jaya, Sido Mulyo, dan Muara Baru. Pendataan bertujuan memutakhirkan data kependudukan yang menjadi dasar pelayanan administrasi dan penyaluran bantuan.\n\nPetugas akan mendatangi rumah warga dengan membawa surat tugas. Warga diminta menyiapkan KTP dan Kartu Keluarga, serta memastikan data anggota keluarga yang sudah pindah atau meninggal dilaporkan agar dapat diperbarui.\n\nData yang dikumpulkan hanya digunakan untuk keperluan administrasi kampung dan dilindungi sesuai ketentuan perlindungan data pribadi.",
                'published_at' => Carbon::create(2026, 7, 5, 7, 45),
            ],
            [
                'type' => ContentType::News,
                'title' => 'Kelompok nelayan terima bantuan alat tangkap ramah lingkungan',
                'category' => 'Ekonomi',
                'summary' => 'Bantuan diberikan kepada dua kelompok nelayan sebagai bagian dari program peningkatan hasil tangkapan berkelanjutan.',
                'body' => "Dua kelompok nelayan di Kampung Biatan Ilir menerima bantuan alat tangkap ramah lingkungan. Bantuan mencakup jaring dengan ukuran mata yang sesuai ketentuan serta perlengkapan keselamatan melaut.\n\nPendampingan teknis diberikan agar penggunaan alat sesuai peruntukan dan hasil tangkapan tetap terjaga pada musim-musim berikutnya. Kelompok penerima juga diminta mencatat hasil tangkapan sebagai bahan evaluasi program.",
                'published_at' => Carbon::create(2026, 6, 28, 10, 15),
            ],
        ];
    }
}
