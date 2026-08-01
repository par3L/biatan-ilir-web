<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a request reached the office. Offline service stays available (SRS BR-12).
 */
enum SubmissionChannel: string
{
    case Online = 'online';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Daring',
            self::Offline => 'Datang ke kantor',
        };
    }
}
