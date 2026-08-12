<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\SubmissionStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use RuntimeException;

/**
 * raised when something tries to move a request into a state the workflow does
 * not allow from where it currently is (srs §3.3).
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

    /**
     * show the officer what happened instead of an error page.
     *
     * reaching here is not a crash, it is a race: two officers working the same
     * request, a tab left open while somebody else moved it on, a resubmitted
     * form after the back button. the state machine already refused the move —
     * all that is left is to say so. the message names both states, so the
     * officer can see the request is no longer where they thought it was and
     * reload.
     */
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            // conflict: the request was well formed, the state was not.
            return response()->json(['message' => $this->getMessage()], 409);
        }

        Inertia::flash('toast', ['type' => 'error', 'message' => $this->getMessage()]);

        return back();
    }
}
