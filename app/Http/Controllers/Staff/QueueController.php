<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Enums\SubmissionStatus;
use App\Http\Controllers\Concerns\PresentsSubmission;
use App\Http\Controllers\Controller;
use App\Models\LetterType;
use App\Models\Submission;
use App\Services\SubmissionWorkflow;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The operator work queue (SRS F-08.1).
 */
class QueueController extends Controller
{
    use PresentsSubmission;

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $queue = Submission::query()
            ->with('letterType:id,name,estimated_days', 'applicant:id,name', 'resident:id,name')
            ->when(
                $status !== '' && $status !== 'all',
                fn ($query) => $query->where('status', $status),
                fn ($query) => $query->withStatus(SubmissionStatus::operatorQueue()),
            )
            ->when(
                $request->filled('type'),
                fn ($query) => $query->whereHas(
                    'letterType',
                    fn ($q) => $q->where('slug', $request->string('type')->toString()),
                ),
            )
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($q) use ($search): void {
                    $q->where('ticket_no', 'like', "%{$search}%")
                        ->orWhereHas('resident', fn ($r) => $r->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('applicant', fn ($a) => $a->where('name', 'like', "%{$search}%"));
                });
            })
            // Oldest first: the queue is worked in the order people asked.
            ->orderByRaw('submitted_at is null')
            ->orderBy('submitted_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Submission $submission): array => $this->presentRow($submission));

        return Inertia::render('staff/Queue', [
            'queue' => $queue,
            'statuses' => SubmissionStatus::list(),
            'types' => LetterType::query()->active()->orderBy('sort_order')->get(['slug', 'name']),
            'filter' => [
                'status' => $status,
                'type' => $request->string('type')->toString(),
                'search' => $request->string('search')->toString(),
            ],
            'counts' => [
                'queue' => Submission::query()->withStatus(SubmissionStatus::operatorQueue())->count(),
                'validation' => Submission::query()->withStatus(SubmissionStatus::validatorQueue())->count(),
            ],
        ]);
    }

    /**
     * The verification workspace for a single request.
     */
    public function show(Request $request, Submission $submission): Response
    {
        $this->authorize('view', $submission);

        return Inertia::render('staff/SubmissionDetail', [
            'submission' => $this->presentForStaff($submission),
            'canVerify' => $request->user()->can('verify', $submission),
            'minReason' => SubmissionWorkflow::MIN_REASON_LENGTH,
        ]);
    }
}
