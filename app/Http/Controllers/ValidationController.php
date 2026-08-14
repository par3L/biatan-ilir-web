<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Concerns\PresentsSubmission;
use App\Models\Setting;
use App\Models\Submission;
use App\Services\LetterIssuer;
use App\Services\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the signing officer's desk (srs f-08.3, f-08.4, f-08.5).
 */
class ValidationController extends Controller
{
    use PresentsSubmission;

    public function __construct(
        private readonly SubmissionWorkflow $workflow,
        private readonly LetterIssuer $issuer,
    ) {}

    public function index(Request $request): Response
    {
        // an official only sees the queue for the office they hold; a kepala
        // kampung never sees what is addressed to the sekretaris kampung (srs f-08.3).
        $position = $request->user()->official_position;

        $queue = fn () => Submission::query()
            ->with('letterType:id,name,estimated_days', 'applicant:id,name', 'resident:id,name')
            ->withStatus(SubmissionStatus::validatorQueue())
            ->when(
                $position !== null,
                fn ($query) => $query->forPosition($position),
                // a misconfigured official with no office signs nothing.
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->orderBy('submitted_at')
            ->paginate(15)
            ->through(fn (Submission $submission): array => $this->presentRow($submission));

        return Inertia::render('validation/Index', [
            /*
         * deferred: this list is the expensive part of the screen, while the
         * filters and counters around it are cheap. inertia renders the shell
         * first and fetches this on its own straight after, which is what gives
         * the list its skeleton — on first load and on every page or filter
         * change alike. the query lives in a closure so it only runs for that
         * follow-up request.
         */
            'queue' => Inertia::defer($queue),
            'position' => $position?->label(),
        ]);
    }

    /**
     * preview exactly what will be signed before signing it (srs f-08.4).
     */
    public function show(Submission $submission): Response
    {
        $this->authorize('validate', $submission);

        return Inertia::render('validation/Detail', [
            'submission' => $this->presentForStaff($submission),
            'preview' => $this->issuer->preview($submission),
            'village' => Setting::get('village_identity'),
            'minReason' => SubmissionWorkflow::MIN_REASON_LENGTH,
        ]);
    }

    /**
     * approve, sign and issue. the letter number is drawn here (br-08).
     */
    /**
     * sign and issue the letter.
     *
     * the official re-enters their password here, and that is the signature.
     * indonesian practice for an electronic letter (TTE) binds the document to
     * a credential held by the named signer rather than to a drawn mark, so the
     * meaningful question at this step is "is this really the kepala kampung at
     * the keyboard", not "did somebody press a button". a shared or unlocked
     * office computer makes that a real question: without it, anyone who walks
     * past an open session can issue a numbered letter over the head of the
     * village.
     *
     * a wrong password fails validation, so the request stays where it was and
     * the officer is told why — which is also the difference between this and
     * the old confirm dialog, where a mis-click silently did nothing.
     */
    public function approve(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('validate', $submission);

        $request->validate([
            'password' => ['required', 'string', 'current_password'],
        ], [
            'password.required' => 'Masukkan kata sandi Anda untuk menandatangani surat.',
            'password.current_password' => 'Kata sandi tidak cocok. Surat tidak ditandatangani.',
        ]);

        $document = $this->workflow->approveAndSign($submission, $request->user());

        $this->toast("Surat terbit dengan nomor {$document->letter_no}.");

        return to_route('validation.index');
    }

    public function sendBack(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('validate', $submission);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:'.SubmissionWorkflow::MIN_REASON_LENGTH, 'max:1000'],
        ], [
            'reason.min' => 'Jelaskan minimal '.SubmissionWorkflow::MIN_REASON_LENGTH.' karakter apa yang perlu diperbaiki operator.',
        ]);

        $this->workflow->returnToOperator($submission, $request->user(), $data['reason']);
        $this->toast('Pengajuan dikembalikan kepada operator.', 'info');

        return to_route('validation.index');
    }

    public function reject(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('validate', $submission);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:'.SubmissionWorkflow::MIN_REASON_LENGTH, 'max:1000'],
        ], [
            'reason.min' => 'Alasan penolakan wajib diisi minimal '.SubmissionWorkflow::MIN_REASON_LENGTH.' karakter.',
        ]);

        $this->workflow->reject($submission, $request->user(), $data['reason']);
        $this->toast('Pengajuan ditolak.', 'info');

        return to_route('validation.index');
    }
}
