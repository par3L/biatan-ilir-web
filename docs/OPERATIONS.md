# Panduan operasional

Dokumen ini untuk dua pembaca: **petugas kantor kampung** yang memakai aplikasi
sehari-hari, dan **siapa pun yang men-deploy atau merawatnya**.

---

## Bagian 1 — untuk petugas kantor

### Mengisi data warga dari Excel

Menu **Data warga → Impor**.

Aplikasi mengenali kolom dari **judulnya**, bukan dari posisinya. Urutan kolom
boleh berbeda, kolom yang tidak dipakai boleh dihapus, dan kolom tambahan milik
kantor (nomor urut, catatan RT) boleh tetap ada — kolom yang tidak dikenali
hanya dilaporkan, tidak membuat impor gagal.

**Kolom wajib:** NIK, Nama Lengkap, Jenis Kelamin, RT, Status Penduduk.
**Kolom opsional:** Tempat Lahir, Tanggal Lahir, Agama, Pendidikan, Pekerjaan,
Status Perkawinan, Kewarganegaraan, Alamat, No. Kartu Keluarga.

Judul kolom boleh ditulis dengan ejaan lain — "TGL LAHIR", "jk", "No. KK",
"N I K" semuanya dikenali. Daftar lengkapnya ada pada tombol **"Lihat daftar
kolom yang dikenali"** di layar impor.

Nilai juga dibaca longgar:

| Kolom          | Yang diterima                                              |
| -------------- | ---------------------------------------------------------- |
| Jenis Kelamin  | `L`, `P`, `Laki-laki`, `Perempuan`, `pria`, `wanita`       |
| RT             | `1`, `01`, `RT 1`, `RT 001`                                 |
| Tanggal Lahir  | `1990-01-25`, `25/01/1990`, `25 Januari 1990`, kolom tanggal Excel |
| Status Penduduk| `tetap`, `pindah`, `meninggal` (juga `Penduduk Tetap`, `wafat`) |

> ### ⚠ Format kolom NIK dan No. KK harus **Teks**
>
> Excel hanya menyimpan 15 angka bermakna. NIK 16 angka yang diketik ke kolom
> *Angka* akan kehilangan digit terakhirnya **sebelum berkasnya sampai ke
> aplikasi**, dan itu tidak dapat diperbaiki dari sini. Karena itu aplikasi
> **menolak** baris yang NIK-nya terbaca sebagai angka, dan memberi tahu cara
> memperbaikinya.
>
> Cara paling aman: unduh **template .xlsx** dari layar impor dan ketik di sana.

**Impor bersifat semua-atau-tidak sama sekali.** Bila ada satu baris yang
bermasalah, tidak ada satu pun data yang disimpan, dan layar menampilkan nomor
baris beserta alasannya untuk setiap baris yang ditolak. Perbaiki berkasnya lalu
unggah ulang. Ini disengaja: register yang terisi separuh tidak dapat dibedakan
dari yang terisi penuh hanya dengan melihatnya.

Yang juga diperiksa: NIK yang sudah ada di register, dan NIK yang muncul dua
kali di dalam berkas yang sama.

### Mengekspor data warga

Menu **Data warga → Ekspor**.

- Berkas yang keluar berisi **baris yang sedang tampil** — mengikuti pencarian
  dan filter yang sedang aktif. Semakin sempit filternya, semakin sedikit data
  pribadi yang keluar dari kantor.
- **Tujuan penggunaan wajib diisi** dan dicatat pada log audit sebelum berkas
  dibuat (BR-07).
- Berkasnya `.xlsx` dengan kolom yang sama persis seperti impor, jadi data dapat
  diekspor, diperbaiki di Excel, lalu dimasukkan kembali.

### Menyunting struktur perangkat kampung

Menu **Publikasi → Struktur perangkat**. Inilah yang tampil di halaman publik
`/structure`.

- Susunannya adalah **pohon**: setiap perangkat punya satu atasan langsung.
  Hanya Kepala Kampung yang dibiarkan **tanpa atasan** — halaman publik
  menampilkan perangkat tanpa atasan sebagai pimpinan.
- Menghapus seorang perangkat **memindahkan bawahannya ke atasan orang yang
  dihapus**, bukan menjadikan mereka pimpinan.
- Jabatan yang sedang kosong sebaiknya **disembunyikan** (ikon mata), bukan
  dihapus.
- Hanya **kontak dinas** yang boleh dicantumkan. Nomor pribadi tidak boleh
  ditayangkan di halaman publik (BR-03).

### Menyunting berita, produk, dan wisata

Menu **Publikasi → Kelola konten**, lalu pilih tab **Produk** / **Berita** /
**Wisata**. Semuanya memakai editor yang sama.

- **Draf tidak terlihat di portal.** Item dapat disiapkan lebih dulu dan
  ditayangkan dengan satu klik.
- Kolom **Fakta tambahan** (key/value) yang mengisi halaman detail produk:
  "Pelaku usaha", "Harga", "Kontak", dan seterusnya.

### Gambar latar halaman

Foto latar banner ada di `public/images/static/backgrounds/`. Untuk menambah
foto baru (madu kelulut, pantai, kebun warga): simpan berkas `.webp` di folder
itu, lalu petakan pada `resources/js/lib/banners.ts` — satu baris per halaman.
Foto **harus** disimpan sendiri; kebijakan keamanan peramban memblokir gambar
dari server luar.

---

## Bagian 2 — untuk yang merawat sistem

### Deployment pertama kali

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan key:generate          # sekali saja, simpan APP_KEY
php artisan migrate --force
php artisan db:seed --class=InitialDataSeeder
php artisan storage:link

php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **`APP_KEY` adalah kunci enkripsi NIK.** Kehilangan atau menggantinya membuat
> seluruh NIK dan nomor KK yang tersimpan tidak dapat dibaca lagi — blind index
> masih ada, tetapi nilai aslinya hilang. Simpan dan cadangkan seperti kata
> sandi basis data.

### `.env` yang wajib diperiksa sebelum publik

| Kunci                   | Nilai produksi                                   |
| ----------------------- | ------------------------------------------------ |
| `APP_ENV`               | `production`                                     |
| `APP_DEBUG`             | `false` — halaman error jangan pernah membocorkan stack trace |
| `APP_URL`               | URL https yang sebenarnya                        |
| `SESSION_SECURE_COOKIE` | `true` (wajib bila situs dilayani lewat TLS)     |
| `SESSION_ENCRYPT`       | `true`                                           |
| `CACHE_STORE`           | `file` atau `redis` — bukan `database`, agar halaman publik tidak menyentuh DB |

### Akun super admin awal

`InitialDataSeeder` membuat satu akun super admin dari
`INITIAL_ADMIN_NAME` / `INITIAL_ADMIN_EMAIL` / `INITIAL_ADMIN_PASSWORD`.
Kosongkan `INITIAL_ADMIN_PASSWORD` agar sandi kuat dibuatkan dan **dicetak sekali
ke terminal** — salin saat itu juga.

### Cadangan

Yang harus dicadangkan:

1. Basis data (berisi register kependudukan, pengajuan, dan jejak audit).
2. `storage/app/public` (gambar konten, foto perangkat).
3. `storage/app/private` atau disk `local` (lampiran persyaratan warga).
4. **`APP_KEY`**, terpisah dari cadangan basis data.

### Pemeriksaan sebelum merilis perubahan

```bash
vendor/bin/pest                                # 226 tes
vendor/bin/phpstan analyse --memory-limit=1G   # nol galat
vendor/bin/pint --test                         # gaya php
npm run lint:check && npm run types:check      # eslint + vue-tsc
npm run build                                  # aset produksi
```

Semuanya harus bersih. Suite tes memuat berkas yang secara khusus mengunci
temuan keamanan yang pernah nyata terjadi — `LetterHardeningTest`,
`PenetrationTest`, `PrivilegeEscalationTest`, `AccessControlTest`. Bila salah
satunya gagal, itu bukan tes yang perlu diperbaiki.

### Pemeliharaan berkala

| Tugas                            | Irama                                          |
| -------------------------------- | ---------------------------------------------- |
| Tinjau log audit                 | Bulanan — cari `export.data` dan `access.personal_data` yang tidak dikenali |
| Perbarui dependensi keamanan     | `composer audit` dan `npm audit` tiap kuartal   |
| Arsipkan pengajuan yang selesai   | Lewat menu Arsip; menjaga antrean tetap ringkas |
| Periksa cadangan benar-benar pulih | Setengah tahunan — cadangan yang belum pernah dipulihkan bukan cadangan |

### Hal yang belum ada

Jujur dicatat agar tidak dianggap sudah selesai:

- **Pencabutan surat** belum diimplementasikan. Kolom `validity_status`,
  `revoked_at`, dan `revocation_reason` sudah ada di skema dan halaman
  verifikasi publik sudah membacanya, tetapi belum ada layar yang menulisnya.
- **PDF sisi server** belum ada; surat dicetak lewat dialog cetak peramban dari
  halaman `letter/Print`.
- **Masa berlaku surat** masih dipatok enam bulan di kode, belum dapat diatur
  per jenis surat.
- **Kompresi gzip/brotli dan cache aset** adalah konfigurasi web server
  (Nginx/Apache), bukan bagian dari aplikasi.
