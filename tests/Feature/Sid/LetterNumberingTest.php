<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Services\LetterNumbering;

/**
 * official letter numbering (srs br-08, nf-16, lampiran b).
 */
beforeEach(function (): void {
    Setting::set('village_identity', [
        'village_code' => 'BI',
        'letter_number_pattern' => LetterNumbering::DEFAULT_PATTERN,
    ]);
    $this->numbering = app(LetterNumbering::class);
});

it('issues sequential numbers per classification code', function (): void {
    $first = $this->numbering->nextNumber('470', 2026);
    $second = $this->numbering->nextNumber('470', 2026);
    $other = $this->numbering->nextNumber('503', 2026);

    expect($first['sequence'])->toBe(1)
        ->and($second['sequence'])->toBe(2)
        // a different classification keeps its own counter.
        ->and($other['sequence'])->toBe(1);
});

it('never issues the same number twice under contention', function (): void {
    $numbers = [];

    for ($i = 0; $i < 25; $i++) {
        $numbers[] = $this->numbering->nextNumber('470', 2026)['letter_no'];
    }

    expect($numbers)->toHaveCount(25)
        ->and(array_unique($numbers))->toHaveCount(25);
});

it('formats the number against the configured pattern', function (): void {
    $result = $this->numbering->nextNumber('470', 2026);

    // {classification_code}/{sequence}/{village_code}/{roman_month}/{year}
    expect($result['letter_no'])->toMatch('#^470/001/BI/[IVX]+/2026$#');
});

it('resets the counter each year', function (): void {
    $this->numbering->nextNumber('470', 2025);
    $this->numbering->nextNumber('470', 2025);

    expect($this->numbering->nextNumber('470', 2026)['sequence'])->toBe(1);
});
