<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * how a request reached the office. offline service stays available (srs br-12).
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
