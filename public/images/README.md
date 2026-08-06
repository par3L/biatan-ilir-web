# aset gambar publik

Logo situs disimpan langsung di `public/` agar dapat diakses tanpa bergantung
pada `php artisan storage:link`:

| berkas | dipakai di |
| --- | --- |
| `public/logo_berau.svg` | header portal & dasbor (`BrandMark.vue`), hero beranda, favicon |
| `public/logo_KKN.svg` | kredit KKN 52 di footer portal (ukuran kecil, 28px) |

## favicon

Ikon utama memakai `logo_berau.svg`. Sebagai cadangan untuk peramban yang belum
mendukung favicon SVG, tersedia berkas hasil "flatten" dari SVG yang sama:

- `public/favicon-32.png`
- `public/apple-touch-icon.png` (180px)
- `public/favicon-192.png`
- `public/favicon.ico` — wajib ada karena peramban memintanya sendiri di root

### cara membuat ulang berkas cadangan

Kedua SVG bukan vektor murni: masing-masing membungkus dua gambar PNG berukuran
sama ditambah filter. Strukturnya:

- satu PNG berisi **artwork berwarna**
- satu PNG berisi **mask**, yang oleh `feColorMatrix` diubah menjadi alpha
  memakai luminansi Rec.709 (`0.2126 R + 0.7152 G + 0.0722 B`)
- `transform="matrix(...)"` bersama `viewBox` memotong bagian yang tampak

Jadi piksel akhir = warna dari gambar pertama, alpha dari luminansi mask.
Skrip pembuat berkas cadangan mengikuti aturan itu; jalankan ulang bila logo
diganti. GD dapat membaca PNG di dalam SVG tersebut, sehingga tidak perlu
pustaka SVG tambahan.

> Catatan ukuran: `logo_berau.svg` ± 4,5 MB dan `logo_KKN.svg` ± 1,5 MB karena
> berisi bitmap ber-base64, bukan vektor. Bila suatu saat tersedia versi vektor
> asli (atau PNG/WebP terkompresi), menggantinya akan sangat mengurangi bobot
> halaman.
