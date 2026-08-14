<?php

declare(strict_types=1);

namespace App\Http\Controllers\Staff;

use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Http\Controllers\Concerns\PresentsSubmission;
use App\Http\Controllers\Controller;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use App\Services\SubmissionWorkflow;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the operator work queue (srs f-08.1).
 */
class QueueController extends Controller
{
    use PresentsSubmission;

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        return Inertia::render('staff/Queue', [
            /*
             * deferred: the queue itself is the one expensive part of this
             * screen — a filtered, searched, joined page of submissions — while
             * the filters and the counters beside it are cheap. sending the
             * shell first lets the operator see and use the filters immediately
             * and gives the list a skeleton in the meantime, instead of a blank
             * screen for the whole round trip. inertia requests this prop on its
             * own straight after the first paint, and does so again on every
             * page change and filter change, so the skeleton is the loading
             * state for all of them.
             */
            'queue' => Inertia::defer(fn () => $this->queuePage($request, $status)),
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
     * one page of the operator queue, presented for the table.
     *
     * split out of {@see index()} so the query only runs when inertia asks for
     * the deferred prop, never during the initial shell render.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function queuePage(Request $request, string $status)
    {
        return Submission::query()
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
            // oldest first: the queue is worked in the order people asked.
            ->orderByRaw('submitted_at is null')
            ->orderBy('submitted_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Submission $submission): array => $this->presentRow($submission));
    }

    /**
     * the verification workspace for a single request.
     */
    public function show(Request $request, Submission $submission): Response
    {
        $this->authorize('view', $submission);

        return Inertia::render('staff/SubmissionDetail', [
            'submission' => $this->presentForStaff($submission),
            'canVerify' => $request->user()->can('verify', $submission),
            'minReason' => SubmissionWorkflow::MIN_REASON_LENGTH,
            /*
             * who the operator may route this to.
             *
             * only offices that actually have somebody in them are offered: a
             * queue item routed to a vacant post would sit unsignable, visible
             * to nobody, until an operator noticed and re-routed it by hand.
             */
            'signerOptions' => collect(OfficialPosition::cases())
                ->filter(fn (OfficialPosition $position): bool => User::query()
                    ->where('role', Role::Official)
                    ->where('official_position', $position)
                    ->exists())
                ->map(fn (OfficialPosition $position): array => [
                    'value' => $position->value,
                    'label' => $position->label(),
                    'holder' => User::query()
                        ->where('role', Role::Official)
                        ->where('official_position', $position)
                        ->value('name'),
                    'default' => $position === $submission->letterType->signer_position,
                ])
                ->values(),
        ]);
    }
}
