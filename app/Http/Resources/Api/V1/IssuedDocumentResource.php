<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\IssuedDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * the issued-letter record returned to its own applicant. the qr token is never
 * exposed here — it is public-facing and lives only on the printed letter and
 * the verification endpoint (srs f-04.13).
 *
 * @mixin IssuedDocument
 */
class IssuedDocumentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'letter_no' => $this->letter_no,
            'classification_code' => $this->classification_code,
            'issued_date' => $this->issued_date->toDateString(),
            'issued_label' => $this->issued_date->translatedFormat('d F Y'),
            'valid_until' => $this->valid_until?->toDateString(),
            'signer' => $this->signer_position,
            'valid' => $this->isValid(),
            'verification_url' => $this->verificationUrl(),
        ];
    }
}
