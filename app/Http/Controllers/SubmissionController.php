<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\SubmissionChannel;
use App\Enums\SubmissionStatus;
use App\Http\Requests\StoreSubmissionRequest;
use App\Models\FormField;
use App\Models\LetterType;
use App\Models\Submission;
use App\Services\AuditLogger;
use App\Services\SubmissionWorkflow;
use App\Support\PersonalData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * the citizen's request flow (srs m-04).
 */
class SubmissionController extends Controller
{
    public function __construct(
        private readonly SubmissionWorkflow $workflow,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * request history with status and period filters (srs f-04.10).
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Submission::class);

        $submissions = fn () => Submission::query()
            ->with('letterType:id,name,slug')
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
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Submission $item): array => $this->summarize($item));

        return Inertia::render('submissions/Index', [
            /*
         * deferred: this list is the expensive part of the screen, while the
         * filters and counters around it are cheap. inertia renders the shell
         * first and fetches this on its own straight after, which is what gives
         * the list its skeleton — on first load and on every page or filter
         * change alike. the query lives in a closure so it only runs for that
         * follow-up request.
         */
            'submissions' => Inertia::defer($submissions),
            'statuses' => SubmissionStatus::list(),
            'filter' => [
                'status' => $request->string('status')->toString(),
                'from' => $request->string('from')->toString(),
                'to' => $request->string('to')->toString(),
            ],
        ]);
    }

    /**
     * step one: the request form for a chosen service.
     */
    /**
     * pick a letter to request, without leaving the dashboard (srs f-04.2).
     *
     * the catalogue already existed at /services, but that route renders in the
     * public portal shell — so a signed-in resident who pressed "Ajukan surat"
     * was dropped out of their dashboard, lost the sidebar and their queue
     * counts, and had to find their way back. the same catalogue is served here
     * inside the dashboard shell instead.
     *
     * it is deliberately the same data as the public page rather than a
     * trimmed version: a resident deciding which letter to ask for needs the
     * requirements and the processing time in front of them, which is exactly
     * what the public catalogue shows.
     */
    public function choose(Request $request): Response
    {
        $this->authorize('create', Submission::class);

        return Inertia::render('submissions/Choose', [
            'services' => LetterType::query()
                ->active()
                ->withCount('requirements')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (LetterType $type): array => [
                    'slug' => $type->slug,
                    'name' => $type->name,
                    'description' => $type->description,
                    'estimated_days' => $type->estimated_days,
                    'fee' => $type->feeLabel(),
                    'icon' => $type->icon,
                    'requirement_count' => $type->requirements_count,
                ])
                ->all(),
            // an unverified account may draft but not send (br-05). saying so
            // here, before the form, beats letting them fill one in and meet
            // the refusal at the end.
            'accountActive' => $request->user()?->isActive() ?? false,
        ]);
    }

    public function create(Request $request, LetterType $letterType): Response
    {
        $this->authorize('create', Submission::class);
        abort_unless($letterType->active, 404);

        return Inertia::render('submissions/Form', [
            'type' => $this->presentType($letterType),
            'submission' => null,
            'prefill' => $this->prefill($request, $letterType),
            'applicant' => $this->applicantIdentity($request),
        ]);
    }

    /**
     * save as a draft and continue to the attachments step (srs f-04.4).
     */
    public function store(StoreSubmissionRequest $request, LetterType $letterType): RedirectResponse
    {
        $this->authorize('create', Submission::class);
        abort_unless($letterType->active, 404);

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

            $this->audit->log('submission.create', $submission, "Draf {$letterType->name} dibuat.");

            return $submission;
        });

        $this->toast('Draf tersimpan. Lanjutkan dengan mengunggah berkas persyaratan.');

        return to_route('submissions.edit', $submission);
    }

    /**
     * step two: attachments checklist plus a last look at the answers.
     */
    public function edit(Request $request, Submission $submission): Response
    {
        $this->authorize('update', $submission);

        return Inertia::render('submissions/Form', [
            'type' => $this->presentType($submission->letterType),
            'submission' => $this->detail($submission),
            'prefill' => [],
            'applicant' => $this->applicantIdentity($request),
        ]);
    }

    public function update(StoreSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        $this->authorize('update', $submission);

        $submission->update([
            'form_data' => $request->formData(),
            'purpose' => $request->validated()['purpose'],
        ]);

        $this->audit->log('submission.update', $submission, 'Isian formulir diperbarui.');
        $this->toast('Perubahan tersimpan.');

        return back();
    }

    public function show(Submission $submission): Response
    {
        $this->authorize('view', $submission);

        return Inertia::render('submissions/Detail', [
            'submission' => $this->detail($submission, full: true),
        ]);
    }

    /**
     * submit for processing (srs f-04.6).
     */
    public function submit(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('submit', $submission);

        try {
            $this->workflow->submit($submission->load('letterType.requirements', 'attachments'), $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['attachments' => $e->getMessage()]);
        }

        $this->toast("Pengajuan terkirim dengan nomor tiket {$submission->ticket_no}.");

        return to_route('submissions.show', $submission);
    }

    public function cancel(Request $request, Submission $submission): RedirectResponse
    {
        $this->authorize('cancel', $submission);

        $this->workflow->cancel($submission, $request->user());
        $this->toast('Pengajuan dibatalkan.', 'info');

        return back();
    }

    public function destroy(Submission $submission): RedirectResponse
    {
        $this->authorize('delete', $submission);

        $this->audit->log('submission.delete', $submission, 'Draf dihapus oleh pemohon.');
        $submission->delete();

        $this->toast('Draf dihapus.', 'info');

        return to_route('submissions.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function presentType(LetterType $letterType): array
    {
        $letterType->loadMissing('fields', 'requirements');

        return [
            'slug' => $letterType->slug,
            'code' => $letterType->code,
            'name' => $letterType->name,
            'description' => $letterType->description,
            'estimated_days' => $letterType->estimated_days,
            'fee' => $letterType->feeLabel(),
            'fields' => $letterType->fields->map(fn (FormField $field): array => [
                'key' => $field->key,
                'label' => $field->label,
                'type' => $field->type,
                'required' => $field->required,
                'options' => $field->options,
                'hint' => $field->hint,
            ]),
            'requirements' => $letterType->requirements->map(fn ($req): array => [
                'id' => $req->id,
                'name' => $req->name,
                'note' => $req->note,
                'required' => $req->required,
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function prefill(Request $request, LetterType $letterType): array
    {
        $resident = $request->user()->resident;
        $values = [];

        foreach ($letterType->fields as $field) {
            $values = [...$values, ...StoreSubmissionRequest::prefill($field, $resident)];
        }

        return $values;
    }

    /**
     * identity shown at the top of the form, so the applicant can check the
     * office has the right person before submitting (srs f-04.3).
     *
     * @return array<string, string|bool|null>
     */
    private function applicantIdentity(Request $request): array
    {
        $user = $request->user();
        $resident = $user->resident;

        return [
            'name' => $resident?->name ?? $user->name,
            // masked on screen: the letter itself carries the full nik, but a
            // form left open on a shared phone should not.
            'nik' => PersonalData::maskNik($resident?->nik ?? $user->nik),
            'address' => $resident === null ? null : trim("{$resident->address}, {$resident->rt}", ', '),
            /*
             * the rest of what a letter states about the applicant. shown
             * read-only so they can check it against their own documents before
             * the office signs anything — these values come from the register
             * and are corrected there, never typed into a request form.
             */
            'birth_place_date' => $resident === null ? null : trim(sprintf(
                '%s, %s',
                $resident->birth_place ?? '-',
                $resident->birth_date?->translatedFormat('d F Y') ?? '-',
            ), ', '),
            'gender' => match ($resident?->gender) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => null,
            },
            'religion' => $resident?->religion,
            'marital_status' => $resident?->marital_status,
            'occupation' => $resident?->occupation,
            'linked' => $resident !== null,
            'active' => $user->isActive(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summarize(Submission $submission): array
    {
        return [
            'ticket_no' => $submission->ticket_no,
            'type' => $submission->letterType->name,
            'status' => $submission->status->value,
            'status_label' => $submission->status->label(),
            'tone' => $submission->status->tone(),
            'icon' => $submission->status->icon(),
            'created' => $submission->created_at?->translatedFormat('d F Y'),
            'updated' => $submission->updated_at?->diffForHumans(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Submission $submission, bool $full = false): array
    {
        $submission->loadMissing([
            'letterType.requirements', 'letterType.fields', 'attachments.requirement', 'applicant:id,name',
        ]);

        if ($full) {
            $submission->loadMissing('history', 'document');
        }

        $data = [
            'ticket_no' => $submission->ticket_no,
            'type' => $submission->letterType->name,
            'type_slug' => $submission->letterType->slug,
            'purpose' => $submission->purpose,
            'form_data' => $submission->form_data,
            'fields' => $submission->letterType->fields->map(fn (FormField $field): array => [
                'label' => $field->label,
                'value' => $submission->form_data[$field->key] ?? null,
            ]),
            'status' => $submission->status->value,
            'status_label' => $submission->status->label(),
            'status_description' => $submission->status->description(),
            'tone' => $submission->status->tone(),
            'icon' => $submission->status->icon(),
            'locked' => $submission->status->isLocked(),
            // nothing further will happen to this request, so there is no
            // upcoming letter to preview.
            'final' => $submission->status->isFinal(),
            'estimated_days' => $submission->letterType->estimated_days,
            'operator_note' => $submission->operator_note,
            'rejection_reason' => $submission->rejection_reason,
            'created' => $submission->created_at?->translatedFormat('d F Y, H:i'),
            'submitted' => $submission->submitted_at?->translatedFormat('d F Y, H:i'),
            'missing_requirements' => $submission->missingRequirements(),
            'attachments' => $submission->attachments->map(fn ($attachment): array => [
                'id' => $attachment->id,
                'requirement_id' => $attachment->requirement_id,
                'requirement' => $attachment->requirement?->name,
                'name' => $attachment->original_name,
                'size' => $attachment->humanSize(),
                'image' => $attachment->isImage(),
                'status' => $attachment->verification_status->value,
                'status_label' => $attachment->verification_status->label(),
                'tone' => $attachment->verification_status->tone(),
                'note' => $attachment->note,
            ]),
        ];

        if (! $full) {
            return $data;
        }

        return [
            ...$data,
            'history' => $submission->history->map(fn ($step): array => [
                'status' => $step->to_status->value,
                'label' => $step->to_status->label(),
                'tone' => $step->to_status->tone(),
                'icon' => $step->to_status->icon(),
                'actor' => $step->actorLabel(),
                'note' => $step->note,
                'time' => $step->created_at?->translatedFormat('d F Y, H:i'),
            ]),
            'document' => $submission->document === null ? null : [
                'letter_no' => $submission->document->letter_no,
                'issued_date' => $submission->document->issued_date->translatedFormat('d F Y'),
                'valid_until' => $submission->document->valid_until?->translatedFormat('d F Y'),
                'signer' => $submission->document->signer_position,
                'valid' => $submission->document->isValid(),
            ],
        ];
    }
}
