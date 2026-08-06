<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\IssuedDocument;
use App\Support\PersonalData;
use Inertia\Inertia;
use Inertia\Response;

/**
 * public letter verification (srs f-04.13).
 *
 * scanning the qr on a letter confirms that the letter is genuine and still
 * valid. it deliberately shows no full personal data: the applicant's name is
 * masked, and neither nik nor the letter's contents are exposed. anyone holding
 * the paper can already read those; anyone who merely guessed a token should
 * learn nothing.
 */
class LetterVerificationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('verify/Index');
    }

    public function show(string $token): Response
    {
        $document = IssuedDocument::query()
            ->with('submission.letterType:id,name', 'submission.resident:id,name')
            ->where('qr_token', $token)
            ->first();

        if ($document === null) {
            return Inertia::render('verify/Result', ['result' => null]);
        }

        $submission = $document->submission;

        return Inertia::render('verify/Result', [
            'result' => [
                'letter_no' => $document->letter_no,
                'type' => $submission->letterType->name,
                'on_behalf_of' => PersonalData::maskName(
                    $submission->resident?->name ?? $submission->applicant->name,
                ),
                'issued_date' => $document->issued_date->translatedFormat('d F Y'),
                'valid_until' => $document->valid_until?->translatedFormat('d F Y'),
                'signer' => $document->signer_position,
                'valid' => $document->isValid(),
                'status' => $this->status($document),
                'hash' => mb_substr($document->document_hash, 0, 16),
            ],
        ]);
    }

    private function status(IssuedDocument $document): string
    {
        if ($document->validity_status !== 'valid') {
            return 'Dicabut';
        }

        if ($document->valid_until !== null && $document->valid_until->isPast()) {
            return 'Masa berlaku habis';
        }

        return 'Berlaku';
    }
}
