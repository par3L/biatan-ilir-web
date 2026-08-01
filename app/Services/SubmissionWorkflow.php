<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttachmentStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\InvalidTransition;
use App\Models\IssuedDocument;
use App\Models\LetterType;
use App\Models\StatusHistory;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The verification and validation workflow (SRS §3.3, M-08).
 *
 * This is the only place a request's status changes. Each move validates the
 * transition against {@see SubmissionStatus::nextTransitions()}, appends a
 * timeline entry and writes an audit record — all in one transaction, so a
 * request can never end up in a state with no trail explaining how it got there
 * (NF-16, NF-18).
 */
final class SubmissionWorkflow
{
    /**
     * A rejection or revision request must explain itself (SRS BR-09).
     */
    public const MIN_REASON_LENGTH = 20;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly LetterIssuer $issuer,
    ) {}

    /**
     * Citizen submits a draft, or resubmits after fixing attachments.
     */
    public function submit(Submission $submission, User $actor): Submission
    {
        if (! $submission->isReadyToSubmit()) {
            throw new InvalidArgumentException(
                'Masih ada berkas persyaratan wajib yang belum diunggah.',
            );
        }

        return $this->transition($submission, SubmissionStatus::Submitted, $actor, note: 'Pengajuan dikirim oleh pemohon.', after: function (Submission $s): void {
            $s->forceFill(['submitted_at' => now(), 'rejection_reason' => null])->save();
        });
    }

    /**
     * Operator opens the request and starts checking the attachments.
     */
    public function startVerification(Submission $submission, User $operator): Submission
    {
        return $this->transition($submission, SubmissionStatus::VerifyingDocuments, $operator, note: 'Berkas mulai diperiksa operator.', after: function (Submission $s) use ($operator): void {
            $s->forceFill(['verifier_id' => $operator->id])->save();
        });
    }

    /**
     * Send the request back for a fix, naming what is wrong (SRS F-05.6).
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
     * Attachments are complete — hand over to the signing office.
     *
     * The request is routed to the office named by its letter type
     * ({@see LetterType::$signer_position}), and that office is
     * snapshotted onto the request so later changes to the letter-type
     * configuration cannot silently re-route work already in the queue
     * (SRS F-08.3).
     */
    public function forwardToValidator(Submission $submission, User $operator, ?string $note = null): Submission
    {
        $target = $submission->letterType->signer_position;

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
     * Validator hands the request back to the operator for rework.
     */
    public function returnToOperator(Submission $submission, User $validator, string $reason): Submission
    {
        $this->ensureReasonLongEnough($reason);

        return $this->transition($submission, SubmissionStatus::VerifyingDocuments, $validator, note: $reason, after: function (Submission $s) use ($reason): void {
            $s->forceFill(['operator_note' => $reason])->save();
        });
    }

    /**
     * Approve, sign and issue. The letter number is drawn here and nowhere
     * else, so rejected requests never consume one (SRS BR-08).
     */
    public function approveAndSign(Submission $submission, User $validator): IssuedDocument
    {
        if (! $validator->role->canValidate()) {
            throw new InvalidArgumentException('Hanya pejabat penanda tangan yang dapat menandatangani surat.');
        }

        // The request may only be signed by an official holding the office it
        // was routed to — a Sekdes cannot sign what is addressed to the Kepdes
        // and vice versa (SRS F-08.3, separation of duties).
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
     * Reject with a reason the citizen can act on (SRS BR-09).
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
     * Citizen withdraws a request that has not been processed yet (F-04.11).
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
     * Move the request, recording the step and the reason for it.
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
        $current = $submission->status;

        if (! $current->canTransitionTo($target)) {
            throw InvalidTransition::from($current, $target);
        }

        return DB::transaction(function () use ($submission, $current, $target, $actor, $note, $after): Submission {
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
