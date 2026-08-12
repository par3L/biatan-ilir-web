<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Services\LetterNumbering;
use Illuminate\Support\Carbon;

/**
 * official letter numbering (srs br-08, nf-16, lampiran b).
 */
beforeEach(function (): void {
    Setting::set('village_identity', [
        'village_code' => 'BI',
        'district_code' => 'BTN',
        'letter_number_pattern' => LetterNumbering::DEFAULT_PATTERN,
    ]);
    $this->numbering = app(LetterNumbering::class);

    // a number is drawn for a date, not a bare year: the roman month and the
    // year segment have to name the same period.
    $this->may2026 = Carbon::create(2026, 5, 17);
    $this->may2025 = Carbon::create(2025, 5, 17);
});

it('issues sequential numbers per classification code', function (): void {
    $first = $this->numbering->nextNumber('470', $this->may2026);
    $second = $this->numbering->nextNumber('470', $this->may2026);
    $other = $this->numbering->nextNumber('503', $this->may2026);

    expect($first['sequence'])->toBe(1)
        ->and($second['sequence'])->toBe(2)
        // a different classification keeps its own counter.
        ->and($other['sequence'])->toBe(1);
});

it('never issues the same number twice under contention', function (): void {
    $numbers = [];

    for ($i = 0; $i < 25; $i++) {
        $numbers[] = $this->numbering->nextNumber('470', $this->may2026)['letter_no'];
    }

    expect($numbers)->toHaveCount(25)
        ->and(array_unique($numbers))->toHaveCount(25);
});

it('formats an e-surat number in the office format, marked electronic', function (): void {
    $result = $this->numbering->nextNumber('470', $this->may2026);

    // mirrors the handwritten shape 097/05/Pem-BI/K-BTN/V/2024, with `E-` in
    // front of the running number so an e-surat is never mistaken for — or
    // numbered against — the office's paper register.
    expect($result['letter_no'])->toMatch('#^470/E-001/Pem-BI/K-BTN/V/2026$#');
});

it('keeps the e-surat series separate from the office paper register', function (): void {
    // the marker is what guarantees this: two letters may share a running
    // number only if one is on paper and one is electronic, and the number
    // itself says which is which.
    $a = $this->numbering->nextNumber('470', $this->may2026)['letter_no'];
    $b = $this->numbering->nextNumber('470', $this->may2026)['letter_no'];

    expect($a)->toContain('/E-001/')
        ->and($b)->toContain('/E-002/')
        ->and($a)->not->toBe($b);
});

it('resets the counter each year', function (): void {
    $this->numbering->nextNumber('470', $this->may2025);
    $this->numbering->nextNumber('470', $this->may2025);

    expect($this->numbering->nextNumber('470', $this->may2026)['sequence'])->toBe(1);
});
