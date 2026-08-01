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
 * The signing officer's desk (SRS F-08.3, F-08.4, F-08.5).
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
        // An official only sees the queue for the office they hold; a Kepala
        // Desa never sees what is addressed to the Sekretaris Desa (SRS F-08.3).
        $position = $request->user()->official_position;

        $queue = Submission::query()
            ->with('letterType:id,name,estimated_days', 'applicant:id,name', 'resident:id,name')
            ->withStatus(SubmissionStatus::validatorQueue())
            ->when(
                $position !== null,
                fn ($query) => $query->forPosition($position),
                // A misconfigured official with no office signs nothing.
                fn ($query) => $query->whereRaw('1 = 0'),
            )
            ->orderBy('submitted_at')
            ->paginate(15)
            ->through(fn (Submission $submission): array => $this->presentRow($submission));

        return Inertia::render('validation/Index', [
            'queue' => $queue,
            'position' => $position?->label(),
        ]);
    }

    /**
     * Preview exactly what will be signed before signing it (SRS F-08.4).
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
     * Approve, sign and issue. The letter number is drawn here (BR-08).
     */
    public function approve(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('validate', $submission);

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
