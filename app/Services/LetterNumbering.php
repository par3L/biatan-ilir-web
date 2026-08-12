<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\NumberSequence;
use App\Models\Setting;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * draws official letter numbers (srs f-07.7, br-08, nf-16).
 *
 * a number is only ever drawn at the moment a letter is issued, so the
 * register never contains gaps for requests that were rejected. the counter row
 * is locked for update while it is incremented, which is what guarantees two
 * concurrent approvals cannot receive the same number.
 */
final class LetterNumbering
{
    /**
     * the e-surat number pattern.
     *
     * it deliberately mirrors the shape of the office's handwritten number —
     * `097/05/Pem-BI/K-BTN/V/2024` — so a recipient, an operator or an archivist
     * reads it the same way: classification / running number / issuing unit /
     * district / roman month / year.
     *
     * the one addition is the `E-` in front of the running number. that matters
     * for a practical reason, not decoration: the office keeps its own paper
     * register and writes numbers in it by hand. if this system drew from the
     * same series, the clerk writing "06" in the book and the system issuing
     * "06" would produce two different letters with one number. the marker gives
     * e-surat its own visibly separate series, so the two can never collide and
     * anyone can tell at a glance which letters came from the portal.
     */
    public const DEFAULT_PATTERN = '{classification_code}/E-{sequence}/Pem-{village_code}/K-{district_code}/{roman_month}/{year}';

    private const ROMAN = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
        7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    /**
     * reserve the next sequence number for a classification code.
     *
     * must be called inside a transaction — the caller writes the issued
     * document in the same transaction, so a crash cannot burn a number.
     *
     * `$issuedAt` is the date the number belongs to, and the roman month, the
     * year segment and the counter the sequence is drawn from all come from
     * that one date. it is a single date rather than a bare year because the
     * two must agree: taking the year from an argument and the month from the
     * wall clock produced numbers like `470/E-001/.../VIII/2024` — august of a
     * year that ended long before this august.
     *
     * @return array{letter_no: string, sequence: int, year: int}
     */
    public function nextNumber(string $classificationCode, ?DateTimeInterface $issuedAt = null): array
    {
        $date = $issuedAt === null ? Carbon::now() : Carbon::instance($issuedAt);
        $year = (int) $date->year;

        return DB::transaction(function () use ($classificationCode, $date, $year): array {
            // the counter resets at the start of each year, per classification.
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
                'letter_no' => $this->format($classificationCode, $sequence, $date),
                'sequence' => $sequence,
                'year' => $year,
            ];
        });
    }

    /**
     * render a number against the configured pattern.
     *
     * the month and year segments are both read off `$issuedAt`, so a rendered
     * number always names one coherent period.
     */
    public function format(string $classificationCode, int $sequence, ?DateTimeInterface $issuedAt = null): string
    {
        $date = $issuedAt === null ? Carbon::now() : Carbon::instance($issuedAt);

        $identity = Setting::get('village_identity');
        $pattern = is_string($identity['letter_number_pattern'] ?? null)
            ? $identity['letter_number_pattern']
            : self::DEFAULT_PATTERN;
        $villageCode = is_string($identity['village_code'] ?? null) ? $identity['village_code'] : 'BI';
        $districtCode = is_string($identity['district_code'] ?? null) ? $identity['district_code'] : 'BTN';

        return str_replace(
            ['{classification_code}', '{sequence}', '{village_code}', '{district_code}', '{roman_month}', '{year}'],
            [
                $classificationCode,
                str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                $villageCode,
                $districtCode,
                self::ROMAN[(int) $date->month],
                (string) $date->year,
            ],
            $pattern,
        );
    }
}
