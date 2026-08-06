# API Kampung Biatan Ilir

API JSON resmi untuk portal kampung dan layanan surat warga Kampung Biatan Ilir
(Kec. Biatan, Kab. Berau, Kalimantan Timur).

API ini **melengkapi** aplikasi web (SPA berbasis Inertia + Vue), bukan
menggantikannya. Aplikasi web tetap menjadi antarmuka utama; API ditujukan untuk
integrasi pihak ketiga, aplikasi seluler warga, dan otomasi.

- **Base URL:** `{APP_URL}/api`
- **Versi saat ini:** `v1` → semua endpoint berawalan `/api/v1`
- **Format:** `application/json` (unggah berkas memakai `multipart/form-data`)
- **Dokumentasi interaktif:** [`/api/docs`](/api/docs) — swa-inang, tanpa CDN
- **Spesifikasi OpenAPI 3.1:** [`/api/openapi.json`](/api/openapi.json)

---

## Cakupan

Dua audiens, sesuai SRS §6.4:

| Cakupan | Autentikasi | Contoh |
| --- | --- | --- |
| **Publik** | Tidak | katalog layanan, berita/produk/wisata, statistik, perangkat kampung, profil kampung, verifikasi surat |
| **Warga** | Token Bearer | pengajuan surat milik sendiri, unggah/unduh berkas |

Akun sisi warga mencakup **Warga** dan **Ketua RT** (keduanya boleh memperoleh
token). Petugas (Staff Publikasi, Staff Verifikasi, Staff Pejabat, Super Admin)
**tidak** memiliki endpoint di API ini — mereka bekerja melalui dasbor web. Ini
menjaga permukaan API tetap minimal.

---

## Autentikasi

API bersifat *stateless*. Warga menukar kredensial dengan token akses pribadi
(Laravel Sanctum), lalu mengirimnya sebagai token Bearer.

### 1. Terbitkan token

```http
POST /api/v1/auth/token
Content-Type: application/json

{
  "email": "warga@biatanilir.desa.id",
  "password": "password",
  "device_name": "Aplikasi Android Budi"
}
```

```json
201 Created
{
  "token": "12|abcdefg...",
  "token_type": "Bearer",
  "user": { "id": 1, "name": "Budi", "role": "citizen", "active": true, ... }
}
```

Hanya akun **warga** yang dilayani. Email/kata sandi salah, atau akun bukan
warga, dijawab `422` dengan pesan generik — endpoint tidak dapat dipakai untuk
menebak akun terdaftar.

### 2. Kirim token pada tiap permintaan

```http
GET /api/v1/submissions
Authorization: Bearer 12|abcdefg...
Accept: application/json
```

### 3. Profil & logout

- `GET /api/v1/auth/me` — profil warga saat ini.
- `DELETE /api/v1/auth/token` — cabut token yang sedang dipakai (logout satu perangkat).

### Status akun

Token hanya membuktikan bahwa ia pernah diterbitkan, bukan bahwa akunnya masih
berlaku. Karena itu setiap permintaan terautentikasi juga memeriksa status akun:
bila akun sudah dinonaktifkan atau ditolak, permintaan dijawab `403` **dan token
tersebut langsung dicabut**. Klien sebaiknya menangani `403` dengan meminta warga
masuk kembali.

---

## Endpoint

### Publik

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/v1/services` | Katalog jenis surat aktif |
| GET | `/v1/services/{slug}` | Detail layanan + persyaratan + skema formulir |
| GET | `/v1/content/{type}` | Feed konten (`news`, `product`, `tourism`), berpaginasi |
| GET | `/v1/content/{type}/{slug}` | Detail satu konten |
| GET | `/v1/statistics` | Statistik kampung (dengan sumber & tanggal) |
| GET | `/v1/officials` | Struktur perangkat kampung |
| GET | `/v1/village` | Identitas, profil, dan lokasi kampung |
| GET | `/v1/verify/{token}` | Verifikasi keaslian surat dari token QR |

### Warga (perlu token)

| Metode | Path | Keterangan |
| --- | --- | --- |
| GET | `/v1/submissions` | Riwayat pengajuan sendiri (saring status/periode) |
| POST | `/v1/submissions` | Buat draf (jenis surat pada kolom `letter_type`) |
| GET | `/v1/submissions/{ticket_no}` | Detail pengajuan |
| PATCH | `/v1/submissions/{ticket_no}` | Perbarui isian draf |
| DELETE | `/v1/submissions/{ticket_no}` | Hapus draf |
| POST | `/v1/submissions/{ticket_no}/submit` | Kirim untuk diproses |
| POST | `/v1/submissions/{ticket_no}/cancel` | Batalkan pengajuan |
| POST | `/v1/submissions/{ticket_no}/attachments` | Unggah berkas persyaratan |
| GET | `/v1/attachments/{id}` | Unduh berkas (aliran privat) |
| DELETE | `/v1/attachments/{id}` | Hapus berkas |

---

## Alur pengajuan surat

Alur ini memakai domain yang sama persis dengan dasbor web: kebijakan
otorisasi, mesin keadaan `SubmissionWorkflow`, dan jejak audit dipakai bersama.

1. **Pilih layanan** — `GET /v1/services/{slug}` untuk membaca `fields`
   (skema formulir) dan `requirements` (berkas wajib, lengkap dengan `id`-nya).
2. **Buat draf** — `POST /v1/submissions` dengan `letter_type` (slug layanan),
   `purpose`, dan `form_data` (kunci `form_data` sesuai `fields[].key`).
   Mengembalikan pengajuan dengan `ticket_no`.
3. **Unggah berkas** — `POST /v1/submissions/{ticket_no}/attachments`
   (`multipart/form-data`: `file` + `requirement_id`) untuk tiap persyaratan.
   Cek `missing_requirements` pada detail pengajuan.
4. **Kirim** — `POST /v1/submissions/{ticket_no}/submit`. Gagal `422` bila masih
   ada berkas wajib yang kurang atau akun belum terverifikasi.
5. **Pantau** — `GET /v1/submissions/{ticket_no}` menampilkan `status`,
   `history` (linimasa), dan `document` (surat terbit + `verification_url`).

---

## Batas laju (rate limit)

| Grup | Batas | Kunci |
| --- | --- | --- |
| Baca publik | 60/menit | IP |
| Warga terautentikasi | 120/menit | token |
| Penerbitan token | 6/menit | IP |
| Verifikasi surat | 30/menit | IP |

Header `X-RateLimit-Limit` dan `X-RateLimit-Remaining` disertakan. Melewati
batas dijawab `429 Too Many Requests`.

---

## Bentuk respons

Item tunggal dibungkus `data`; koleksi memakai `data` array; koleksi
berpaginasi menambahkan `links` dan `meta`.

```json
{
  "data": [ ... ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "last_page": 5, "per_page": 15, "total": 68 }
}
```

### Galat

| Status | Arti |
| --- | --- |
| `401` | Token tidak ada / tidak valid |
| `403` | Terautentikasi tetapi tidak berhak |
| `404` | Sumber daya tidak ditemukan |
| `422` | Validasi gagal (`{ "message": "...", "errors": { "field": ["..."] } }`) |
| `429` | Batas laju terlampaui |

Seluruh galat pada `/api/*` selalu dirender sebagai JSON.

---

## Privasi & keamanan

Sejalan dengan SRS §5.3 (minimalisasi data) dan §6:

- **NIK tidak pernah** dikembalikan utuh — hanya bentuk tersamar (`nik_masked`).
- **Berkas** (scan KTP/KK) berada di disk privat. Tidak ada URL publik; setiap
  unduhan dialirkan setelah lolos kebijakan dan ditandai `no-store`.
- **Verifikasi surat** menyamarkan nama pemohon dan tidak membuka NIK maupun isi
  surat — pemegang kertas sudah dapat membacanya, penebak token tidak boleh.
- **Token QR** surat tidak diekspos di endpoint milik warga.
- Setiap aksi warga (buat, ubah, kirim, unggah, unduh berkas) menulis **jejak
  audit**.

---

## Contoh cepat (cURL)

```bash
# 1. Ambil token
TOKEN=$(curl -s -X POST {APP_URL}/api/v1/auth/token \
  -H 'Content-Type: application/json' \
  -d '{"email":"warga@biatanilir.desa.id","password":"password","device_name":"cli"}' \
  | php -r 'echo json_decode(file_get_contents("php://stdin"))->token;')

# 2. Lihat riwayat pengajuan
curl -s {APP_URL}/api/v1/submissions -H "Authorization: Bearer $TOKEN"

# 3. Verifikasi surat (publik)
curl -s {APP_URL}/api/v1/verify/CONTOH_TOKEN_QR
```

---

## Impor ke Postman / Insomnia

Impor `{APP_URL}/api/openapi.json` langsung sebagai koleksi. Spesifikasi yang
sama memberi tenaga pada halaman dokumentasi interaktif di `/api/docs`.
