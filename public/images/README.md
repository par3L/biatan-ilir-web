# Aset gambar publik

## `logo-berau.png` — Lambang Kabupaten Berau (brand mark)

Header portal dan dasbor menampilkan **lambang resmi Kabupaten Berau** melalui
komponen `resources/js/components/sid/BrandMark.vue`. Komponen ini memuat berkas:

```
public/images/logo-berau.png
```

Selama berkas tersebut belum ada, tampilan **otomatis** memakai monogram "BI"
sebagai cadangan (tidak ada gambar rusak). Begitu berkas resmi diletakkan di
path di atas, lambang langsung muncul tanpa perubahan kode.

### Cara memasang

1. Unduh lambang resmi Kabupaten Berau dari sumber pemerintah/resmi
   (mis. laman resmi Pemkab Berau atau berkas SVG/PNG resmi yang Anda miliki).
   Utamakan berkas berlatar transparan (PNG) atau vektor (SVG).
2. Simpan sebagai `public/images/logo-berau.png`.
   - Bila memakai SVG, simpan sebagai `logo-berau.svg` lalu ubah baris `src`
     pada `BrandMark.vue` menjadi `/images/logo-berau.svg`.
3. Muat ulang halaman. Lambang tampil di header portal, header dasbor, dan
   dapat pula dipasang sebagai favicon (`public/favicon.svg` / `apple-touch-icon.png`).

> Lambang daerah adalah simbol resmi pemerintah; gunakan berkas otoritatif milik
> desa/kabupaten. Berkas lambang sengaja tidak disertakan dalam repositori ini.
