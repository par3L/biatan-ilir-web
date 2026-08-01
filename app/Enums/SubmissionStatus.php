<?php

declare(strict_types=1);

namespace App\Enums;

use App\Services\SubmissionWorkflow;

/**
 * The request state machine (SRS §3.3).
 *
 *   DRAFT ──submit──▶ SUBMITTED ──review──▶ VERIFYING DOCUMENTS
 *                                            ├─ incomplete ─▶ NEEDS REVISION ─┐
 *                                            └─ complete ───▶ AWAITING VALIDATION │
 *   AWAITING VALIDATION ─ approve ─▶ ISSUED ─▶ ARCHIVED                          │
 *                        └─ reject ──▶ REJECTED                 SUBMITTED ◀──────┘
 *
 * Transitions are enforced centrally by {@see SubmissionWorkflow}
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
     * Plain-language explanation of what happens next, shown to the citizen.
     */
    public function description(): string
    {
        return match ($this) {
            self::Draft => 'Belum dikirim. Lengkapi lalu kirim agar diproses.',
            self::Submitted => 'Sudah masuk ke kantor desa dan menunggu diperiksa operator.',
            self::VerifyingDocuments => 'Operator sedang memeriksa kelengkapan berkas Anda.',
            self::NeedsRevision => 'Ada berkas yang perlu Anda unggah ulang. Lihat catatan di bawah.',
            self::AwaitingValidation => 'Berkas lengkap. Menunggu tanda tangan pejabat desa.',
            self::Issued => 'Surat sudah terbit dan dapat Anda unduh.',
            self::Rejected => 'Pengajuan ditolak. Alasannya tertulis di bawah.',
            self::Cancelled => 'Pengajuan dibatalkan.',
            self::Archived => 'Surat sudah diarsipkan oleh kantor desa.',
        };
    }

    /**
     * Status chip tone. Every chip also carries an icon — status is never
     * communicated by colour alone (design system §4, WCAG 1.4.1).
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
     * Lucide icon name paired with the chip.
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
     * States the request may legally move to next.
     *
     * @return list<self>
     */
    public function nextTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted, self::Cancelled],
            self::Submitted => [self::VerifyingDocuments, self::Rejected, self::Cancelled],
            self::VerifyingDocuments => [self::NeedsRevision, self::AwaitingValidation, self::Rejected],
            self::NeedsRevision => [self::Submitted, self::Cancelled],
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
     * Terminal states no longer move on their own.
     */
    public function isFinal(): bool
    {
        return $this->nextTransitions() === [];
    }

    /**
     * While a request is being processed the citizen may no longer edit the
     * form or swap attachments (SRS F-05.4).
     */
    public function isLocked(): bool
    {
        return ! in_array($this, [self::Draft, self::NeedsRevision], true);
    }

    /**
     * Statuses that occupy the operator work queue (SRS F-08.1).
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
     * Every status as a plain array, for building filter dropdowns.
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
