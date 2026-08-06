<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Submission;
use App\Services\AuditLogger;
use App\Services\QrCode;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the printable issued letter (srs f-04.9).
 *
 * rendered as a print-optimised a4 page carrying the letterhead, the signature
 * block and the verification qr. the citizen prints it or saves it as pdf from
 * the browser; the archived record of what was issued is the immutable snapshot
 * in `issued_documents`, not this rendering.
 */
class LetterController extends Controller
{
    public function __construct(
        private readonly QrCode $qr,
        private readonly AuditLogger $audit,
    ) {}

    public function show(Submission $submission): Response
    {
        $this->authorize('downloadLetter', $submission);

        $submission->load('document', 'letterType:id,name,code');
        $document = $submission->document;

        abort_if($document === null, 404);

        $this->audit->log(
            action: 'letter.download',
            entity: $document,
            description: "Surat {$document->letter_no} dibuka untuk dicetak.",
        );

        return Inertia::render('letter/Print', [
            'letter' => [
                'letter_no' => $document->letter_no,
                'type' => $submission->letterType->name,
                'body' => $document->letter_body,
                'issued_date' => $document->issued_date->translatedFormat('d F Y'),
                'valid_until' => $document->valid_until?->translatedFormat('d F Y'),
                'signer_name' => $document->signer_name,
                'signer_position' => $document->signer_position,
                'hash' => mb_substr($document->document_hash, 0, 16),
                'valid' => $document->isValid(),
                'verification_url' => $document->verificationUrl(),
                'qr' => $this->qr->svg($document->verificationUrl(), 150),
            ],
            'village' => Setting::get('village_identity'),
        ]);
    }
}
