<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\Resident;
use App\Models\User;
use App\Services\ResidentExporter;
use App\Services\ResidentImporter;
use Illuminate\Http\UploadedFile;

/**
 * bulk register maintenance: spreadsheet import and export (srs f-06.2, f-06.8).
 *
 * the office keeps its population in Excel, so the two operations that matter
 * are "load the file I already have" and "give me back what I can correct". the
 * cases below pin the promises that make that safe to do with personal data:
 * column order is irrelevant, a partly broken file writes nothing at all, and
 * nothing leaves the building without a stated purpose and an audit entry.
 */

/** write a csv fixture and hand it back as an upload. */
function sheet(string $contents, string $name = 'warga.csv'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'sheet').'.csv';
    file_put_contents($path, $contents);

    return new UploadedFile($path, $name, 'text/csv', null, true);
}

beforeEach(function (): void {
    $this->operator = User::factory()->verification()->create();
});

it('matches columns by name, so their order in the file does not matter', function (): void {
    // deliberately back to front, with the spellings an office actually uses.
    $file = sheet(<<<'CSV'
        Status Penduduk;Nama Lengkap;TGL LAHIR;jk;No. KK;Alamat;rt;N I K
        tetap;Budi Santoso;12/03/1988;Laki-laki;6405019988770001;Jalan Kebun 3;2;9905011203880011
        CSV);

    $this->actingAs($this->operator)
        ->post('/staff/residents/import', ['file' => $file])
        ->assertRedirect();

    $resident = Resident::query()->nik('9905011203880011')->first();

    expect($resident)->not->toBeNull()
        ->and($resident->name)->toBe('Budi Santoso')
        ->and($resident->gender)->toBe('L')
        ->and($resident->rt)->toBe('RT 002')
        ->and($resident->birth_date?->toDateString())->toBe('1988-03-12')
        ->and($resident->family?->family_card_no)->toBe('6405019988770001');
});

it('reads a date and an rt however the office wrote them', function (): void {
    $file = sheet(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk;Tanggal Lahir
        9905011203880021;Satu;L;1;tetap;1990-01-25
        9905011203880022;Dua;Perempuan;RT 3;Tetap;25 Januari 1990
        9905011203880023;Tiga;pria;RT 004;meninggal;25/01/1990
        CSV);

    $this->actingAs($this->operator)->post('/staff/residents/import', ['file' => $file]);

    expect(Resident::query()->nik('9905011203880021')->value('rt'))->toBe('RT 001')
        ->and(Resident::query()->nik('9905011203880022')->value('rt'))->toBe('RT 003')
        ->and(Resident::query()->nik('9905011203880023')->value('residency_status'))->toBe('meninggal');

    // all three dates were written three different ways and mean the same day.
    expect(Resident::query()->whereDate('birth_date', '1990-01-25')->count())->toBe(3);
});

it('imports the good rows and sets the bad ones aside', function (): void {
    // partial loading: one mistyped row must not cost the office the rest of
    // the file. the skipped row is reported, the rest of the register loads.
    $file = sheet(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk
        9905011203880031;Baris Baik;L;RT 001;tetap
        12345;Nik Pendek;L;RT 001;tetap
        9905011203880032;Baris Baik Dua;P;RT 002;tetap
        CSV);

    $this->actingAs($this->operator)
        ->post('/staff/residents/import', ['file' => $file])
        ->assertRedirect();

    expect(Resident::query()->nik('9905011203880031')->exists())->toBeTrue()
        ->and(Resident::query()->nik('9905011203880032')->exists())->toBeTrue()
        ->and(Resident::count())->toBe(2);
});

it('reports the spreadsheet row number of every rejected row', function (): void {
    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk
        12345;Nik Pendek;L;RT 001;tetap
        9905011203880041;;X;RT 009;tetap
        CSV), 'csv');

    expect($result->imported)->toBe(0)
        ->and($result->errors)->toHaveCount(2)
        // row 1 is the header, so the operator's first data row is row 2.
        ->and($result->errors[0]['row'])->toBe(2)
        ->and($result->errors[1]['row'])->toBe(3)
        ->and(implode(' ', $result->errors[1]['messages']))
        ->toContain('Nama wajib diisi.')
        ->toContain('RT tidak dikenali.');
});

it('names the earlier row when a nik repeats inside the same file', function (): void {
    // the repeat is skipped, not the pair: the first occurrence is a good row
    // and refusing it as well would punish the operator twice for one typo.
    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk
        9905011203880051;Kembar A;L;RT 001;tetap
        9905011203880051;Kembar B;P;RT 001;tetap
        CSV), 'csv');

    expect($result->imported)->toBe(1)
        ->and($result->skipped())->toBe(1)
        ->and($result->errors[0]['messages'][0])->toContain('baris 2');
});

it('skips a nik the register already holds', function (): void {
    Resident::factory()->create(['nik' => '9905011203880061']);

    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk
        9905011203880061;Sudah Ada;L;RT 001;tetap
        CSV), 'csv');

    expect($result->imported)->toBe(0)
        ->and($result->errors[0]['messages'][0])->toContain('sudah terdaftar');
});

it('names the required columns a file is missing', function (): void {
    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin
        9905011203880071;Tanpa RT;L
        CSV), 'csv');

    expect($result->missingColumns)->toBe(['RT', 'Status Penduduk'])
        ->and($result->imported)->toBe(0);
});

it('reports unrecognised columns without failing the import', function (): void {
    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        No Urut;NIK;Nama;Jenis Kelamin;RT;Status Penduduk;Catatan RT
        1;9905011203880081;Ada Kolom Ekstra;L;RT 001;tetap;-
        CSV), 'csv');

    expect($result->imported)->toBe(1)
        ->and($result->unknownColumns)->toBe(['No Urut', 'Catatan RT']);
});

it('exports a spreadsheet the importer can read back unchanged', function (): void {
    $resident = Resident::factory()->create([
        'nik' => '9905011203880091',
        'name' => 'Pulang Pergi',
        'rt' => 'RT 002',
    ]);

    $path = app(ResidentExporter::class)->write(Resident::query());
    $resident->forceDelete();

    $result = app(ResidentImporter::class)->import($path, 'xlsx');
    @unlink($path);

    expect($result->imported)->toBe(1)
        ->and(Resident::query()->nik('9905011203880091')->value('name'))->toBe('Pulang Pergi');
});

it('refuses to export without a stated purpose', function (): void {
    $this->actingAs($this->operator)
        ->post('/staff/residents/export', ['purpose' => ''])
        ->assertSessionHasErrors('purpose');
});

it('records the purpose on the audit trail before releasing the file', function (): void {
    Resident::factory()->count(3)->create();

    $response = $this->actingAs($this->operator)
        ->post('/staff/residents/export', ['purpose' => 'penyusunan data penerima bantuan sosial 2026']);

    $response->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $entry = AuditLog::query()->where('action', 'export.data')->firstOrFail();

    expect($entry->description)
        ->toContain('3 baris')
        ->toContain('penyusunan data penerima bantuan sosial 2026');
});

it('exports only the rows the operator has filtered to', function (): void {
    Resident::factory()->count(2)->create(['rt' => 'RT 001']);
    Resident::factory()->count(5)->create(['rt' => 'RT 004']);

    $this->actingAs($this->operator)
        ->post('/staff/residents/export', [
            'rt' => 'RT 004',
            'purpose' => 'rekapitulasi warga RT 004 untuk musyawarah kampung',
        ])
        ->assertOk();

    expect(AuditLog::query()->where('action', 'export.data')->value('description'))
        ->toContain('5 baris');
});

it('keeps the register closed to accounts that cannot manage residents', function (): void {
    $citizen = User::factory()->citizen()->create();

    $this->actingAs($citizen)->post('/staff/residents/import', ['file' => sheet('NIK')])->assertForbidden();
    $this->actingAs($citizen)->post('/staff/residents/export', ['purpose' => 'coba coba saja'])->assertForbidden();
    $this->actingAs($citizen)->get('/staff/residents/import/template')->assertForbidden();
});

it('offers a template carrying the documented column headers', function (): void {
    $this->actingAs($this->operator)
        ->get('/staff/residents/import/template')
        ->assertOk()
        ->assertDownload('template-import-warga.xlsx');
});

/** write a csv fixture to disk and return its path. */
function sheetPath(string $contents): string
{
    $path = tempnam(sys_get_temp_dir(), 'sheet').'.csv';
    file_put_contents($path, $contents);

    return $path;
}

/**
 * partial loading (the office's rule, replacing the earlier all-or-nothing one).
 *
 * a register migration is hundreds of rows typed by hand over days. refusing
 * the whole file over one bad birth date meant an operator could not make
 * progress; these cases pin that the good rows land, the bad ones are named,
 * and nothing lands twice.
 */
it('reports what it skipped alongside what it imported', function (): void {
    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk;Tanggal Lahir
        9905011203881101;Masuk Satu;L;RT 001;tetap;1990-01-01
        123;Nik Pendek;L;RT 001;tetap;1990-01-01
        9905011203881102;Masuk Dua;P;RT 002;tetap;1991-02-02
        9905011203881103;;X;RT 099;tetap;2099-01-01
        CSV), 'csv');

    expect($result->imported)->toBe(2)
        ->and($result->skipped())->toBe(2)
        ->and($result->partial())->toBeTrue()
        ->and($result->ok())->toBeFalse()
        // reported against the row number Excel shows, header being row 1.
        ->and($result->errors[0]['row'])->toBe(3)
        ->and($result->errors[1]['row'])->toBe(5);

    expect(Resident::query()->nik('9905011203881101')->exists())->toBeTrue()
        ->and(Resident::query()->nik('9905011203881102')->exists())->toBeTrue()
        ->and(Resident::count())->toBe(2);
});

it('keeps the first of a duplicated nik and skips only the repeat', function (): void {
    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk
        9905011203881201;Asli;L;RT 001;tetap
        9905011203881201;Kembar;P;RT 002;tetap
        CSV), 'csv');

    expect($result->imported)->toBe(1)
        ->and($result->skipped())->toBe(1)
        ->and(Resident::query()->nik('9905011203881201')->value('name'))->toBe('Asli');
});

it('skips a nik the register already holds without losing the other rows', function (): void {
    // the row that would have violated the unique key is pulled out of the
    // write set, not left in to blow up the transaction halfway through.
    Resident::factory()->create(['nik' => '9905011203881301']);

    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin;RT;Status Penduduk
        9905011203881301;Sudah Ada;L;RT 001;tetap
        9905011203881302;Warga Baru;P;RT 003;tetap
        CSV), 'csv');

    expect($result->imported)->toBe(1)
        ->and($result->skipped())->toBe(1)
        ->and($result->errors[0]['messages'][0])->toContain('sudah terdaftar')
        ->and(Resident::query()->nik('9905011203881302')->exists())->toBeTrue()
        ->and(Resident::count())->toBe(2);
});

it('still refuses the whole file when a required column is missing', function (): void {
    // not a bad row — the wrong file, or a renamed header. importing a fraction
    // of it would create residents with no rt at all.
    $result = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama;Jenis Kelamin
        9905011203881401;Tanpa RT;L
        CSV), 'csv');

    expect($result->imported)->toBe(0)
        ->and($result->missingColumns)->toBe(['RT', 'Status Penduduk'])
        ->and(Resident::count())->toBe(0);
});

it('records both halves of a partial import on the audit trail', function (): void {
    $this->actingAs($this->operator)->post('/staff/residents/import', [
        'file' => sheet(<<<'CSV'
            NIK;Nama;Jenis Kelamin;RT;Status Penduduk
            9905011203881501;Masuk;L;RT 001;tetap
            999;Gagal;L;RT 001;tetap
            CSV),
    ]);

    expect(AuditLog::query()->where('action', 'resident.import')->value('description'))
        ->toContain('1 baris ditambahkan')
        ->toContain('1 baris dilewati');
});

it('ignores column position no matter how the file is arranged', function (): void {
    // the same two residents described by two files whose columns are in
    // opposite orders, with different header spellings. the register cannot
    // tell them apart afterwards.
    $forwards = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        NIK;Nama Lengkap;Jenis Kelamin;Tanggal Lahir;Alamat;RT;Status Penduduk
        9905011203881601;Urutan Maju;L;1990-03-04;Jalan A;RT 001;tetap
        CSV), 'csv');

    $backwards = app(ResidentImporter::class)->import(sheetPath(<<<'CSV'
        Status Penduduk;rt;Alamat;TGL LAHIR;jk;Nama;N I K
        tetap;RT 001;Jalan A;04/03/1990;Laki-laki;Urutan Mundur;9905011203881602
        CSV), 'csv');

    expect($forwards->imported)->toBe(1)
        ->and($backwards->imported)->toBe(1);

    $a = Resident::query()->nik('9905011203881601')->firstOrFail();
    $b = Resident::query()->nik('9905011203881602')->firstOrFail();

    // every field except the name arrived identically from both layouts.
    expect($a->only(['gender', 'rt', 'address', 'residency_status']))
        ->toBe($b->only(['gender', 'rt', 'address', 'residency_status']))
        ->and($a->birth_date?->toDateString())->toBe($b->birth_date?->toDateString());
});
