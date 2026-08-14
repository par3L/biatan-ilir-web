<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Enums\AttachmentStatus;
use App\Enums\OfficialPosition;
use App\Http\Controllers\Controller;
use App\Models\Submission;
use App\Services\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * operator actions on a request (srs f-08.2).
 *
 * every action delegates the state change to {@see SubmissionWorkflow}; this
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
     * send it back, naming the files that need replacing (srs f-05.6, br-09).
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

    /**
     * hand a checked request to the office that will sign it.
     *
     * the destination is now the operator's decision rather than a fixed
     * property of the letter type. in practice a kepala kampung is away — at
     * the kecamatan, on leave, out at rt 004 — often enough that a queue which
     * can only ever address one office simply stops. the sekretaris kampung
     * signs in their place, and the letter has to be routed to whoever is
     * actually going to sign it.
     *
     * the letter type's own `signer_position` stays as the default, so the
     * common case is still one click.
     */
    public function forward(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('verify', $submission);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'position' => ['nullable', Rule::enum(OfficialPosition::class)],
        ], [
            'position.Illuminate\Validation\Rules\Enum' => 'Jabatan penanda tangan tidak dikenali.',
        ]);

        $target = isset($data['position'])
            ? OfficialPosition::from($data['position'])
            : $submission->letterType->signer_position;

        $this->workflow->forwardToValidator($submission, $request->user(), $data['note'] ?? null, $target);
        $this->toast("Pengajuan diteruskan untuk ditandatangani {$target->label()}.");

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
     * mark a single attachment while reviewing it.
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
