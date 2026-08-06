<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * per-attachment verification outcome (srs f-05.6).
 */
enum AttachmentStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case NeedsRevision = 'needs_revision';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum diperiksa',
            self::Approved => 'Sesuai',
            self::NeedsRevision => 'Perlu perbaikan',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'draft',
            self::Approved => 'valid',
            self::NeedsRevision => 'review',
        };
    }
}
