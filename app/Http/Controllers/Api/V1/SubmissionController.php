<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\SubmissionChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubmissionRequest;
use App\Http\Resources\Api\V1\SubmissionResource;
use App\Models\Submission;
use App\Services\AuditLogger;
use App\Services\SubmissionWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * the citizen request flow over json (srs m-04).
 *
 * this is a thin transport over the same domain the web dashboard uses: the
 * policy checks, the {@see SubmissionWorkflow} state machine and the audit trail
 * are shared, so the api can never move a request into a state the web app
 * could not.
 */
class SubmissionController extends Controller
{
    public function __construct(
        private readonly SubmissionWorkflow $workflow,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * the authenticated citizen's own request history, with status and period
     * filters (srs f-04.10).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Submission::class);

        $submissions = Submission::query()
            ->with('letterType:id,name,slug,code,estimated_days')
            ->where('applicant_id', $request->user()->id)
            ->when(
                $request->filled('status'),
                fn ($query) => $query->where('status', $request->string('status')->toString()),
            )
            ->when(
                $request->filled('from'),
                fn ($query) => $query->whereDate('created_at', '>=', $request->date('from')),
            )
            ->when(
                $request->filled('to'),
                fn ($query) => $query->whereDate('created_at', '<=', $request->date('to')),
            )
            ->latest('updated_at')
            ->paginate(min($request->integer('per_page', 15), 50))
            ->withQueryString();

        return SubmissionResource::collection($submissions);
    }

    public function show(Submission $submission): SubmissionResource
    {
        $this->authorize('view', $submission);

        $submission->load([
            'letterType.fields', 'letterType.requirements',
            'attachments.requirement', 'history', 'document',
        ]);

        return new SubmissionResource($submission);
    }

    /**
     * create a draft for a chosen service (srs f-04.4). the service is named by
     * its slug in the `letter_type` field; attachments are added separately,
     * then the draft is submitted.
     */
    public function store(StoreSubmissionRequest $request): JsonResponse
    {
        $this->authorize('create', Submission::class);

        // validation has already confirmed the slug matches an active service.
        $letterType = $request->letterType();

        $user = $request->user();

        $submission = DB::transaction(function () use ($request, $letterType, $user): Submission {
            $submission = Submission::create([
                'applicant_id' => $user->id,
                'resident_id' => $user->resident_id,
                'letter_type_id' => $letterType->id,
                'form_data' => $request->formData(),
                'purpose' => $request->validated()['purpose'],
                'channel' => SubmissionChannel::Online,
            ]);

            $this->audit->log('submission.create', $submission, "Draf {$letterType->name} dibuat melalui API.");

            return $submission;
        });

        return $this->resourceResponse($submission, 201);
    }

    /**
     * update a draft's answers before it is submitted.
     */
    public function update(StoreSubmissionRequest $request, Submission $submission): SubmissionResource
    {
        $this->authorize('update', $submission);

        $submission->update([
            'form_data' => $request->formData(),
            'purpose' => $request->validated()['purpose'],
        ]);

        $this->audit->log('submission.update', $submission, 'Isian formulir diperbarui melalui API.');

        return $this->resource($submission);
    }

    /**
     * submit a draft for processing (srs f-04.6). requires every mandatory
     * attachment to be present, and an active (verified) account.
     */
    public function submit(Request $request, Submission $submission): JsonResponse|SubmissionResource
    {
        $this->authorize('submit', $submission);

        try {
            $this->workflow->submit(
                $submission->load('letterType.requirements', 'attachments'),
                $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['attachments' => [$e->getMessage()]],
            ], 422);
        }

        return $this->resource($submission->refresh());
    }

    public function cancel(Request $request, Submission $submission): SubmissionResource
    {
        $this->authorize('cancel', $submission);

        $this->workflow->cancel($submission, $request->user());

        return $this->resource($submission->refresh());
    }

    public function destroy(Submission $submission): JsonResponse
    {
        $this->authorize('delete', $submission);

        $this->audit->log('submission.delete', $submission, 'Draf dihapus oleh pemohon melalui API.');
        $submission->delete();

        return response()->json(['message' => 'Draf dihapus.']);
    }

    /**
     * reload the detail-shaped relations and wrap in the resource.
     */
    private function resource(Submission $submission): SubmissionResource
    {
        $submission->load([
            'letterType.fields', 'letterType.requirements',
            'attachments.requirement', 'history', 'document',
        ]);

        return new SubmissionResource($submission);
    }

    private function resourceResponse(Submission $submission, int $status): JsonResponse
    {
        return $this->resource($submission)
            ->response()
            ->setStatusCode($status);
    }
}
