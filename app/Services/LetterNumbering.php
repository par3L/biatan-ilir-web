<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\NumberSequence;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Draws official letter numbers (SRS F-07.7, BR-08, NF-16).
 *
 * A number is only ever drawn at the moment a letter is issued, so the
 * register never contains gaps for requests that were rejected. The counter row
 * is locked for update while it is incremented, which is what guarantees two
 * concurrent approvals cannot receive the same number.
 */
final class LetterNumbering
{
    /**
     * Default pattern, confirmed against Kabupaten Berau's tata naskah dinas
     * before construction (SRS Lampiran B).
     */
    public const DEFAULT_PATTERN = '{classification_code}/{sequence}/{village_code}/{roman_month}/{year}';

    private const ROMAN = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    /**
     * Reserve the next sequence number for a classification code.
     *
     * Must be called inside a transaction — the caller writes the issued
     * document in the same transaction, so a crash cannot burn a number.
     *
     * @return array{letter_no: string, sequence: int, year: int}
     */
    public function nextNumber(string $classificationCode, ?int $year = null): array
    {
        $year ??= (int) now()->year;

        return DB::transaction(function () use ($classificationCode, $year): array {
            // The counter resets at the start of each year, per classification.
            NumberSequence::firstOrCreate(
                ['year' => $year, 'classification_code' => $classificationCode],
                ['last_sequence' => 0],
            );

            /** @var NumberSequence $counter */
            $counter = NumberSequence::where('year', $year)
                ->where('classification_code', $classificationCode)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence = $counter->last_sequence + 1;
            $counter->update(['last_sequence' => $sequence]);

            return [
                'letter_no' => $this->format($classificationCode, $sequence, $year),
                'sequence' => $sequence,
                'year' => $year,
            ];
        });
    }

    /**
     * Render a number against the configured pattern.
     */
    public function format(string $classificationCode, int $sequence, int $year): string
    {
        $identity = Setting::get('village_identity');
        $pattern = is_string($identity['letter_number_pattern'] ?? null)
            ? $identity['letter_number_pattern']
            : self::DEFAULT_PATTERN;
        $villageCode = is_string($identity['village_code'] ?? null) ? $identity['village_code'] : 'BI';

        return str_replace(
            ['{classification_code}', '{sequence}', '{village_code}', '{roman_month}', '{year}'],
            [
                $classificationCode,
                str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                $villageCode,
                self::ROMAN[(int) now()->month],
                (string) $year,
            ],
            $pattern,
        );
    }
}
