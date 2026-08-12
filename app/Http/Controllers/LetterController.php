<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Submission;
use App\Services\AuditLogger;
use App\Services\LetterIssuer;
use App\Services\QrCode;
use Illuminate\Http\RedirectResponse;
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
        private readonly LetterIssuer $issuer,
    ) {}

    /**
     * the applicant's preview of the letter they are asking for (srs f-04.6).
     *
     * this is the same page the signed letter uses, so what a citizen reads here
     * is exactly the document that will be produced — same letterhead, same
     * wording, same data drawn from the register. what it deliberately does not
     * carry is anything that only exists once an official has signed: there is
     * no letter number, no signature block and no verification qr, and the sheet
     * is watermarked. that keeps a printed preview from being mistaken for, or
     * passed off as, an issued letter.
     */
    public function preview(Submission $submission): Response|RedirectResponse
    {
        $this->authorize('view', $submission);

        // once a letter exists it is the only correct answer to "what does my
        // letter say". a preview re-renders from the register as it stands
        // today, so after the office corrects a resident record the two would
        // disagree — and the archived snapshot, not the re-render, is the
        // document that was signed.
        if ($submission->document !== null) {
            return to_route('letter.show', $submission);
        }

        // nothing is going to be signed, so there is nothing to preview. a
        // watermarked draft of a refused request is a document the village
        // never agreed to produce.
        if ($submission->status->isFinal()) {
            $this->toast('Pengajuan ini sudah selesai, jadi tidak ada surat yang bisa dipratinjau.', 'info');

            return to_route('submissions.show', $submission);
        }

        // body_template is what the preview renders, so it must be selected;
        // the resident and family supply the identity the template fills in.
        $submission->load(
            'letterType:id,name,code,signer_position,body_template',
            'resident.family:id,family_card_no',
            'applicant:id,name,nik',
        );

        return Inertia::render('letter/Print', [
            'letter' => [
                'letter_no' => null,
                'type' => $submission->letterType->name,
                'body' => $this->issuer->preview($submission),
                'issued_date' => null,
                'valid_until' => null,
                // the office that will sign, so the applicant knows who decides.
                'signer_name' => null,
                'signer_position' => $submission->letterType->signer_position->label(),
                'hash' => null,
                'valid' => false,
                'verification_url' => null,
                'qr' => null,
            ],
            'draft' => true,
            'ticket_no' => $submission->ticket_no,
            'village' => Setting::get('village_identity'),
        ]);
    }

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
            'draft' => false,
            'ticket_no' => $submission->ticket_no,
            'village' => Setting::get('village_identity'),
        ]);
    }
}
