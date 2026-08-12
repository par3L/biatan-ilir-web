<?php

declare(strict_types=1);

namespace App\Support;

/**
 * the spreadsheet column contract for the population register.
 *
 * import, export and the downloadable template all read this one definition, so
 * a file the office exports is a file the office can import back.
 *
 * columns are matched by *name*, never by position. an office spreadsheet is
 * rarely laid out the way a developer imagined it: columns get reordered, an
 * unused one gets deleted, somebody writes "Tgl Lahir" instead of "Tanggal
 * Lahir". each column therefore carries a list of spellings that mean the same
 * thing, and matching runs on a normalised form of the header so case, spacing
 * and punctuation do not matter either.
 */
final class ResidentSheet
{
    /**
     * every column the register exchanges, keyed by the resident attribute.
     *
     * `required` mirrors what the manual "tambah warga" form demands, so a row
     * typed into the form and a row imported from a spreadsheet are held to the
     * same standard — an operator cannot use the import to slip in a record the
     * form would have refused.
     *
     * @var array<string, array{label: string, required: bool, hint: string, aliases: list<string>}>
     */
    private const COLUMNS = [
        'nik' => [
            'label' => 'NIK',
            'required' => true,
            'hint' => '16 angka. Format kolom di Excel harus Teks.',
            'aliases' => ['nik', 'no nik', 'nomor nik', 'nomor induk kependudukan', 'n i k'],
        ],
        'name' => [
            'label' => 'Nama Lengkap',
            'required' => true,
            'hint' => 'Sesuai kartu identitas.',
            'aliases' => ['nama', 'nama lengkap', 'nama warga', 'nama penduduk'],
        ],
        'gender' => [
            'label' => 'Jenis Kelamin',
            'required' => true,
            'hint' => 'L atau P. "Laki-laki" dan "Perempuan" juga diterima.',
            'aliases' => ['jenis kelamin', 'jk', 'l p', 'gender', 'kelamin'],
        ],
        'birth_place' => [
            'label' => 'Tempat Lahir',
            'required' => false,
            'hint' => '',
            'aliases' => ['tempat lahir', 'tmp lahir', 'tempat kelahiran'],
        ],
        'birth_date' => [
            'label' => 'Tanggal Lahir',
            'required' => false,
            'hint' => 'Boleh 1990-01-25, 25/01/1990, atau kolom tanggal Excel.',
            'aliases' => ['tanggal lahir', 'tgl lahir', 'tanggal kelahiran', 'lahir'],
        ],
        'religion' => [
            'label' => 'Agama',
            'required' => false,
            'hint' => '',
            'aliases' => ['agama'],
        ],
        'education' => [
            'label' => 'Pendidikan',
            'required' => false,
            'hint' => '',
            'aliases' => ['pendidikan', 'pendidikan terakhir'],
        ],
        'occupation' => [
            'label' => 'Pekerjaan',
            'required' => false,
            'hint' => '',
            'aliases' => ['pekerjaan', 'mata pencaharian', 'profesi'],
        ],
        'marital_status' => [
            'label' => 'Status Perkawinan',
            'required' => false,
            'hint' => '',
            'aliases' => ['status perkawinan', 'status kawin', 'perkawinan', 'status nikah'],
        ],
        'nationality' => [
            'label' => 'Kewarganegaraan',
            'required' => false,
            'hint' => 'Dikosongkan berarti WNI.',
            'aliases' => ['kewarganegaraan', 'warga negara', 'wn'],
        ],
        'address' => [
            'label' => 'Alamat',
            'required' => false,
            'hint' => '',
            'aliases' => ['alamat', 'alamat tinggal', 'alamat domisili'],
        ],
        'rt' => [
            'label' => 'RT',
            'required' => true,
            'hint' => 'RT 001 sampai RT 005. Angka "1" juga diterima.',
            'aliases' => ['rt', 'rukun tetangga', 'no rt', 'nomor rt'],
        ],
        'residency_status' => [
            'label' => 'Status Penduduk',
            'required' => true,
            'hint' => 'tetap, pindah, atau meninggal.',
            'aliases' => ['status penduduk', 'status', 'status kependudukan', 'keterangan'],
        ],
        'family_card_no' => [
            'label' => 'No. Kartu Keluarga',
            'required' => false,
            'hint' => '16 angka. Format kolom di Excel harus Teks.',
            'aliases' => ['no kk', 'nomor kk', 'kk', 'no kartu keluarga', 'nomor kartu keluarga', 'kartu keluarga'],
        ],
    ];

    /**
     * @return array<string, array{label: string, required: bool, hint: string, aliases: list<string>}>
     */
    public static function columns(): array
    {
        return self::COLUMNS;
    }

    /**
     * header row for the template and the export, in the documented order.
     *
     * @return list<string>
     */
    public static function labels(): array
    {
        return array_values(array_map(
            static fn (array $column): string => $column['label'],
            self::COLUMNS,
        ));
    }

    /**
     * @return list<string>
     */
    public static function attributes(): array
    {
        return array_keys(self::COLUMNS);
    }

    /**
     * @return list<string>
     */
    public static function requiredAttributes(): array
    {
        return array_keys(array_filter(
            self::COLUMNS,
            static fn (array $column): bool => $column['required'],
        ));
    }

    public static function label(string $attribute): string
    {
        return self::COLUMNS[$attribute]['label'] ?? $attribute;
    }

    /**
     * a description of the expected columns for the import screen.
     *
     * @return list<array{label: string, required: bool, hint: string, aliases: string}>
     */
    public static function guide(): array
    {
        return array_values(array_map(
            static fn (array $column): array => [
                'label' => $column['label'],
                'required' => $column['required'],
                'hint' => $column['hint'],
                'aliases' => implode(', ', $column['aliases']),
            ],
            self::COLUMNS,
        ));
    }

    /**
     * match a header row against the contract.
     *
     * returns the attribute → column index map for the columns that were
     * recognised, plus the headers that meant nothing to us. the caller decides
     * what a missing *required* column means; unknown columns are only ever
     * reported, never fatal, because offices keep their own extra columns
     * (nomor urut, keterangan RT, …) and deleting them to satisfy an importer
     * would be a silly thing to demand.
     *
     * @param  list<mixed>  $header
     * @return array{map: array<string, int>, unknown: list<string>}
     */
    public static function resolve(array $header): array
    {
        $lookup = [];

        foreach (self::COLUMNS as $attribute => $column) {
            foreach ([$column['label'], ...$column['aliases']] as $spelling) {
                $lookup[self::normalize($spelling)] = $attribute;
            }
        }

        $map = [];
        $unknown = [];

        foreach ($header as $index => $cell) {
            $raw = is_scalar($cell) ? trim((string) $cell) : '';

            if ($raw === '') {
                continue;
            }

            $attribute = $lookup[self::normalize($raw)] ?? null;

            if ($attribute === null) {
                $unknown[] = $raw;

                continue;
            }

            // first occurrence wins: a duplicated column is a copy-paste
            // accident, and the leftmost one is the one the operator was
            // looking at while typing.
            $map[$attribute] ??= (int) $index;
        }

        return ['map' => $map, 'unknown' => $unknown];
    }

    /**
     * reduce a header cell to the form matching compares.
     *
     * case, accents of punctuation ("No." vs "No"), repeated spaces and a
     * trailing asterisk marking a required column all disappear, so
     * "NO. KARTU KELUARGA *" and "no kartu keluarga" are the same header.
     */
    public static function normalize(string $header): string
    {
        $value = mb_strtolower(trim($header));
        $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
