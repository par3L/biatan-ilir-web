<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\IssuedDocument;
use App\Support\PersonalData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The public result of scanning a letter's QR code (SRS F-04.13).
 *
 * It confirms authenticity and validity while showing no full personal data:
 * the name is masked and neither NIK nor the letter body is exposed. Anyone
 * holding the paper can already read those; a guessed token should learn
 * nothing.
 *
 * @mixin IssuedDocument
 */
class VerificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $submission = $this->submission;

        return [
            'letter_no' => $this->letter_no,
            'type' => $submission->letterType->name,
            'on_behalf_of' => PersonalData::maskName(
                $submission->resident?->name ?? $submission->applicant->name,
            ),
            'issued_date' => $this->issued_date->translatedFormat('d F Y'),
            'valid_until' => $this->valid_until?->translatedFormat('d F Y'),
            'signer' => $this->signer_position,
            'valid' => $this->isValid(),
            'status' => $this->statusLabel(),
            'document_hash' => mb_substr($this->document_hash, 0, 16),
        ];
    }

    /**
     * Human-readable validity, matching the public verification page copy.
     */
    private function statusLabel(): string
    {
        if ($this->validity_status !== 'valid') {
            return 'Dicabut';
        }

        if ($this->valid_until !== null && $this->valid_until->isPast()) {
            return 'Masa berlaku habis';
        }

        return 'Berlaku';
    }
}
