<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttachmentStatus;
use App\Enums\OfficialPosition;
use App\Enums\SubmissionStatus;
use App\Exceptions\InvalidTransition;
use App\Models\IssuedDocument;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\StatusHistory;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * the verification and validation workflow (srs §3.3, m-08).
 *
 * this is the only place a request's status changes. each move validates the
 * transition against {@see SubmissionStatus::nextTransitions()}, appends a
 * timeline entry and writes an audit record — all in one transaction, so a
 * request can never end up in a state with no trail explaining how it got there
 * (nf-16, nf-18).
 */
final class SubmissionWorkflow
{
    /**
     * a rejection or revision request must explain itself (srs br-09).
     */
    public const MIN_REASON_LENGTH = 20;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly LetterIssuer $issuer,
    ) {}

    /**
     * citizen submits a draft, or resubmits after fixing attachments.
     */
    public function submit(Submission $submission, User $actor): Submission
    {
        if (! $submission->isReadyToSubmit()) {
            throw new InvalidArgumentException(
                'Masih ada berkas persyaratan wajib yang belum diunggah.',
            );
        }

        $this->linkResident($submission, $actor);

        return $this->transition($submission, SubmissionStatus::Submitted, $actor, note: 'Pengajuan dikirim oleh pemohon.', after: function (Submission $s): void {
            $s->forceFill(['submitted_at' => now(), 'rejection_reason' => null])->save();
        });
    }

    /**
     * bind the request to the applicant's register entry, at send time.
     *
     * `resident_id` is copied onto the request when the draft is created, and a
     * draft may legitimately be written before the account has been verified —
     * br-05 allows exactly that. the account is linked to its register entry
     * later, by an operator, and nothing used to go back and repair the drafts
     * written in between.
     *
     * the consequence was not cosmetic. the staff queue showed the applicant's
     * nik as "—", and the letter is rendered from the register entry, so a
     * signed and numbered surat keterangan domisili went out stating that the
     * holder resided at "-", with birth date, religion, occupation and address
     * all blank. re-reading the link here — at the one moment the rules
     * guarantee the account is active, and therefore linked — closes that.
     */
    private function linkResident(Submission $submission, User $actor): void
    {
        if ($submission->resident_id !== null) {
            return;
        }

        $residentId = $actor->resident_id
            ?? ($actor->nik === null ? null : Resident::query()->nik($actor->nik)->value('id'));

        if ($residentId === null) {
            throw new InvalidArgumentException(
                'Akun Anda belum dicocokkan dengan data kependudukan kampung, sehingga surat tidak dapat diterbitkan atas nama Anda. Hubungi kantor kampung untuk verifikasi akun.',
            );
        }

        $submission->forceFill(['resident_id' => $residentId])->save();
        $submission->setRelation('resident', Resident::find($residentId));
    }

    /**
     * operator opens the request and starts checking the attachments.
     */
    public function startVerification(Submission $submission, User $operator): Submission
    {
        return $this->transition($submission, SubmissionStatus::VerifyingDocuments, $operator, note: 'Berkas mulai diperiksa operator.', after: function (Submission $s) use ($operator): void {
            $s->forceFill(['verifier_id' => $operator->id])->save();
        });
    }

    /**
     * send the request back for a fix, naming what is wrong (srs f-05.6).
     *
     * @param  list<int>  $flaggedAttachments  attachment ids to flag
     */
    public function requestRevision(
        Submission $submission,
        User $operator,
        string $reason,
        array $flaggedAttachments = [],
    ): Submission {
        $this->ensureReasonLongEnough($reason);

        return $this->transition($submission, SubmissionStatus::NeedsRevision, $operator, note: $reason, after: function (Submission $s) use ($reason, $flaggedAttachments, $operator): void {
            $s->forceFill([
                'operator_note' => $reason,
                'verifier_id' => $operator->id,
            ])->save();

            if ($flaggedAttachments !== []) {
                $s->attachments()
                    ->whereIn('id', $flaggedAttachments)
                    ->update(['verification_status' => AttachmentStatus::NeedsRevision->value]);
            }
        });
    }

    /**
     * attachments are complete — hand over to the signing office.
     *
     * the request is routed to the office named by its letter type
     * ({@see LetterType::$signer_position}), and that office is
     * snapshotted onto the request so later changes to the letter-type
     * configuration cannot silently re-route work already in the queue
     * (srs f-08.3).
     */
    /**
     * @param  OfficialPosition|null  $target  the office that will sign; the
     *                                         letter type's own signer when not
     *                                         given, which keeps the common case
     *                                         a single click for the operator.
     */
    public function forwardToValidator(Submission $submission, User $operator, ?string $note = null, ?OfficialPosition $target = null): Submission
    {
        $target ??= $submission->letterType->signer_position;

        return $this->transition($submission, SubmissionStatus::AwaitingValidation, $operator, note: $note ?? "Berkas lengkap dan diteruskan untuk ditandatangani {$target->label()}.", after: function (Submission $s) use ($operator, $target): void {
            $s->forceFill([
                'verifier_id' => $operator->id,
                'assigned_position' => $target,
            ])->save();
            $s->attachments()
                ->where('verification_status', AttachmentStatus::Pending->value)
                ->update(['verification_status' => AttachmentStatus::Approved->value]);
        });
    }

    /**
     * validator hands the request back to the operator for rework.
     */
    public function returnToOperator(Submission $submission, User $validator, string $reason): Submission
    {
        $this->ensureReasonLongEnough($reason);

        return $this->transition($submission, SubmissionStatus::VerifyingDocuments, $validator, note: $reason, after: function (Submission $s) use ($reason): void {
            $s->forceFill(['operator_note' => $reason])->save();
        });
    }

    /**
     * approve, sign and issue. the letter number is drawn here and nowhere
     * else, so rejected requests never consume one (srs br-08).
     */
    public function approveAndSign(Submission $submission, User $validator): IssuedDocument
    {
        if (! $validator->role->canValidate()) {
            throw new InvalidArgumentException('Hanya pejabat penanda tangan yang dapat menandatangani surat.');
        }

        // the request may only be signed by an official holding the office it
        // was routed to — a sekdes cannot sign what is addressed to the kepdes
        // and vice versa (srs f-08.3, separation of duties).
        $target = $submission->assigned_position ?? $submission->letterType->signer_position;

        if (! $validator->signsFor($target)) {
            throw new InvalidArgumentException(sprintf(
                'Surat ini ditujukan kepada %s, sehingga tidak dapat Anda tandatangani.',
                $target->label(),
            ));
        }

        $document = null;

        $this->transition($submission, SubmissionStatus::Issued, $validator, note: 'Surat disetujui dan ditandatangani.', after: function (Submission $s) use ($validator, &$document): void {
            $document = $this->issuer->issue($s, $validator);

            $s->forceFill([
                'validator_id' => $validator->id,
                'completed_at' => now(),
            ])->save();
        });

        /** @var IssuedDocument $document */
        return $document;
    }

    /**
     * reject with a reason the citizen can act on (srs br-09).
     */
    public function reject(Submission $submission, User $actor, string $reason): Submission
    {
        $this->ensureReasonLongEnough($reason);

        return $this->transition($submission, SubmissionStatus::Rejected, $actor, note: $reason, after: function (Submission $s) use ($reason): void {
            $s->forceFill([
                'rejection_reason' => $reason,
                'completed_at' => now(),
            ])->save();
        });
    }

    /**
     * citizen withdraws a request that has not been processed yet (f-04.11).
     */
    public function cancel(Submission $submission, User $actor): Submission
    {
        return $this->transition($submission, SubmissionStatus::Cancelled, $actor, note: 'Pengajuan dibatalkan oleh pemohon.', after: function (Submission $s): void {
            $s->forceFill(['completed_at' => now()])->save();
        });
    }

    public function archive(Submission $submission, User $actor): Submission
    {
        return $this->transition($submission, SubmissionStatus::Archived, $actor, note: 'Surat diarsipkan.');
    }

    /**
     * move the request, recording the step and the reason for it.
     *
     * @param  (callable(Submission): void)|null  $after
     */
    private function transition(
        Submission $submission,
        SubmissionStatus $target,
        ?User $actor,
        ?string $note = null,
        ?callable $after = null,
    ): Submission {
        // cheap rejection of an obviously illegal move, before opening a
        // transaction. the check that actually decides is the locked one below.
        if (! $submission->status->canTransitionTo($target)) {
            throw InvalidTransition::from($submission->status, $target);
        }

        return DB::transaction(function () use ($submission, $target, $actor, $note, $after): Submission {
            /*
             * re-read the row under a lock and check again.
             *
             * the status read above came from a model loaded before the request
             * began. two officials pressing approve at the same moment — or one
             * of them double-clicking — would both see `awaiting validation`
             * and both go on to draw a letter number. what stopped a second
             * letter being written was the unique key on
             * `issued_documents.submission_id`: correct, but it surfaces as a
             * raw duplicate-key error, so the caller sees a 500 rather than the
             * refusal the state machine is supposed to give. holding the row
             * until this transaction commits makes the second attempt read the
             * first one's result and fail the transition cleanly, which is
             * where that decision belongs (br-08).
             */
            $current = Submission::query()
                ->whereKey($submission->getKey())
                ->lockForUpdate()
                ->firstOrFail()
                ->status;

            if (! $current->canTransitionTo($target)) {
                throw InvalidTransition::from($current, $target);
            }

            $submission->forceFill(['status' => $target])->save();

            if ($after !== null) {
                $after($submission);
            }

            StatusHistory::create([
                'submission_id' => $submission->id,
                'from_status' => $current,
                'to_status' => $target,
                'actor_id' => $actor?->id,
                'actor_role' => $actor?->role->value,
                'actor_position' => $actor?->position,
                'note' => $note,
            ]);

            $this->audit->log(
                action: 'submission.status',
                entity: $submission,
                description: sprintf('%s → %s', $current->label(), $target->label()),
                oldValues: ['status' => $current->value],
                newValues: ['status' => $target->value],
            );

            return $submission->refresh();
        });
    }

    private function ensureReasonLongEnough(string $reason): void
    {
        if (mb_strlen(trim($reason)) < self::MIN_REASON_LENGTH) {
            throw new InvalidArgumentException(sprintf(
                'Alasan wajib diisi minimal %d karakter agar warga tahu apa yang harus diperbaiki.',
                self::MIN_REASON_LENGTH,
            ));
        }
    }
}
