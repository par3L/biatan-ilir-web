<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Submission;
use App\Models\User;

/**
 * authorisation for uploaded identity documents.
 *
 * attachments are scans of ktp and kk — the most sensitive data in the system.
 * they are stored on a private disk and every read passes through here.
 */
final class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        return $this->owns($user, $attachment->submission) || $user->isStaff();
    }

    public function create(User $user, Submission $submission): bool
    {
        return $this->owns($user, $submission) && ! $submission->status->isLocked();
    }

    /**
     * a citizen may swap a file out only while the request is unlocked
     * (srs f-05.4).
     */
    public function delete(User $user, Attachment $attachment): bool
    {
        return $this->owns($user, $attachment->submission)
            && ! $attachment->submission->status->isLocked();
    }

    /**
     * marking a file as acceptable or not is the operator's job.
     */
    public function verify(User $user, Attachment $attachment): bool
    {
        return $user->role->canVerify();
    }

    private function owns(User $user, Submission $submission): bool
    {
        return $submission->applicant_id === $user->id;
    }
}
