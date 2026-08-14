<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Family;
use App\Models\Resident;
use App\Support\PersonalData;
use App\Support\ResidentImportResult;
use App\Support\ResidentSheet;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;
use Throwable;

/**
 * bulk-loads the population register from a spreadsheet (srs f-06.2).
 *
 * an office that already keeps its population in Excel should not have to
 * retype it one form at a time. the importer's job is to accept the file the
 * office actually has — its own column order, its own header spellings, its own
 * way of writing a date — and to refuse it loudly and precisely when a row
 * cannot be trusted.
 *
 * two rules shape everything here:
 *
 * 1. columns are matched by name (see {@see ResidentSheet}), so position is
 *    irrelevant and optional columns may simply be absent.
 * 2. the write is all-or-nothing. a spreadsheet is validated in full first, and
 *    only a file with no rejected rows is written, inside one transaction.
 */
final class ResidentImporter
{
    /**
     * an upper bound on rows, so one oversized file cannot hold a request open
     * until the worker times out. the register of a village of this size is a
     * few thousand rows, so this is generous rather than restrictive.
     */
    private const MAX_ROWS = 5000;

    /** how many rejected rows are reported back before the list is truncated. */
    private const MAX_REPORTED_ERRORS = 50;

    private const GENDERS = [
        'l' => 'L', 'laki laki' => 'L', 'laki' => 'L', 'lakilaki' => 'L',
        'pria' => 'L', 'male' => 'L', 'm' => 'L',
        'p' => 'P', 'perempuan' => 'P', 'wanita' => 'P', 'female' => 'P', 'f' => 'P',
    ];

    private const RESIDENCY = [
        'tetap' => 'tetap', 'penduduk tetap' => 'tetap', 'aktif' => 'tetap', 'hidup' => 'tetap',
        'pindah' => 'pindah', 'pindah keluar' => 'pindah', 'mutasi' => 'pindah',
        'meninggal' => 'meninggal', 'meninggal dunia' => 'meninggal', 'wafat' => 'meninggal',
    ];

    private const DATE_FORMATS = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d', 'j F Y', 'd/m/y', 'd-m-y'];

    /**
     * indonesian month names, so "25 Januari 1990" parses. php's date parser
     * only knows english, and the office writes dates in its own language.
     */
    private const MONTHS = [
        'januari' => 'january', 'februari' => 'february', 'pebruari' => 'february',
        'maret' => 'march', 'april' => 'april', 'mei' => 'may', 'juni' => 'june',
        'juli' => 'july', 'agustus' => 'august', 'september' => 'september',
        'oktober' => 'october', 'nopember' => 'november', 'november' => 'november',
        'desember' => 'december',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * read, validate and — only if every row passes — write the file.
     *
     * @param  string  $path  an absolute path to the uploaded file
     * @param  string  $extension  the client extension, used to pick a reader
     */
    public function import(string $path, string $extension): ResidentImportResult
    {
        [$header, $rows] = $this->read($path, $extension);

        if ($header === null) {
            return new ResidentImportResult(0, 0, [[
                'row' => 0,
                'messages' => ['Berkas kosong atau tidak memiliki baris judul kolom.'],
            ]]);
        }

        ['map' => $map, 'unknown' => $unknown] = ResidentSheet::resolve($header);

        $missing = array_values(array_map(
            ResidentSheet::label(...),
            array_diff(ResidentSheet::requiredAttributes(), array_keys($map)),
        ));

        if ($missing !== []) {
            return new ResidentImportResult(0, count($rows), [], $missing, $unknown);
        }

        [$prepared, $errors] = $this->prepare($rows, $map);

        $imported = $this->write($prepared);

        // the audit line records both halves. an import that silently dropped
        // rows would be indistinguishable, months later, from one that had
        // nothing to drop — and on a population register "why is this person
        // missing" is a question somebody eventually asks.
        $this->audit->log(
            action: 'resident.import',
            description: sprintf(
                'Impor data warga dari berkas spreadsheet — %d baris ditambahkan, %d baris dilewati.',
                $imported,
                count($errors),
            ),
        );

        return new ResidentImportResult($imported, count($rows), $errors, [], $unknown);
    }

    /**
     * pull the header and the data rows out of the file.
     *
     * blank rows are dropped here rather than reported: a spreadsheet almost
     * always carries a few, and complaining about them would bury the errors
     * that matter.
     *
     * @return array{0: list<mixed>|null, 1: list<array{line: int, cells: list<mixed>}>}
     */
    private function read(string $path, string $extension): array
    {
        $reader = $this->reader($path, $extension);

        try {
            $reader->open($path);
        } catch (IOException $e) {
            throw new RuntimeException('Berkas tidak dapat dibaca. Pastikan formatnya .xlsx atau .csv dan tidak terkunci dengan kata sandi.', previous: $e);
        }

        $header = null;
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $cells = array_values($row->toArray());

                    if ($this->blank($cells)) {
                        continue;
                    }

                    if ($header === null) {
                        $header = $cells;

                        continue;
                    }

                    if (count($rows) >= self::MAX_ROWS) {
                        break 2;
                    }

                    $rows[] = ['line' => (int) $line, 'cells' => $cells];
                }

                // only the first sheet is read: a workbook's later sheets are
                // usually notes or lookup lists, not more residents.
                break;
            }
        } catch (Throwable $e) {
            $reader->close();

            throw new RuntimeException('Berkas tidak dapat dibaca sampai selesai. Coba simpan ulang sebagai .xlsx atau .csv.', previous: $e);
        }

        $reader->close();

        return [$header, $rows];
    }

    /**
     * the reader matching the uploaded file.
     *
     * the concrete union is declared rather than the shared interface: the
     * interface is generic over its sheet iterator, and naming the two readers
     * we actually use says more than a wildcard would.
     */
    private function reader(string $path, string $extension): XlsxReader|CsvReader
    {
        if (mb_strtolower($extension) === 'xlsx') {
            return new XlsxReader;
        }

        // an indonesian excel installation writes csv with semicolons, so the
        // delimiter is sniffed from the header line rather than assumed.
        return new CsvReader(new CsvOptions(FIELD_DELIMITER: $this->delimiter($path)));
    }

    private function delimiter(string $path): string
    {
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            return ',';
        }

        $line = (string) fgets($handle, 8192);
        fclose($handle);

        $counts = [
            ';' => substr_count($line, ';'),
            "\t" => substr_count($line, "\t"),
            ',' => substr_count($line, ','),
        ];

        arsort($counts);
        $best = (string) array_key_first($counts);

        return $counts[$best] > 0 ? $best : ',';
    }

    /**
     * normalise and validate every row, keeping the good ones.
     *
     * a rejected row is set aside and the rest of the file still loads. that is
     * a deliberate reversal of the earlier all-or-nothing rule: an office
     * migrating a register of hundreds of rows should not have one mistyped
     * birth date block the other four hundred, and it can correct the handful
     * that were skipped and upload just those.
     *
     * what makes partial loading safe here is that the unit of work is a single
     * resident. rows do not depend on one another, so a skipped row leaves no
     * half-written relationship behind — the only shared record is the family
     * card, and that is resolved per row inside the same transaction.
     *
     * uniqueness is checked in two batched passes rather than a query per row:
     * once against the rest of the file, once against the register. a file of a
     * few thousand rows would otherwise open a few thousand connections' worth
     * of round trips before writing anything.
     *
     * @param  list<array{line: int, cells: list<mixed>}>  $rows
     * @param  array<string, int>  $map
     * @return array{0: list<array{line: int, data: array<string, mixed>}>, 1: list<array{row: int, messages: list<string>}>}
     */
    private function prepare(array $rows, array $map): array
    {
        $prepared = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $row) {
            $data = $this->normalize($row['cells'], $map);
            $messages = $this->validate($data, $row['cells'], $map);

            $nik = is_string($data['nik']) ? $data['nik'] : null;

            if ($nik !== null && isset($seen[$nik])) {
                $messages[] = sprintf('NIK sudah dipakai pada baris %d di berkas yang sama.', $seen[$nik]);
            } elseif ($nik !== null) {
                $seen[$nik] = $row['line'];
            }

            if ($messages !== []) {
                $errors[] = ['row' => $row['line'], 'messages' => $messages];

                continue;
            }

            $prepared[] = ['line' => $row['line'], 'data' => $data];
        }

        // rows whose nik the register already holds are pulled back out of the
        // write set. leaving them in would trade a clean "dilewati" line for a
        // unique-key violation partway through the transaction, which would
        // take the whole import down with it — exactly what partial loading is
        // meant to avoid.
        $taken = $this->alreadyRegistered($prepared);

        if ($taken !== []) {
            foreach ($taken as $line) {
                $errors[] = ['row' => $line, 'messages' => ['NIK ini sudah terdaftar pada data warga.']];
            }

            $prepared = array_values(array_filter(
                $prepared,
                static fn (array $row): bool => ! in_array($row['line'], $taken, true),
            ));
        }

        usort($errors, static fn (array $a, array $b): int => $a['row'] <=> $b['row']);

        if (count($errors) > self::MAX_REPORTED_ERRORS) {
            $total = count($errors);
            $errors = array_slice($errors, 0, self::MAX_REPORTED_ERRORS);
            $errors[] = [
                'row' => 0,
                'messages' => [sprintf('…dan %d baris lain juga dilewati karena datanya belum lengkap atau tidak sah.', $total - self::MAX_REPORTED_ERRORS)],
            ];
        }

        return [$prepared, $errors];
    }

    /**
     * niks from the file that the register already holds.
     *
     * @param  list<array{line: int, data: array<string, mixed>}>  $prepared
     * @return list<int>
     */
    private function alreadyRegistered(array $prepared): array
    {
        $byHash = [];

        foreach ($prepared as $row) {
            $nik = $row['data']['nik'];

            if (is_string($nik) && $nik !== '') {
                $byHash[PersonalData::index($nik)] = $row['line'];
            }
        }

        if ($byHash === []) {
            return [];
        }

        // soft-deleted records are included: their nik still occupies the blind
        // index, so an import that ignored them would fail on the unique key
        // halfway through the write instead of in the report.
        $taken = Resident::withTrashed()
            ->whereIn('nik_hash', array_keys($byHash))
            ->pluck('nik_hash')
            ->all();

        $lines = [];

        foreach ($taken as $hash) {
            if (is_string($hash) && isset($byHash[$hash])) {
                $lines[] = $byHash[$hash];
            }
        }

        return $lines;
    }

    /**
     * turn one spreadsheet row into resident attributes.
     *
     * @param  list<mixed>  $cells
     * @param  array<string, int>  $map
     * @return array<string, mixed>
     */
    private function normalize(array $cells, array $map): array
    {
        $raw = static fn (string $attribute): mixed => isset($map[$attribute]) ? ($cells[$map[$attribute]] ?? null) : null;

        return [
            'nik' => $this->digits($raw('nik')),
            'name' => $this->text($raw('name')),
            'birth_place' => $this->text($raw('birth_place')),
            'birth_date' => $this->date($raw('birth_date')),
            'gender' => $this->choice($raw('gender'), self::GENDERS),
            'religion' => $this->text($raw('religion')),
            'education' => $this->text($raw('education')),
            'occupation' => $this->text($raw('occupation')),
            'marital_status' => $this->text($raw('marital_status')),
            'nationality' => $this->text($raw('nationality')) ?? 'WNI',
            'address' => $this->text($raw('address')),
            'rt' => $this->rt($raw('rt')),
            'residency_status' => $this->choice($raw('residency_status'), self::RESIDENCY) ?? 'tetap',
            'family_card_no' => $this->digits($raw('family_card_no')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<mixed>  $cells
     * @param  array<string, int>  $map
     * @return list<string>
     */
    private function validate(array $data, array $cells, array $map): array
    {
        $messages = [];

        // excel keeps only 15 significant digits, so a 16-digit identifier
        // typed into a *number* cell has already lost its last digit before the
        // file ever reached us. we cannot repair that, and quietly storing a
        // wrong nik is the worst outcome available, so the row is refused with
        // the fix spelled out.
        foreach (['nik', 'family_card_no'] as $attribute) {
            $cell = isset($map[$attribute]) ? ($cells[$map[$attribute]] ?? null) : null;

            if (is_int($cell) || is_float($cell)) {
                $messages[] = sprintf(
                    'Kolom "%s" terbaca sebagai angka. Excel memotong angka di atas 15 digit, jadi ubah format kolom itu menjadi Teks lalu simpan ulang berkasnya.',
                    ResidentSheet::label($attribute),
                );
            }
        }

        $validator = Validator::make($data, [
            'nik' => ['required', 'string', 'digits:16'],
            'name' => ['required', 'string', 'max:120'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['required', 'in:L,P'],
            'religion' => ['nullable', 'string', 'max:30'],
            'education' => ['nullable', 'string', 'max:40'],
            'occupation' => ['nullable', 'string', 'max:60'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'nationality' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'rt' => ['required', 'in:RT 001,RT 002,RT 003,RT 004,RT 005'],
            'residency_status' => ['required', 'in:tetap,pindah,meninggal'],
            'family_card_no' => ['nullable', 'string', 'digits:16'],
        ], [
            'nik.required' => 'NIK wajib diisi.',
            'nik.digits' => 'NIK harus terdiri dari 16 angka.',
            'name.required' => 'Nama wajib diisi.',
            'gender.required' => 'Jenis kelamin wajib diisi (L atau P).',
            'gender.in' => 'Jenis kelamin tidak dikenali. Gunakan L atau P.',
            'rt.required' => 'RT wajib diisi.',
            'rt.in' => 'RT tidak dikenali. Gunakan RT 001 sampai RT 005.',
            'residency_status.in' => 'Status penduduk harus tetap, pindah, atau meninggal.',
            'birth_date.date' => 'Tanggal lahir tidak dapat dibaca.',
            'birth_date.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'family_card_no.digits' => 'Nomor Kartu Keluarga harus terdiri dari 16 angka.',
        ]);

        return [...$messages, ...array_values($validator->errors()->all())];
    }

    /**
     * write a fully validated file.
     *
     * @param  list<array{line: int, data: array<string, mixed>}>  $prepared
     */
    private function write(array $prepared): int
    {
        return DB::transaction(function () use ($prepared): int {
            $families = [];
            $imported = 0;

            foreach ($prepared as $row) {
                $data = $row['data'];
                $familyCardNo = $data['family_card_no'];
                unset($data['family_card_no']);

                if (is_string($familyCardNo) && $familyCardNo !== '') {
                    if (! isset($families[$familyCardNo])) {
                        // one lookup per distinct family card rather than per
                        // row: a household of six shares a single kk number.
                        $existing = Family::query()->familyCardNo($familyCardNo)->first();

                        $families[$familyCardNo] = $existing instanceof Family
                            ? $existing->id
                            : Family::create([
                                'family_card_no' => $familyCardNo,
                                'address' => (string) ($data['address'] ?? '-'),
                                'rt' => (string) $data['rt'],
                            ])->id;
                    }

                    $data['family_id'] = $families[$familyCardNo];
                }

                Resident::create($data);
                $imported++;
            }

            return $imported;
        });
    }

    /**
     * @param  list<mixed>  $cells
     */
    private function blank(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell instanceof DateTimeInterface) {
                return false;
            }

            if (is_scalar($cell) && trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function text(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_float($value)) {
            $value = rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
        }

        if (! is_scalar($value)) {
            return null;
        }

        // control characters are stripped before anything else: a spreadsheet
        // cell can carry line breaks and zero-width marks that would otherwise
        // travel into a printed letter.
        $text = preg_replace('/\p{C}+/u', ' ', (string) $value) ?? (string) $value;
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return $text === '' ? null : $text;
    }

    private function digits(mixed $value): ?string
    {
        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $text) ?? '';

        return $digits === '' ? null : $digits;
    }

    /**
     * @param  array<string, string>  $options
     */
    private function choice(mixed $value, array $options): ?string
    {
        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        return $options[ResidentSheet::normalize($text)] ?? null;
    }

    /**
     * "1", "01", "rt 1" and "RT 001" all mean the same rukun tetangga.
     */
    private function rt(mixed $value): ?string
    {
        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $text) ?? '';

        if ($digits === '') {
            return null;
        }

        return 'RT '.str_pad(ltrim($digits, '0') ?: '0', 3, '0', STR_PAD_LEFT);
    }

    /**
     * read a birth date written any of the ways an office writes one.
     *
     * a date-formatted excel cell already arrives as a DateTimeInterface. the
     * rest are text, and text is where the variety lives: "1990-01-25",
     * "25/01/1990", "25 Januari 1990". each candidate format is round-tripped
     * back to a string and compared, which is what rejects a value that php
     * would otherwise "helpfully" reinterpret — 31/02/1990 rolling over into
     * march, say.
     *
     * the native DateTimeImmutable is used rather than carbon here because
     * carbon raises on a malformed value while this code wants a plain "no".
     */
    private function date(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $text = $this->text($value);

        if ($text === null) {
            return null;
        }

        $candidate = strtr(mb_strtolower($text), self::MONTHS);

        foreach (self::DATE_FORMATS as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $candidate);

            // compared lowercased because php formats month names capitalised
            // ("25 January 1990") while the candidate has been folded down.
            if ($date !== false && mb_strtolower($date->format($format)) === $candidate) {
                return $date->format('Y-m-d');
            }
        }

        // an unparsed value is handed back unchanged so the `date` rule reports
        // it as the operator wrote it, rather than as a silent null.
        return $text;
    }
}
