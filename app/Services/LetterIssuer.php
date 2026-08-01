<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\IssuedDocument;
use App\Models\Setting;
use App\Models\Submission;
use App\Models\User;
use App\Support\PersonalData;
use Illuminate\Support\Carbon;

/**
 * Turns an approved request into an issued letter (SRS F-08.5, BR-08, BR-10).
 *
 * The rendered body is stored as a snapshot: once issued, a letter never
 * changes. A correction is made by revoking it and issuing a new letter that
 * references the old number.
 */
final class LetterIssuer
{
    public function __construct(private readonly LetterNumbering $numbering) {}

    /**
     * Draw a number and write the archival record.
     *
     * Call inside the transaction that also moves the request to Issued, so a
     * failure cannot consume a letter number.
     */
    public function issue(Submission $submission, User $signer): IssuedDocument
    {
        $type = $submission->letterType;
        $number = $this->numbering->nextNumber($type->classification_code);
        $body = $this->render($submission);
        $issuedDate = Carbon::today();

        return IssuedDocument::create([
            'submission_id' => $submission->id,
            'letter_no' => $number['letter_no'],
            'classification_code' => $type->classification_code,
            'year' => $number['year'],
            'sequence' => $number['sequence'],
            'letter_body' => $body,
            'document_hash' => hash('sha256', $number['letter_no'].$body.$issuedDate->toDateString()),
            'qr_token' => PersonalData::qrToken(),
            'signer_id' => $signer->id,
            'signer_name' => $signer->name,
            'signer_position' => $signer->positionLabel(),
            'issued_date' => $issuedDate,
            'valid_until' => $issuedDate->copy()->addMonths(6),
        ]);
    }

    /**
     * Render the letter without issuing it, so a validator can read exactly
     * what they are about to sign (SRS F-08.4).
     */
    public function preview(Submission $submission): string
    {
        return $this->render($submission);
    }

    /**
     * Fill the letter-type template with the applicant's data.
     */
    private function render(Submission $submission): string
    {
        return $this->replacePlaceholders(
            $submission->letterType->body_template,
            $this->placeholderData($submission),
        );
    }

    /**
     * Values available to a `{placeholder}` in a letter template.
     *
     * @return array<string, string>
     */
    private function placeholderData(Submission $submission): array
    {
        $resident = $submission->resident;
        $identity = Setting::get('village_identity');

        $base = [
            'name' => $resident?->name ?? $submission->applicant->name,
            'nik' => $resident?->nik ?? ($submission->applicant->nik ?? '-'),
            'birth_place' => $resident?->birth_place ?? '-',
            'birth_date' => $resident?->birth_date?->translatedFormat('d F Y') ?? '-',
            'birth_place_date' => trim(sprintf(
                '%s, %s',
                $resident?->birth_place ?? '-',
                $resident?->birth_date?->translatedFormat('d F Y') ?? '-',
            )),
            'gender' => match ($resident?->gender) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => '-',
            },
            'religion' => $resident?->religion ?? '-',
            'occupation' => $resident?->occupation ?? '-',
            'marital_status' => $resident?->marital_status ?? '-',
            'nationality' => $resident?->nationality ?? 'WNI',
            'address' => $resident?->address ?? '-',
            'hamlet' => $resident?->hamlet ?? '-',
            'rt' => $resident?->rt ?? '-',
            'family_card_no' => $resident?->family?->family_card_no ?? '-',
            'purpose' => $submission->purpose,
            'village' => is_string($identity['village_name'] ?? null) ? $identity['village_name'] : 'Biatan Ilir',
            'district' => is_string($identity['district'] ?? null) ? $identity['district'] : 'Biatan',
            'regency' => is_string($identity['regency'] ?? null) ? $identity['regency'] : 'Berau',
            'today' => Carbon::today()->translatedFormat('d F Y'),
        ];

        // Answers to the configurable form fields may add to, but never
        // silently override, the identity fields resolved above.
        foreach ($submission->form_data as $key => $value) {
            if (is_scalar($value) && ! array_key_exists($key, $base)) {
                $base[$key] = (string) $value;
            }
        }

        return $base;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function replacePlaceholders(string $template, array $data): string
    {
        $result = preg_replace_callback(
            '/\{([a-z0-9_]+)\}/i',
            fn (array $match): string => $data[mb_strtolower($match[1])] ?? $match[0],
            $template,
        );

        return $result ?? $template;
    }
}
