# Arsitektur

Dokumen ini menjelaskan **bagaimana** aplikasi disusun dan **mengapa** pilihan
itu diambil. Untuk cara menjalankan, lihat [README](../README.md). Untuk tugas
harian kantor, lihat [OPERATIONS.md](OPERATIONS.md).

---

## Bentuk umum

Satu aplikasi Laravel yang menyajikan dua muka:

```
                       ┌──────────────────────────────┐
   pengunjung  ───────►│  portal publik  (tanpa akun) │
                       └──────────────┬───────────────┘
                                      │  Inertia + Vue 3
                       ┌──────────────┴───────────────┐
   warga & petugas ───►│  dasbor layanan (perlu akun) │
                       └──────────────────────────────┘
```

**Inertia**, bukan REST + SPA terpisah. Alasannya praktis: seluruh otorisasi,
validasi, dan penyusunan data tetap berada di controller Laravel, sementara
navigasinya tetap terasa seperti aplikasi satu halaman. Tidak ada lapisan
serializer kedua yang harus dijaga agar tetap sinkron.

Ada **API v1 terpisah** (`routes/api.php`, `App\Http\Controllers\Api\V1`) untuk
konsumen di luar peramban. Ia memakai policy dan service yang sama persis — API
bukan jalan pintas yang melewati aturan.

---

## Model domain

| Model             | Perannya                                                             |
| ----------------- | -------------------------------------------------------------------- |
| `Resident`        | Satu penduduk dalam register. NIK terenkripsi + blind index.          |
| `Family`          | Satu kartu keluarga. Nomor KK terenkripsi + blind index.              |
| `User`            | Akun. Warga tertaut ke `Resident`; petugas tidak harus.               |
| `Submission`      | Satu permohonan surat, dengan status dan riwayatnya.                  |
| `LetterType`      | Jenis surat: syarat berkas, isian tambahan, jabatan penanda tangan.   |
| `Attachment`      | Berkas persyaratan yang diunggah pemohon.                            |
| `IssuedDocument`  | Surat yang sudah terbit: nomor, penanda tangan, token QR.             |
| `NumberSequence`  | Pencacah nomor surat per klasifikasi per tahun.                       |
| `AuditLog`        | Jejak audit yang tidak dapat diubah.                                  |
| `Content`         | Berita, produk, wisata — satu tabel, dibedakan oleh `type`.           |
| `VillageOfficial` | Perangkat kampung; sebuah pohon dengan satu akar.                     |
| `Setting`         | Data rujukan kantor (identitas, lokasi, teks halaman depan).          |

### Kenapa satu tabel untuk berita, produk, dan wisata

Ketiganya punya bentuk yang sama — judul, ringkasan, isi, gambar sampul,
kategori, status terbit. Yang berbeda hanya *fakta tambahan*: pelaku usaha dan
harga untuk produk, fasilitas dan jam buka untuk wisata. Fakta itu disimpan di
kolom `meta` (JSON), sehingga tidak perlu tiga tabel dan tiga editor yang
hampir identik. Editor sederhana hanya menyunting fakta datar; struktur
bersarang yang tidak dapat diwakilinya dipertahankan apa adanya saat menyimpan
(`ContentController::mergeMeta`).

---

## Alur permohonan surat

Enum `App\Enums\SubmissionStatus` memegang daftar status **dan** perpindahan
yang sah (`canTransitionTo`). `App\Services\SubmissionWorkflow` adalah
satu-satunya pintu untuk berpindah status.

```php
// selalu begini
$workflow->transition($submission, SubmissionStatus::AwaitingValidation, $user);

// tidak pernah begini
$submission->update(['status' => 'awaiting_validation']);
```

Alasannya bukan kerapian semata:

1. **Perlombaan.** `transition()` membaca ulang status **di dalam transaksi
   dengan `lockForUpdate`**. Tanpa itu, dua petugas yang menekan "Setujui"
   bersamaan sama-sama lolos pemeriksaan dan surat terbit dua kali dengan dua
   nomor — pernah terbukti terjadi sebelum kunci ditambahkan.
2. **Jejak.** Setiap perpindahan menulis `StatusHistory` dan entri audit.
3. **Perpindahan tidak sah** memunculkan `App\Exceptions\InvalidTransition`,
   yang me-render dirinya sendiri sebagai 409 JSON untuk API dan sebagai toast
   + `back()` untuk peramban — bukan sebagai layar 500.

### Penomoran

`App\Services\LetterNumbering` mengunci baris `NumberSequence` untuk pasangan
(klasifikasi, tahun), menaikkannya, lalu menyusun nomor:

```
470/E-001/Pem-BI/K-BTN/V/2026
 │    │      │      │    │  └── tahun
 │    │      │      │    └───── bulan romawi
 │    │      │      └────────── kode kampung
 │    │      └───────────────── kode pemerintahan
 │    └──────────────────────── urutan elektronik
 └───────────────────────────── klasifikasi arsip
```

Tanggal diambil dari `$issuedAt`, bukan dari `now()`, sehingga surat yang
diterbitkan ulang atas nama tanggal lama tetap mendapat bulan dan tahun yang
benar.

---

## Keamanan

### Identitas rahasia

`App\Support\PersonalData` memegang tiga hal:

- **Enkripsi.** `nik` dan `family_card_no` di-cast `encrypted`. Satu nilai yang
  sama menghasilkan cipher berbeda setiap kali, jadi kolom itu tidak dapat
  dicari maupun dijadikan kunci unik.
- **Blind index.** `hash_hmac` atas NIK yang sudah dinormalkan disimpan di
  `nik_hash`. Inilah yang dicari dan yang menjaga keunikan (`NikNotRegistered`).
  Konsekuensinya disengaja: **pencarian NIK sebagian tidak didukung**, hanya
  cocok persis.
- **Penopengan.** `maskNik`, `maskName` untuk daftar dan halaman verifikasi
  publik.

Membuka NIK utuh adalah peristiwa yang dicatat
(`AuditLogger::logDataAccess`), bukan sekadar tampilan.

### Jejak audit

Semua perubahan data pribadi, semua perpindahan status, dan semua ekspor lewat
`App\Services\AuditLogger`. Daftar atribut yang **tidak pernah** ditulis apa
adanya ada di konstanta `REDACTED` — jejak audit adalah alat pertanggungjawaban,
bukan salinan kedua dari data yang dilindunginya.

### Lapisan otorisasi

```
middleware `role:`   →  gerbang kasar per kelompok rute
policy               →  keputusan per catatan (pemilik? RT-nya sendiri? jabatannya?)
```

`resources/js` menyembunyikan tautan yang akan ditolak server. Itu kesopanan,
bukan kendali — `tests/Feature/Sid/PenetrationTest.php` menyerang setiap batas
itu langsung lewat URL.

### Header respons

`App\Http\Middleware\AddSecurityHeaders` memasang `X-Content-Type-Options`,
`X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, HSTS (hanya
di atas TLS), dan **Content-Security-Policy** tanpa `script-src 'unsafe-inline'`.

CSP sengaja **tidak dipasang** selama `npm run dev`: Vite memuat modul dari
origin sendiri dan menyisipkan skrip inline, sehingga kebijakan yang cukup
longgar untuknya bukanlah kebijakan yang dikirim ke produksi — mengujinya tidak
membuktikan apa pun. Karena `img-src 'self' data:`, gambar dari CDN luar akan
diblokir peramban; semua aset visual harus di-host sendiri.

### Unggahan berkas

- Lampiran persyaratan disimpan di disk `local` (bukan `public`) dan dialirkan
  lewat `AttachmentController` yang memeriksa policy lebih dulu.
- Tipe MIME **ditebak ulang di server**, tidak pernah diambil dari klien, dan
  hanya jpeg/png/pdf yang boleh tampil inline. Sisanya dipaksa
  `Content-Disposition: attachment` dengan `X-Content-Type-Options: nosniff` —
  ini menutup XSS tersimpan lewat berkas yang diunggah.
- Spreadsheet impor dibaca oleh OpenSpout melalui `XMLReader` dengan
  `LIBXML_NONET`, dan substitusi entitas tidak diaktifkan — XXE dan
  *billion laughs* tidak berlaku. Jumlah baris dibatasi, dan rutenya dibatasi
  laju (`throttle:6,1`).

---

## Kinerja

Anggarannya ada di SRS (nf-01). Yang menjaganya:

| Teknik                   | Di mana                                                     |
| ------------------------ | ----------------------------------------------------------- |
| `Inertia::defer`         | Daftar berat (register, antrean, audit, konten). Kerangka    |
|                          | halaman tampil lebih dulu, isinya menyusul dalam satu        |
|                          | permintaan parsial — itulah yang memunculkan skeleton.       |
| `PortalCache`            | Data rujukan portal di-cache selamanya, dibatalkan saat      |
|                          | disunting. Halaman publik nyaris tidak menyentuh basis data. |
| Satu kueri agregat       | Statistik register dan dasbor dihitung dalam satu pemindaian |
|                          | (`selectRaw` dengan binding), bukan lima `count(*)`.         |
| `chunkById` pada ekspor  | Ekspor sebesar apa pun memakai memori sebesar satu chunk.    |
| Urutan yang stabil       | Setiap daftar berpaginasi diurutkan sampai kunci unik, agar  |
|                          | satu baris tidak berpindah halaman di antara permintaan.     |
| `prefetch` pada paginasi | Halaman berikutnya sudah di tangan saat tautannya diklik.    |

---

## Konvensi front-end

- Satu berkas Vue per layar Inertia, di `resources/js/pages`, mengikuti nama
  komponen yang dikirim controller.
- Komponen khas aplikasi ada di `components/sid`; komponen generik di
  `components/ui`.
- Helper murni tanpa state ada di `lib/` (mis. `download.ts`, `banners.ts`).
- Antarmuka **selalu terang**. Tidak ada mode gelap; `color-scheme: light`
  dipasang agar peramban tidak mengecat ulang kontrol formulir.
- Setiap layar diuji tanpa *overflow* horizontal pada 320/360/768/1280 px. Teks
  yang berasal dari basis data selalu memakai `break-words`, dan wadahnya
  `min-w-0`, karena panjangnya ditentukan operator, bukan perancang.

---

## Menambah sesuatu

**Jenis surat baru** — cukup data: tambahkan `LetterType` beserta
`DocumentRequirement` dan `FormField`-nya lewat `/publikasi/letter-types`. Tidak
ada kode yang perlu diubah kecuali surat itu butuh tata letak cetak khusus.

**Jabatan penanda tangan baru** — tambahkan case pada
`App\Enums\OfficialPosition`; perutean antrean dan gerbang policy mengikutinya.

**Kolom baru pada register** — tambahkan pada migrasi, `#[Fillable]`, aturan
validasi di `ResidentController::validated`, **dan** pada
`App\Support\ResidentSheet` agar impor/ekspor ikut membawanya. Ketiga tempat itu
sengaja berdekatan.

**Status pengajuan baru** — tambahkan case pada `SubmissionStatus` beserta
label, nada warna, ikon, dan daftar perpindahan yang sah. Tidak ada tempat lain
yang perlu tahu.
