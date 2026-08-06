<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * account lifecycle (srs f-03.3).
 */
enum AccountStatus: string
{
    case PendingVerification = 'pending_verification';
    case Active = 'active';
    case Rejected = 'rejected';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Menunggu verifikasi',
            self::Active => 'Aktif',
            self::Rejected => 'Ditolak',
            self::Inactive => 'Nonaktif',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PendingVerification => 'review',
            self::Active => 'valid',
            self::Rejected, self::Inactive => 'reject',
        };
    }
}
