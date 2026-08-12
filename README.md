# SID Biatan Ilir

Sistem Informasi Desa untuk **Kampung Biatan Ilir**, Kecamatan Biatan, Kabupaten
Berau, Kalimantan Timur.

Aplikasi ini menggabungkan dua hal yang biasanya dikerjakan terpisah:

1. **Portal publik** — profil kampung, struktur perangkat, produk unggulan,
   wisata, berita, dan katalog layanan surat. Dapat dibuka siapa saja tanpa
   masuk akun.
2. **Layanan e-Surat** — warga mengajukan permohonan surat secara daring,
   operator memverifikasi berkas, pejabat menandatangani, dan warga mengunduh
   surat yang sudah bernomor resmi. Setiap perubahan tercatat pada jejak audit.

Aplikasi menangani **data pribadi kependudukan**. Bagian
[Keamanan](#keamanan-singkat) bukan pelengkap — ia adalah bagian dari
spesifikasi.

---

## Daftar isi

- [Menjalankan secara lokal](#menjalankan-secara-lokal)
- [Akun demo](#akun-demo)
- [Peran dan kewenangan](#peran-dan-kewenangan)
- [Alur surat](#alur-surat)
- [Peta kode](#peta-kode)
- [Perintah yang sering dipakai](#perintah-yang-sering-dipakai)
- [Keamanan singkat](#keamanan-singkat)
- [Dokumentasi lain](#dokumentasi-lain)

---

## Menjalankan secara lokal

Kebutuhan: **PHP 8.3+**, **Composer**, **Node 20+**, **MySQL 8** (atau MariaDB).

```bash
# 1. dependensi
composer install
npm install

# 2. konfigurasi
cp .env.example .env
php artisan key:generate

# sesuaikan DB_DATABASE / DB_USERNAME / DB_PASSWORD di .env

# 3. skema + data contoh
php artisan migrate --seed

# 4. tautan penyimpanan publik (gambar konten & foto perangkat)
php artisan storage:link

# 5. jalankan
php artisan serve      # http://localhost:8000
npm run dev            # vite, terminal terpisah
```

> **Catatan CSP.** Selama `npm run dev` berjalan, Content-Security-Policy sengaja
> dinonaktifkan — Vite memuat modul dari origin-nya sendiri dan menyisipkan
> skrip inline. Kebijakan yang ketat berlaku pada setiap build produksi dan pada
> setiap `php artisan serve` tanpa dev server. Lihat
> `app/Http/Middleware/AddSecurityHeaders.php`.

### Data contoh vs data awal

| Seeder                | Isi                                                                       |
| --------------------- | ------------------------------------------------------------------------- |
| `DatabaseSeeder`      | Semua seeder demo: warga contoh, akun contoh, konten, pengajuan contoh.    |
| `InitialDataSeeder`   | **Untuk deployment nyata.** Hanya data rujukan + satu akun super admin.    |

```bash
# deployment nyata — tanpa data contoh
php artisan db:seed --class=InitialDataSeeder
```

`INITIAL_ADMIN_PASSWORD` boleh dikosongkan; sandi kuat akan dibuat dan dicetak
sekali ke terminal.

---

## Akun demo

Semua akun demo memakai sandi `password`.

**Login memakai NIK (warga) atau username (petugas) — tidak memakai email.**

| Peran                        | Login                                |
| ---------------------------- | ------------------------------------ |
| Warga aktif (Ahmad Ridwan)   | NIK `6405012501900001`               |
| Warga belum diverifikasi     | NIK `6405014403950002`               |
| Ketua RT 002 (Sugeng Riyadi) | NIK `6405011002800003`               |
| Kaur Pelayanan (Rusmiati)    | `verifikasi`                         |
| Kepala Kampung (Sudirman)    | `kepala`                             |
| Sekretaris Kampung           | `sekretaris`                         |
| Staff Publikasi              | `publikasi`                          |
| Super admin                  | `admin`                              |

---

## Peran dan kewenangan

`App\Enums\Role` — enum inilah sumber kebenarannya; tabel di bawah hanya
ringkasan.

| Peran          | Boleh                                                                     |
| -------------- | ------------------------------------------------------------------------- |
| `citizen`      | Mengajukan surat atas nama dirinya, memantau status, mengunduh hasil.      |
| `rt`           | Warga + melihat data warga di RT-nya sendiri (hanya baca).                 |
| `publikasi`    | Konten portal, halaman depan, katalog layanan, struktur perangkat.         |
| `verification` | Antrean berkas, register kependudukan, akun warga, arsip, laporan.         |
| `official`     | Menandatangani surat yang dirutekan ke jabatannya saja.                    |
| `super_admin`  | Semua di atas, ditambah pengguna & peran dan log audit.                    |

Gerbang kasarnya adalah middleware `role:` pada rute; keputusan per-catatan ada
di `app/Policies`. Menyembunyikan tautan di sidebar adalah kesopanan, bukan
kendali — server tetap yang memutuskan.

---

## Alur surat

Status ada di `App\Enums\SubmissionStatus`; perpindahan yang sah dijaga oleh
`App\Services\SubmissionWorkflow`.

```
Draf ──kirim──► Diajukan ──ambil──► Verifikasi berkas
                                          │
                        ┌─────────────────┼──────────────────┐
                        ▼                 ▼                  ▼
                 Perlu perbaikan    Menunggu validasi     Ditolak
                        │                 │
                     kirim ulang       tanda tangan
                        │                 ▼
                        └──────────►   Terbit ──► Diarsipkan
```

- Perpindahan status dibaca ulang **di dalam transaksi dengan `lockForUpdate`**,
  sehingga dua petugas yang menekan tombol bersamaan tidak dapat menerbitkan
  surat dua kali.
- Penomoran surat (`App\Services\LetterNumbering`) mengunci baris urutan, dan
  bentuknya mengikuti contoh kantor: `470/E-001/Pem-BI/K-BTN/V/2026`.
- Warga dapat **melihat pratinjau** surat sebelum ditandatangani; pratinjau tidak
  membawa nomor, tanda tangan, atau QR.

---

## Peta kode

```
app/
  Enums/            peran, status, jenis konten, jabatan penanda tangan
  Http/
    Controllers/    Admin, Publikasi, Rt, Staff, Api\V1, plus portal publik
    Middleware/     AddSecurityHeaders, EnsureRole, EnsureAccountIsActive,
                    HandleInertiaRequests (prop bersama)
    Requests/       validasi form yang dipakai lebih dari satu tempat
  Models/           Resident, Family, Submission, Content, VillageOfficial, …
  Policies/         izin per-catatan
  Services/         AuditLogger, SubmissionWorkflow, LetterIssuer,
                    LetterNumbering, QrCode, ResidentImporter, ResidentExporter
  Support/          PersonalData (enkripsi + blind index), PortalCache,
                    ResidentSheet (kontrak kolom spreadsheet), OpenApi
resources/js/
  pages/            satu berkas per layar Inertia
  components/sid/   komponen khas aplikasi ini
  layouts/          kerangka portal, dashboard, dan auth
  lib/              helper kecil tanpa state (mis. unduhan berkas)
routes/web.php      seluruh rute web, dikelompokkan menurut peran
docs/               ARCHITECTURE.md, OPERATIONS.md, API.md, CODE_STYLE.md
```

---

## Perintah yang sering dipakai

```bash
# tes
vendor/bin/pest
vendor/bin/pest tests/Feature/Sid/DomicileLetterTest.php

# analisis statis (butuh memori besar)
vendor/bin/phpstan analyse --memory-limit=1G

# gaya kode
vendor/bin/pint          # php
npm run lint             # eslint --fix
npm run format           # prettier
npm run types:check      # vue-tsc

# build produksi
npm run build
```

---

## Keamanan singkat

Rinciannya ada di [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md#keamanan); ini
yang perlu diketahui sebelum menyentuh kode:

- **NIK dan nomor KK disimpan terenkripsi.** Pencarian persis dilakukan lewat
  *blind index* (`App\Support\PersonalData`), bukan lewat kolom cipher. Karena
  itu pencarian NIK sebagian memang tidak didukung.
- **Daftar hanya menampilkan NIK bertopeng.** Nomor utuh hanya muncul di halaman
  detail, dan pembukaan itu sendiri tercatat di jejak audit.
- **Ekspor data pribadi wajib menyebut tujuan** dan selalu menulis entri audit
  sebelum berkas dibuat.
- **Jejak audit tidak pernah menyimpan nilai rahasia** — daftar atribut yang
  disamarkan ada di `AuditLogger::REDACTED`.
- **Setiap perubahan status melewati `SubmissionWorkflow`**, tidak pernah lewat
  `->update(['status' => …])` langsung.

---

## Dokumentasi lain

| Berkas                                       | Isi                                                        |
| -------------------------------------------- | ---------------------------------------------------------- |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Model domain, siklus permintaan, keamanan, performa.        |
| [docs/OPERATIONS.md](docs/OPERATIONS.md)     | Deployment, impor/ekspor data warga, pemeliharaan.          |
| [docs/API.md](docs/API.md)                   | API publik dan API terautentikasi (v1).                     |
| [docs/CODE_STYLE.md](docs/CODE_STYLE.md)     | Konvensi penulisan kode dan komentar.                       |
