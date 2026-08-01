<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;

/**
 * Authorisation for requests, following the RBAC matrix in SRS §3.1.
 *
 * There is deliberately no `before()` override granting the super administrator
 * everything: they configure the system but must not be able to sign a letter.
 * Separation of duties is the point of the matrix — signing stays with the
 * official holding the office the request was routed to.
 */
final class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        // Citizens see their own history; officers see the work queue.
        return true;
    }

    public function view(User $user, Submission $submission): bool
    {
        return $this->owns($user, $submission) || $user->isStaff();
    }

    /**
     * A citizen files for themselves; an operator may file on behalf of
     * someone who came to the office (SRS BR-12).
     */
    public function create(User $user): bool
    {
        return $user->hasRole(Role::Citizen, Role::Rt) || $user->role->canVerify();
    }

    public function update(User $user, Submission $submission): bool
    {
        return $this->owns($user, $submission) && ! $submission->status->isLocked();
    }

    public function delete(User $user, Submission $submission): bool
    {
        return $this->owns($user, $submission)
            && $submission->status === SubmissionStatus::Draft;
    }

    /**
     * An account still awaiting operator verification may keep drafts but
     * cannot submit them (SRS BR-05).
     */
    public function submit(User $user, Submission $submission): bool
    {
        return $this->owns($user, $submission)
            && $user->isActive()
            && in_array($submission->status, [SubmissionStatus::Draft, SubmissionStatus::NeedsRevision], true);
    }

    public function cancel(User $user, Submission $submission): bool
    {
        return $this->owns($user, $submission)
            && $submission->status->canTransitionTo(SubmissionStatus::Cancelled);
    }

    /**
     * Operators (and validators, who may also verify) work the queue.
     */
    public function verify(User $user, Submission $submission): bool
    {
        return $user->role->canVerify()
            && in_array($submission->status, SubmissionStatus::operatorQueue(), true);
    }

    /**
     * Only the official holding the office a request was routed to signs it,
     * and only while it is waiting for signature (SRS F-08.3).
     */
    public function validate(User $user, Submission $submission): bool
    {
        return $submission->status === SubmissionStatus::AwaitingValidation
            && $user->signsFor($submission->assigned_position ?? $submission->letterType->signer_position);
    }

    public function downloadLetter(User $user, Submission $submission): bool
    {
        return ($this->owns($user, $submission) || $user->isStaff())
            && in_array($submission->status, [SubmissionStatus::Issued, SubmissionStatus::Archived], true);
    }

    public function archive(User $user, Submission $submission): bool
    {
        return $user->role->canVerify()
            && $submission->status === SubmissionStatus::Issued;
    }

    private function owns(User $user, Submission $submission): bool
    {
        return $submission->applicant_id === $user->id;
    }
}
