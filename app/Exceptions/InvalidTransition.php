<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\SubmissionStatus;
use RuntimeException;

/**
 * Raised when something tries to move a request into a state the workflow does
 * not allow from where it currently is (SRS §3.3).
 */
final class InvalidTransition extends RuntimeException
{
    public static function from(SubmissionStatus $current, SubmissionStatus $target): self
    {
        return new self(sprintf(
            'Pengajuan berstatus "%s" tidak dapat dipindahkan ke "%s".',
            $current->label(),
            $target->label(),
        ));
    }
}
