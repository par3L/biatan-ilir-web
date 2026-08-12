<?php

declare(strict_types=1);

namespace App\Support;

/**
 * the machine-readable OpenAPI 3.1 description of the public + citizen json api.
 *
 * kept in php rather than a static file so the server url tracks configuration
 * and the document lives under version control beside the code it describes.
 * served verbatim at `/api/openapi.json` and rendered by the docs page at
 * `/api/docs`.
 */
final class OpenApi
{
    /**
     * @return array<string, mixed>
     */
    public static function document(): array
    {
        return [
            'openapi' => '3.1.0',
            'info' => self::info(),
            'servers' => [
                ['url' => rtrim((string) config('app.url'), '/').'/api', 'description' => 'Server ini'],
            ],
            'tags' => self::tags(),
            'security' => [['bearerAuth' => []]],
            'paths' => self::paths(),
            'components' => [
                'securitySchemes' => self::securitySchemes(),
                'schemas' => self::schemas(),
                'responses' => self::commonResponses(),
                'parameters' => self::commonParameters(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function info(): array
    {
        return [
            'title' => 'API Kampung Biatan Ilir',
            'version' => '1.0.0',
            'summary' => 'API publik dan warga untuk portal & layanan e-surat Kampung Biatan Ilir.',
            'description' => <<<'MD'
                API JSON resmi Kampung Biatan Ilir, Kecamatan Biatan, Kabupaten Berau,
                Kalimantan Timur.

                API ini melengkapi aplikasi web (SPA) — bukan menggantikannya. Dua
                cakupan tersedia:

                - **Publik** — pembacaan data kampung tanpa autentikasi: katalog layanan,
                  berita, produk & wisata, statistik, perangkat kampung, profil kampung, dan
                  verifikasi keaslian surat.
                - **Warga** — alur pengajuan surat milik warga sendiri, diamankan
                  dengan token Sanctum (Bearer). Petugas bekerja melalui dasbor web dan
                  tidak memiliki endpoint di API ini.

                ### Autentikasi
                Tukar email & kata sandi di `POST /v1/auth/token` untuk mendapat token,
                lalu sertakan pada setiap permintaan:

                ```
                Authorization: Bearer {token}
                ```

                ### Format
                Seluruh badan permintaan dan respons berformat `application/json`
                (kecuali unggah berkas yang memakai `multipart/form-data`). Waktu
                memakai ISO-8601. Data koleksi dibungkus `{ "data": [...] }`; endpoint
                berpaginasi menambahkan `links` dan `meta`.

                ### Batas laju (rate limit)
                - Baca publik: 60 permintaan/menit per IP.
                - Warga terautentikasi: 120 permintaan/menit per token.
                - Penerbitan token: 6 permintaan/menit per IP.
                - Verifikasi surat: 30 permintaan/menit per IP.

                Header `X-RateLimit-Limit` dan `X-RateLimit-Remaining` disertakan; status
                `429` dikembalikan bila batas terlampaui.
                MD,
            'contact' => [
                'name' => 'Kantor Kampung Biatan Ilir',
                'email' => 'admin@biatanilir.desa.id',
            ],
            'license' => ['name' => 'Penggunaan internal pemerintah kampung'],
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private static function tags(): array
    {
        return [
            ['name' => 'Autentikasi', 'description' => 'Penerbitan dan pencabutan token warga.'],
            ['name' => 'Layanan', 'description' => 'Katalog jenis surat yang dapat diajukan.'],
            ['name' => 'Konten', 'description' => 'Berita, produk kampung, dan destinasi wisata.'],
            ['name' => 'Statistik', 'description' => 'Statistik kampung beserta sumber dan tanggal.'],
            ['name' => 'Perangkat Kampung', 'description' => 'Struktur dan kontak resmi perangkat kampung.'],
            ['name' => 'Profil Kampung', 'description' => 'Identitas, profil naratif, dan lokasi kampung.'],
            ['name' => 'Verifikasi', 'description' => 'Pemeriksaan keaslian surat melalui token QR.'],
            ['name' => 'Pengajuan', 'description' => 'Alur pengajuan surat milik warga.'],
            ['name' => 'Berkas', 'description' => 'Unggah, unduh, dan hapus berkas persyaratan.'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function securitySchemes(): array
    {
        return [
            'bearerAuth' => [
                'type' => 'http',
                'scheme' => 'bearer',
                'bearerFormat' => 'Sanctum personal access token',
                'description' => 'Token diperoleh dari `POST /v1/auth/token`.',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function commonParameters(): array
    {
        return [
            'page' => [
                'name' => 'page',
                'in' => 'query',
                'description' => 'Nomor halaman.',
                'required' => false,
                'schema' => ['type' => 'integer', 'minimum' => 1, 'default' => 1],
            ],
            'perPage' => [
                'name' => 'per_page',
                'in' => 'query',
                'description' => 'Jumlah item per halaman (maksimal 50).',
                'required' => false,
                'schema' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function commonResponses(): array
    {
        return [
            'Unauthorized' => [
                'description' => 'Token tidak ada atau tidak valid.',
                'content' => ['application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/Error'],
                    'example' => ['message' => 'Unauthenticated.'],
                ]],
            ],
            'Forbidden' => [
                'description' => 'Terautentikasi, tetapi tidak berhak atas sumber daya ini — atau akun sudah tidak aktif (token otomatis dicabut).',
                'content' => ['application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/Error'],
                    'example' => ['message' => 'This action is unauthorized.'],
                ]],
            ],
            'NotFound' => [
                'description' => 'Sumber daya tidak ditemukan.',
                'content' => ['application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/Error'],
                    'example' => ['message' => 'Data tidak ditemukan.'],
                ]],
            ],
            'ValidationError' => [
                'description' => 'Data yang dikirim tidak lolos validasi.',
                'content' => ['application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/ValidationError'],
                    'example' => [
                        'message' => 'Tuliskan untuk apa surat ini akan digunakan.',
                        'errors' => ['purpose' => ['Tuliskan untuk apa surat ini akan digunakan.']],
                    ],
                ]],
            ],
            'TooManyRequests' => [
                'description' => 'Batas laju terlampaui. Coba lagi setelah beberapa saat.',
                'content' => ['application/json' => [
                    'schema' => ['$ref' => '#/components/schemas/Error'],
                    'example' => ['message' => 'Too Many Attempts.'],
                ]],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function paths(): array
    {
        return [
            ...self::authPaths(),
            ...self::publicPaths(),
            ...self::submissionPaths(),
            ...self::attachmentPaths(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function authPaths(): array
    {
        return [
            '/v1/auth/token' => [
                'post' => [
                    'tags' => ['Autentikasi'],
                    'summary' => 'Terbitkan token warga',
                    'description' => 'Menukar email & kata sandi warga dengan token akses. Hanya akun sisi warga (Warga & Ketua RT) yang dilayani; petugas ditolak.',
                    'security' => [],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => [
                            'schema' => ['$ref' => '#/components/schemas/TokenRequest'],
                            'example' => [
                                'email' => 'warga@biatanilir.desa.id',
                                'password' => 'password',
                                'device_name' => 'Aplikasi Android Budi',
                            ],
                        ]],
                    ],
                    'responses' => [
                        '201' => [
                            'description' => 'Token diterbitkan.',
                            'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/TokenResponse']]],
                        ],
                        '422' => ['$ref' => '#/components/responses/ValidationError'],
                        '429' => ['$ref' => '#/components/responses/TooManyRequests'],
                    ],
                ],
                'delete' => [
                    'tags' => ['Autentikasi'],
                    'summary' => 'Cabut token saat ini',
                    'description' => 'Mencabut token yang dipakai pada permintaan ini (logout satu perangkat).',
                    'responses' => [
                        '200' => [
                            'description' => 'Token dicabut.',
                            'content' => ['application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/Message'],
                                'example' => ['message' => 'Token dicabut.'],
                            ]],
                        ],
                        '401' => ['$ref' => '#/components/responses/Unauthorized'],
                    ],
                ],
            ],
            '/v1/auth/me' => [
                'get' => [
                    'tags' => ['Autentikasi'],
                    'summary' => 'Profil warga saat ini',
                    'responses' => [
                        '200' => [
                            'description' => 'Profil warga terautentikasi.',
                            'content' => ['application/json' => ['schema' => [
                                'type' => 'object',
                                'properties' => ['data' => ['$ref' => '#/components/schemas/User']],
                            ]]],
                        ],
                        '401' => ['$ref' => '#/components/responses/Unauthorized'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function publicPaths(): array
    {
        return [
            '/v1/services' => [
                'get' => [
                    'tags' => ['Layanan'],
                    'summary' => 'Daftar jenis surat',
                    'description' => 'Katalog seluruh layanan e-surat yang aktif, beserta persyaratannya.',
                    'security' => [],
                    'responses' => ['200' => self::collectionResponse('LetterType', 'Katalog layanan.')],
                ],
            ],
            '/v1/services/{slug}' => [
                'get' => [
                    'tags' => ['Layanan'],
                    'summary' => 'Detail satu jenis surat',
                    'description' => 'Satu layanan lengkap dengan persyaratan berkas dan skema formulir.',
                    'security' => [],
                    'parameters' => [self::slugParam('Slug jenis surat, mis. `surat-keterangan-domisili`.')],
                    'responses' => [
                        '200' => self::itemResponse('LetterType', 'Detail layanan.'),
                        '404' => ['$ref' => '#/components/responses/NotFound'],
                    ],
                ],
            ],
            '/v1/content/{type}' => [
                'get' => [
                    'tags' => ['Konten'],
                    'summary' => 'Feed konten menurut jenis',
                    'description' => 'Konten terpublikasi untuk satu jenis, terbaru dahulu, berpaginasi.',
                    'security' => [],
                    'parameters' => [
                        self::contentTypeParam(),
                        [
                            'name' => 'category', 'in' => 'query', 'required' => false,
                            'description' => 'Saring menurut kategori.',
                            'schema' => ['type' => 'string'],
                        ],
                        ['$ref' => '#/components/parameters/page'],
                        ['$ref' => '#/components/parameters/perPage'],
                    ],
                    'responses' => ['200' => self::paginatedResponse('Content', 'Feed konten berpaginasi.')],
                ],
            ],
            '/v1/content/{type}/{slug}' => [
                'get' => [
                    'tags' => ['Konten'],
                    'summary' => 'Detail satu konten',
                    'description' => 'Satu artikel/produk/destinasi terpublikasi lengkap dengan isi & galeri.',
                    'security' => [],
                    'parameters' => [self::contentTypeParam(), self::slugParam('Slug konten.')],
                    'responses' => [
                        '200' => self::itemResponse('Content', 'Detail konten.'),
                        '404' => ['$ref' => '#/components/responses/NotFound'],
                    ],
                ],
            ],
            '/v1/statistics' => [
                'get' => [
                    'tags' => ['Statistik'],
                    'summary' => 'Statistik kampung',
                    'security' => [],
                    'parameters' => [[
                        'name' => 'category', 'in' => 'query', 'required' => false,
                        'description' => 'Saring menurut kategori, mis. `wilayah`.',
                        'schema' => ['type' => 'string'],
                    ]],
                    'responses' => ['200' => self::collectionResponse('Statistic', 'Statistik terpublikasi.')],
                ],
            ],
            '/v1/officials' => [
                'get' => [
                    'tags' => ['Perangkat Kampung'],
                    'summary' => 'Struktur perangkat kampung',
                    'description' => 'Perangkat aktif; `supervisor_id` memungkinkan penyusunan bagan.',
                    'security' => [],
                    'responses' => ['200' => self::collectionResponse('Official', 'Daftar perangkat kampung.')],
                ],
            ],
            '/v1/village' => [
                'get' => [
                    'tags' => ['Profil Kampung'],
                    'summary' => 'Profil & lokasi kampung',
                    'security' => [],
                    'responses' => ['200' => [
                        'description' => 'Identitas, profil, dan lokasi kampung.',
                        'content' => ['application/json' => ['schema' => [
                            'type' => 'object',
                            'properties' => ['data' => ['$ref' => '#/components/schemas/Village']],
                        ]]],
                    ]],
                ],
            ],
            '/v1/verify/{token}' => [
                'get' => [
                    'tags' => ['Verifikasi'],
                    'summary' => 'Verifikasi keaslian surat',
                    'description' => 'Memeriksa surat dari token QR. Tidak menampilkan data pribadi lengkap: nama disamarkan, NIK & isi surat tidak dibuka.',
                    'security' => [],
                    'parameters' => [[
                        'name' => 'token', 'in' => 'path', 'required' => true,
                        'description' => 'Token QR pada surat.',
                        'schema' => ['type' => 'string'],
                    ]],
                    'responses' => [
                        '200' => self::itemResponse('Verification', 'Surat ditemukan.'),
                        '404' => [
                            'description' => 'Surat tidak ditemukan.',
                            'content' => ['application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/VerificationNotFound'],
                                'example' => ['valid' => false, 'message' => 'Surat tidak ditemukan. Periksa kembali kode QR atau tautan verifikasi.'],
                            ]],
                        ],
                        '429' => ['$ref' => '#/components/responses/TooManyRequests'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function submissionPaths(): array
    {
        return [
            '/v1/submissions' => [
                'get' => [
                    'tags' => ['Pengajuan'],
                    'summary' => 'Riwayat pengajuan warga',
                    'description' => 'Riwayat pengajuan milik warga terautentikasi, dengan saringan status & periode.',
                    'parameters' => [
                        [
                            'name' => 'status', 'in' => 'query', 'required' => false,
                            'description' => 'Saring menurut status.',
                            'schema' => ['$ref' => '#/components/schemas/SubmissionStatus'],
                        ],
                        ['name' => 'from', 'in' => 'query', 'required' => false, 'description' => 'Tanggal dibuat sejak (YYYY-MM-DD).', 'schema' => ['type' => 'string', 'format' => 'date']],
                        ['name' => 'to', 'in' => 'query', 'required' => false, 'description' => 'Tanggal dibuat sampai (YYYY-MM-DD).', 'schema' => ['type' => 'string', 'format' => 'date']],
                        ['$ref' => '#/components/parameters/page'],
                        ['$ref' => '#/components/parameters/perPage'],
                    ],
                    'responses' => [
                        '200' => self::paginatedResponse('SubmissionSummary', 'Riwayat pengajuan berpaginasi.'),
                        '401' => ['$ref' => '#/components/responses/Unauthorized'],
                    ],
                ],
                'post' => [
                    'tags' => ['Pengajuan'],
                    'summary' => 'Buat draf pengajuan',
                    'description' => 'Membuat draf pengajuan. Jenis surat disebutkan pada kolom `letter_type` (slug layanan aktif). Berkas diunggah terpisah, lalu draf dikirim.',
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => [
                            'schema' => ['$ref' => '#/components/schemas/SubmissionCreateRequest'],
                            'example' => [
                                'letter_type' => 'surat-keterangan-usaha',
                                'purpose' => 'Melamar pekerjaan',
                                'form_data' => ['occupation' => 'Wiraswasta', 'destination' => 'PT Sejahtera'],
                            ],
                        ]],
                    ],
                    'responses' => [
                        '201' => self::itemResponse('SubmissionDetail', 'Draf dibuat.'),
                        '401' => ['$ref' => '#/components/responses/Unauthorized'],
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                        '422' => ['$ref' => '#/components/responses/ValidationError'],
                    ],
                ],
            ],
            '/v1/submissions/{ticket_no}' => [
                'get' => [
                    'tags' => ['Pengajuan'],
                    'summary' => 'Detail pengajuan',
                    'parameters' => [self::ticketParam()],
                    'responses' => [
                        '200' => self::itemResponse('SubmissionDetail', 'Detail pengajuan.'),
                        '401' => ['$ref' => '#/components/responses/Unauthorized'],
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                        '404' => ['$ref' => '#/components/responses/NotFound'],
                    ],
                ],
                'patch' => [
                    'tags' => ['Pengajuan'],
                    'summary' => 'Perbarui isian draf',
                    'description' => 'Memperbarui isian formulir selama pengajuan masih dapat diubah (draf / perlu perbaikan).',
                    'parameters' => [self::ticketParam()],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/SubmissionRequest']]],
                    ],
                    'responses' => [
                        '200' => self::itemResponse('SubmissionDetail', 'Draf diperbarui.'),
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                        '422' => ['$ref' => '#/components/responses/ValidationError'],
                    ],
                ],
                'delete' => [
                    'tags' => ['Pengajuan'],
                    'summary' => 'Hapus draf',
                    'description' => 'Menghapus draf yang belum dikirim.',
                    'parameters' => [self::ticketParam()],
                    'responses' => [
                        '200' => ['description' => 'Draf dihapus.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Message']]]],
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                    ],
                ],
            ],
            '/v1/submissions/{ticket_no}/submit' => [
                'post' => [
                    'tags' => ['Pengajuan'],
                    'summary' => 'Kirim pengajuan',
                    'description' => 'Mengirim draf untuk diproses. Semua berkas wajib harus lengkap dan akun sudah terverifikasi.',
                    'parameters' => [self::ticketParam()],
                    'responses' => [
                        '200' => self::itemResponse('SubmissionDetail', 'Pengajuan terkirim.'),
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                        '422' => [
                            'description' => 'Berkas wajib belum lengkap.',
                            'content' => ['application/json' => [
                                'schema' => ['$ref' => '#/components/schemas/ValidationError'],
                                'example' => ['message' => 'Masih ada berkas persyaratan wajib yang belum diunggah.', 'errors' => ['attachments' => ['Masih ada berkas persyaratan wajib yang belum diunggah.']]],
                            ]],
                        ],
                    ],
                ],
            ],
            '/v1/submissions/{ticket_no}/cancel' => [
                'post' => [
                    'tags' => ['Pengajuan'],
                    'summary' => 'Batalkan pengajuan',
                    'parameters' => [self::ticketParam()],
                    'responses' => [
                        '200' => self::itemResponse('SubmissionDetail', 'Pengajuan dibatalkan.'),
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function attachmentPaths(): array
    {
        return [
            '/v1/submissions/{ticket_no}/attachments' => [
                'post' => [
                    'tags' => ['Berkas'],
                    'summary' => 'Unggah berkas persyaratan',
                    'description' => 'Mengunggah satu berkas (JPG/PNG/PDF, maks 5 MB) untuk sebuah persyaratan. Mengunggah ulang persyaratan yang sama akan menggantikan berkas sebelumnya.',
                    'parameters' => [self::ticketParam()],
                    'requestBody' => [
                        'required' => true,
                        'content' => ['multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'required' => ['file', 'requirement_id'],
                                'properties' => [
                                    'file' => ['type' => 'string', 'format' => 'binary', 'description' => 'Berkas JPG, PNG, atau PDF (maks 5 MB).'],
                                    'requirement_id' => ['type' => 'integer', 'description' => 'ID persyaratan (dari detail layanan).'],
                                ],
                            ],
                        ]],
                    ],
                    'responses' => [
                        '201' => self::itemResponse('Attachment', 'Berkas diunggah.'),
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                        '422' => ['$ref' => '#/components/responses/ValidationError'],
                    ],
                ],
            ],
            '/v1/attachments/{id}' => [
                'get' => [
                    'tags' => ['Berkas'],
                    'summary' => 'Unduh berkas',
                    'description' => 'Mengalirkan berkas dari disk privat. Respons ditandai `no-store`. Hanya pemilik pengajuan (atau petugas) yang berhak.',
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'responses' => [
                        '200' => ['description' => 'Aliran berkas biner.', 'content' => ['application/octet-stream' => ['schema' => ['type' => 'string', 'format' => 'binary']]]],
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                        '404' => ['$ref' => '#/components/responses/NotFound'],
                    ],
                ],
                'delete' => [
                    'tags' => ['Berkas'],
                    'summary' => 'Hapus berkas',
                    'description' => 'Menghapus berkas selama pengajuan masih dapat diubah.',
                    'parameters' => [['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']]],
                    'responses' => [
                        '200' => ['description' => 'Berkas dihapus.', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Message']]]],
                        '403' => ['$ref' => '#/components/responses/Forbidden'],
                    ],
                ],
            ],
        ];
    }

    // helpers

    /**
     * @return array<string, mixed>
     */
    private static function slugParam(string $description): array
    {
        return ['name' => 'slug', 'in' => 'path', 'required' => true, 'description' => $description, 'schema' => ['type' => 'string']];
    }

    /**
     * @return array<string, mixed>
     */
    private static function ticketParam(): array
    {
        return ['name' => 'ticket_no', 'in' => 'path', 'required' => true, 'description' => 'Nomor tiket pengajuan, mis. `BI-260726-A1B2C`.', 'schema' => ['type' => 'string']];
    }

    /**
     * @return array<string, mixed>
     */
    private static function contentTypeParam(): array
    {
        return [
            'name' => 'type', 'in' => 'path', 'required' => true,
            'description' => 'Jenis konten.',
            'schema' => ['type' => 'string', 'enum' => ['news', 'product', 'tourism']],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function collectionResponse(string $schema, string $description): array
    {
        return [
            'description' => $description,
            'content' => ['application/json' => ['schema' => [
                'type' => 'object',
                'properties' => ['data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/'.$schema]]],
            ]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function itemResponse(string $schema, string $description): array
    {
        return [
            'description' => $description,
            'content' => ['application/json' => ['schema' => [
                'type' => 'object',
                'properties' => ['data' => ['$ref' => '#/components/schemas/'.$schema]],
            ]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function paginatedResponse(string $schema, string $description): array
    {
        return [
            'description' => $description,
            'content' => ['application/json' => ['schema' => [
                'type' => 'object',
                'properties' => [
                    'data' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/'.$schema]],
                    'links' => ['$ref' => '#/components/schemas/PaginationLinks'],
                    'meta' => ['$ref' => '#/components/schemas/PaginationMeta'],
                ],
            ]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function schemas(): array
    {
        return [
            'Error' => ['type' => 'object', 'properties' => ['message' => ['type' => 'string']]],
            'Message' => ['type' => 'object', 'properties' => ['message' => ['type' => 'string']]],
            'ValidationError' => [
                'type' => 'object',
                'properties' => [
                    'message' => ['type' => 'string'],
                    'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]],
                ],
            ],
            'PaginationLinks' => [
                'type' => 'object',
                'properties' => [
                    'first' => ['type' => 'string', 'nullable' => true],
                    'last' => ['type' => 'string', 'nullable' => true],
                    'prev' => ['type' => 'string', 'nullable' => true],
                    'next' => ['type' => 'string', 'nullable' => true],
                ],
            ],
            'PaginationMeta' => [
                'type' => 'object',
                'properties' => [
                    'current_page' => ['type' => 'integer'],
                    'from' => ['type' => 'integer', 'nullable' => true],
                    'last_page' => ['type' => 'integer'],
                    'per_page' => ['type' => 'integer'],
                    'to' => ['type' => 'integer', 'nullable' => true],
                    'total' => ['type' => 'integer'],
                ],
            ],
            'SubmissionStatus' => [
                'type' => 'string',
                'enum' => ['draft', 'submitted', 'verifying_documents', 'needs_revision', 'awaiting_validation', 'issued', 'rejected', 'cancelled', 'archived'],
                'description' => 'Status pada mesin keadaan pengajuan (SRS §3.3).',
            ],
            'TokenRequest' => [
                'type' => 'object',
                'required' => ['email', 'password', 'device_name'],
                'properties' => [
                    'email' => ['type' => 'string', 'format' => 'email'],
                    'password' => ['type' => 'string', 'format' => 'password'],
                    'device_name' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Nama perangkat, untuk mengelola & mencabut token.'],
                ],
            ],
            'TokenResponse' => [
                'type' => 'object',
                'properties' => [
                    'token' => ['type' => 'string', 'description' => 'Token akses pribadi (Bearer).'],
                    'token_type' => ['type' => 'string', 'example' => 'Bearer'],
                    'user' => ['$ref' => '#/components/schemas/User'],
                ],
            ],
            'User' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer'],
                    'name' => ['type' => 'string'],
                    'email' => ['type' => 'string', 'format' => 'email'],
                    'role' => ['type' => 'string', 'example' => 'citizen'],
                    'role_label' => ['type' => 'string'],
                    'account_status' => ['type' => 'string', 'example' => 'active'],
                    'account_status_label' => ['type' => 'string'],
                    'active' => ['type' => 'boolean', 'description' => 'Akun terverifikasi dan boleh mengirim pengajuan.'],
                    'phone' => ['type' => 'string', 'nullable' => true],
                    'nik_masked' => ['type' => 'string', 'nullable' => true, 'description' => 'NIK tersamar, mis. `3175••••••••1234`.'],
                    'linked_resident' => ['type' => 'boolean'],
                    'email_verified' => ['type' => 'boolean'],
                ],
            ],
            'LetterType' => [
                'type' => 'object',
                'properties' => [
                    'code' => ['type' => 'string'],
                    'slug' => ['type' => 'string'],
                    'name' => ['type' => 'string'],
                    'description' => ['type' => 'string'],
                    'legal_basis' => ['type' => 'string', 'nullable' => true],
                    'classification_code' => ['type' => 'string'],
                    'estimated_days' => ['type' => 'integer'],
                    'fee' => ['type' => 'integer', 'description' => 'Biaya dalam rupiah; 0 berarti gratis.'],
                    'fee_label' => ['type' => 'string', 'example' => 'Gratis'],
                    'responsible_unit' => ['type' => 'string', 'nullable' => true],
                    'icon' => ['type' => 'string'],
                    'requirements' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/DocumentRequirement'], 'description' => 'Hanya pada endpoint detail.'],
                    'fields' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/FormField'], 'description' => 'Hanya pada endpoint detail.'],
                ],
            ],
            'DocumentRequirement' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer'],
                    'name' => ['type' => 'string'],
                    'note' => ['type' => 'string', 'nullable' => true],
                    'required' => ['type' => 'boolean'],
                ],
            ],
            'FormField' => [
                'type' => 'object',
                'properties' => [
                    'key' => ['type' => 'string'],
                    'label' => ['type' => 'string'],
                    'type' => ['type' => 'string', 'example' => 'text'],
                    'required' => ['type' => 'boolean'],
                    'options' => ['type' => 'array', 'items' => ['type' => 'string'], 'nullable' => true],
                    'hint' => ['type' => 'string', 'nullable' => true],
                ],
            ],
            'Content' => [
                'type' => 'object',
                'properties' => [
                    'type' => ['type' => 'string', 'example' => 'news'],
                    'slug' => ['type' => 'string'],
                    'title' => ['type' => 'string'],
                    'summary' => ['type' => 'string'],
                    'image' => ['type' => 'string', 'nullable' => true],
                    'category' => ['type' => 'string', 'nullable' => true],
                    'published_at' => ['type' => 'string', 'format' => 'date-time', 'nullable' => true],
                    'published_label' => ['type' => 'string', 'nullable' => true],
                    'body' => ['type' => 'string', 'description' => 'Hanya pada endpoint detail.'],
                    'gallery' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Hanya pada endpoint detail.'],
                    'meta' => ['type' => 'object', 'nullable' => true, 'description' => 'Hanya pada endpoint detail.'],
                ],
            ],
            'Statistic' => [
                'type' => 'object',
                'properties' => [
                    'label' => ['type' => 'string'],
                    'value' => ['type' => 'string'],
                    'unit' => ['type' => 'string', 'nullable' => true],
                    'delta' => ['type' => 'string', 'nullable' => true],
                    'category' => ['type' => 'string'],
                    'source' => ['type' => 'string'],
                    'updated_on' => ['type' => 'string', 'format' => 'date'],
                    'updated_label' => ['type' => 'string'],
                ],
            ],
            'Official' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer'],
                    'name' => ['type' => 'string'],
                    'position' => ['type' => 'string'],
                    'supervisor_id' => ['type' => 'integer', 'nullable' => true],
                    'photo' => ['type' => 'string', 'nullable' => true],
                    'main_duties' => ['type' => 'string', 'nullable' => true],
                    'term' => ['type' => 'string', 'nullable' => true],
                    'office_contact' => ['type' => 'string', 'nullable' => true],
                    'office_email' => ['type' => 'string', 'nullable' => true],
                ],
            ],
            'Village' => [
                'type' => 'object',
                'description' => 'Kunci/nilai profil kampung yang dikelola operator.',
                'properties' => [
                    'identity' => ['type' => 'object', 'additionalProperties' => true],
                    'profile' => ['type' => 'object', 'additionalProperties' => true],
                    'location' => ['type' => 'object', 'additionalProperties' => true],
                ],
            ],
            'Verification' => [
                'type' => 'object',
                'properties' => [
                    'letter_no' => ['type' => 'string'],
                    'type' => ['type' => 'string'],
                    'on_behalf_of' => ['type' => 'string', 'description' => 'Nama pemohon tersamar.'],
                    'issued_date' => ['type' => 'string'],
                    'valid_until' => ['type' => 'string', 'nullable' => true],
                    'signer' => ['type' => 'string'],
                    'valid' => ['type' => 'boolean'],
                    'status' => ['type' => 'string', 'example' => 'Berlaku'],
                    'document_hash' => ['type' => 'string', 'description' => '16 karakter pertama sidik dokumen.'],
                ],
            ],
            'VerificationNotFound' => [
                'type' => 'object',
                'properties' => [
                    'valid' => ['type' => 'boolean', 'example' => false],
                    'message' => ['type' => 'string'],
                ],
            ],
            'SubmissionRequest' => [
                'type' => 'object',
                'required' => ['purpose'],
                'properties' => [
                    'purpose' => ['type' => 'string', 'minLength' => 5, 'maxLength' => 500, 'description' => 'Keperluan surat.'],
                    'form_data' => ['type' => 'object', 'additionalProperties' => true, 'description' => 'Jawaban formulir; kunci sesuai `fields[].key` layanan.'],
                ],
            ],
            'SubmissionCreateRequest' => [
                'allOf' => [
                    ['$ref' => '#/components/schemas/SubmissionRequest'],
                    [
                        'type' => 'object',
                        'required' => ['letter_type'],
                        'properties' => [
                            'letter_type' => [
                                'type' => 'string',
                                'description' => 'Slug jenis surat yang aktif, mis. `surat-keterangan-domisili` (lihat `GET /v1/services`).',
                            ],
                        ],
                    ],
                ],
            ],
            'SubmissionSummary' => [
                'type' => 'object',
                'properties' => [
                    'ticket_no' => ['type' => 'string'],
                    'letter_type' => ['type' => 'object', 'properties' => ['name' => ['type' => 'string'], 'slug' => ['type' => 'string'], 'code' => ['type' => 'string']]],
                    'purpose' => ['type' => 'string'],
                    'status' => ['$ref' => '#/components/schemas/SubmissionStatus'],
                    'status_label' => ['type' => 'string'],
                    'status_description' => ['type' => 'string'],
                    'locked' => ['type' => 'boolean'],
                    'estimated_days' => ['type' => 'integer'],
                    'created_at' => ['type' => 'string', 'format' => 'date-time', 'nullable' => true],
                    'submitted_at' => ['type' => 'string', 'format' => 'date-time', 'nullable' => true],
                    'updated_at' => ['type' => 'string', 'format' => 'date-time', 'nullable' => true],
                ],
            ],
            'SubmissionDetail' => [
                'allOf' => [
                    ['$ref' => '#/components/schemas/SubmissionSummary'],
                    ['type' => 'object', 'properties' => [
                        'operator_note' => ['type' => 'string', 'nullable' => true],
                        'rejection_reason' => ['type' => 'string', 'nullable' => true],
                        'form' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                            'key' => ['type' => 'string'], 'label' => ['type' => 'string'], 'value' => ['type' => 'string', 'nullable' => true],
                        ]]],
                        'missing_requirements' => ['type' => 'array', 'items' => ['type' => 'string']],
                        'ready_to_submit' => ['type' => 'boolean'],
                        'attachments' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Attachment']],
                        'history' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/StatusHistory']],
                        'document' => ['oneOf' => [['$ref' => '#/components/schemas/IssuedDocument'], ['type' => 'null']]],
                    ]],
                ],
            ],
            'Attachment' => [
                'type' => 'object',
                'properties' => [
                    'id' => ['type' => 'integer'],
                    'requirement_id' => ['type' => 'integer', 'nullable' => true],
                    'requirement' => ['type' => 'string', 'nullable' => true],
                    'original_name' => ['type' => 'string'],
                    'mime_type' => ['type' => 'string'],
                    'size' => ['type' => 'integer'],
                    'size_label' => ['type' => 'string'],
                    'is_image' => ['type' => 'boolean'],
                    'status' => ['type' => 'string', 'example' => 'pending'],
                    'status_label' => ['type' => 'string'],
                    'note' => ['type' => 'string', 'nullable' => true],
                    'download_url' => ['type' => 'string', 'format' => 'uri'],
                ],
            ],
            'StatusHistory' => [
                'type' => 'object',
                'properties' => [
                    'status' => ['$ref' => '#/components/schemas/SubmissionStatus'],
                    'status_label' => ['type' => 'string'],
                    'actor' => ['type' => 'string', 'description' => 'Peran yang bertindak, bukan nama petugas.'],
                    'note' => ['type' => 'string', 'nullable' => true],
                    'created_at' => ['type' => 'string', 'format' => 'date-time', 'nullable' => true],
                    'created_label' => ['type' => 'string', 'nullable' => true],
                ],
            ],
            'IssuedDocument' => [
                'type' => 'object',
                'properties' => [
                    'letter_no' => ['type' => 'string'],
                    'classification_code' => ['type' => 'string'],
                    'issued_date' => ['type' => 'string', 'format' => 'date'],
                    'issued_label' => ['type' => 'string'],
                    'valid_until' => ['type' => 'string', 'format' => 'date', 'nullable' => true],
                    'signer' => ['type' => 'string'],
                    'valid' => ['type' => 'boolean'],
                    'verification_url' => ['type' => 'string', 'format' => 'uri'],
                ],
            ],
        ];
    }
}
