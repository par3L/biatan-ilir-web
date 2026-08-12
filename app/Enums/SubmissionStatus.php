<?php

declare(strict_types=1);

namespace App\Enums;

use App\Services\SubmissionWorkflow;

/**
 * the request state machine (srs §3.3).
 *
 *   draft ──submit──▶ submitted ──review──▶ verifying documents
 *                                            ├─ incomplete ─▶ needs revision ─┐
 *                                            └─ complete ───▶ awaiting validation │
 *   awaiting validation ─ approve ─▶ issued ─▶ archived                          │
 *                        └─ reject ──▶ rejected                 submitted ◀──────┘
 *
 * transitions are enforced centrally by {@see SubmissionWorkflow}
 * so no controller can move a request into a state the workflow does not allow.
 */
enum SubmissionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case VerifyingDocuments = 'verifying_documents';
    case NeedsRevision = 'needs_revision';
    case AwaitingValidation = 'awaiting_validation';
    case Issued = 'issued';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::VerifyingDocuments => 'Verifikasi berkas',
            self::NeedsRevision => 'Perlu perbaikan',
            self::AwaitingValidation => 'Menunggu validasi',
            self::Issued => 'Terbit',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
            self::Archived => 'Diarsipkan',
        };
    }

    /**
     * plain-language explanation of what happens next, shown to the citizen.
     */
    public function description(): string
    {
        return match ($this) {
            self::Draft => 'Belum dikirim. Lengkapi lalu kirim agar diproses.',
            self::Submitted => 'Sudah masuk ke kantor kampung dan menunggu diperiksa operator.',
            self::VerifyingDocuments => 'Operator sedang memeriksa kelengkapan berkas Anda.',
            self::NeedsRevision => 'Ada berkas yang perlu Anda unggah ulang. Lihat catatan di bawah.',
            self::AwaitingValidation => 'Berkas lengkap. Menunggu tanda tangan pejabat kampung.',
            self::Issued => 'Surat sudah terbit dan dapat Anda unduh.',
            self::Rejected => 'Pengajuan ditolak. Alasannya tertulis di bawah.',
            self::Cancelled => 'Pengajuan dibatalkan.',
            self::Archived => 'Surat sudah diarsipkan oleh kantor kampung.',
        };
    }

    /**
     * status chip tone. every chip also carries an icon — status is never
     * communicated by colour alone (design system §4, wcag 1.4.1).
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'draft',
            self::Submitted => 'sent',
            self::VerifyingDocuments, self::AwaitingValidation => 'sent',
            self::NeedsRevision => 'review',
            self::Issued, self::Archived => 'valid',
            self::Rejected, self::Cancelled => 'reject',
        };
    }

    /**
     * lucide icon name paired with the chip.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Draft => 'pencil',
            self::Submitted => 'send',
            self::VerifyingDocuments, self::AwaitingValidation => 'clock',
            self::NeedsRevision => 'triangle-alert',
            self::Issued => 'circle-check-big',
            self::Archived => 'archive',
            self::Rejected, self::Cancelled => 'circle-x',
        };
    }

    /**
     * states the request may legally move to next.
     *
     * @return list<self>
     */
    public function nextTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted, self::Cancelled],
            self::Submitted => [self::VerifyingDocuments, self::Rejected, self::Cancelled],
            self::VerifyingDocuments => [self::NeedsRevision, self::AwaitingValidation, self::Rejected],
            // a request sent back for a fix is still open, and some are never
            // fixed: the citizen gives up, or the check that prompted the
            // revision turns out to be a reason to refuse. the office has to be
            // able to close those, so rejection is available here for the same
            // reason it is available in the two states either side of it.
            self::NeedsRevision => [self::Submitted, self::Cancelled, self::Rejected],
            self::AwaitingValidation => [self::Issued, self::VerifyingDocuments, self::Rejected],
            self::Issued => [self::Archived],
            self::Rejected, self::Cancelled, self::Archived => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->nextTransitions(), true);
    }

    /**
     * terminal states no longer move on their own.
     */
    public function isFinal(): bool
    {
        return $this->nextTransitions() === [];
    }

    /**
     * while a request is being processed the citizen may no longer edit the
     * form or swap attachments (srs f-05.4).
     */
    public function isLocked(): bool
    {
        return ! in_array($this, [self::Draft, self::NeedsRevision], true);
    }

    /**
     * statuses that occupy the operator work queue (srs f-08.1).
     *
     * @return list<self>
     */
    public static function operatorQueue(): array
    {
        return [self::Submitted, self::VerifyingDocuments, self::NeedsRevision];
    }

    /**
     * @return list<self>
     */
    public static function validatorQueue(): array
    {
        return [self::AwaitingValidation];
    }

    /**
     * every status as a plain array, for building filter dropdowns.
     *
     * @return list<array{value: string, label: string, tone: string, icon: string}>
     */
    public static function list(): array
    {
        return array_map(fn (self $status): array => [
            'value' => $status->value,
            'label' => $status->label(),
            'tone' => $status->tone(),
            'icon' => $status->icon(),
        ], self::cases());
    }
}
