<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Enums\AttachmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Services\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Operator actions on a request (SRS F-08.2).
 *
 * Every action delegates the state change to {@see SubmissionWorkflow}; this
 * controller only validates the officer's input.
 */
class DocumentVerificationController extends Controller
{
    public function __construct(private readonly SubmissionWorkflow $workflow) {}

    public function start(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('verify', $submission);

        $this->workflow->startVerification($submission, $request->user());
        $this->toast('Pengajuan dibuka untuk diperiksa.');

        return back();
    }

    /**
     * Send it back, naming the files that need replacing (SRS F-05.6, BR-09).
     */
    public function requestRevision(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('verify', $submission);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:'.SubmissionWorkflow::MIN_REASON_LENGTH, 'max:1000'],
            'attachments' => ['array'],
            'attachments.*' => [Rule::exists('attachments', 'id')->where('submission_id', $submission->id)],
        ], [
            'reason.min' => 'Jelaskan minimal '.SubmissionWorkflow::MIN_REASON_LENGTH.' karakter agar warga tahu apa yang harus diperbaiki.',
        ]);

        $this->workflow->requestRevision(
            $submission,
            $request->user(),
            $data['reason'],
            array_values(array_map('intval', $data['attachments'] ?? [])),
        );

        $this->toast('Pengajuan dikembalikan ke warga untuk diperbaiki.', 'info');

        return back();
    }

    public function forward(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('verify', $submission);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->workflow->forwardToValidator($submission, $request->user(), $data['note'] ?? null);
        $this->toast("Pengajuan diteruskan untuk ditandatangani {$submission->letterType->signer_position->label()}.");

        return to_route('staff.queue');
    }

    public function reject(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('verify', $submission);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:'.SubmissionWorkflow::MIN_REASON_LENGTH, 'max:1000'],
        ], [
            'reason.min' => 'Alasan penolakan wajib diisi minimal '.SubmissionWorkflow::MIN_REASON_LENGTH.' karakter.',
        ]);

        $this->workflow->reject($submission, $request->user(), $data['reason']);
        $this->toast('Pengajuan ditolak dan warga diberi tahu alasannya.', 'info');

        return to_route('staff.queue');
    }

    public function archive(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('archive', $submission);

        $this->workflow->archive($submission, $request->user());
        $this->toast('Surat dipindahkan ke arsip.');

        return back();
    }

    /**
     * Mark a single attachment while reviewing it.
     */
    public function markAttachment(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('verify', $submission);

        $data = $request->validate([
            'attachment_id' => ['required', Rule::exists('attachments', 'id')->where('submission_id', $submission->id)],
            'status' => ['required', Rule::enum(AttachmentStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $submission->attachments()->whereKey($data['attachment_id'])->update([
            'verification_status' => $data['status'],
            'note' => $data['note'] ?? null,
        ]);

        return back();
    }
}
