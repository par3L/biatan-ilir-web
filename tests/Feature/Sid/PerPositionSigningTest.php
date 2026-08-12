<?php

declare(strict_types=1);

use App\Enums\OfficialPosition;
use App\Enums\SubmissionStatus;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use App\Services\SubmissionWorkflow;
use Illuminate\Support\Facades\Auth;

/**
 * per-position routing and signing (srs f-08.3). a request is routed to the
 * office named by its letter type, and only an official holding that office may
 * sign it or see it in their queue.
 */
beforeEach(function (): void {
    $this->workflow = app(SubmissionWorkflow::class);
    $this->citizen = User::factory()->citizen()->create();
    $this->operator = User::factory()->verification()->create();
    $this->kepdes = User::factory()->official(OfficialPosition::VillageHead)->create();
    $this->sekdes = User::factory()->official(OfficialPosition::VillageSecretary)->create();
});

/** walk a fresh request to the "awaiting validation" state. */
function forwardTo(OfficialPosition $office): Submission
{
    $type = LetterType::factory()->create(['signer_position' => $office]);
    $submission = Submission::factory()->create([
        'applicant_id' => test()->citizen->id,
        'resident_id' => test()->citizen->resident_id,
        'letter_type_id' => $type->id,
    ]);

    Auth::login(test()->citizen);
    test()->workflow->submit($submission, test()->citizen);

    Auth::login(test()->operator);
    test()->workflow->startVerification($submission, test()->operator);
    test()->workflow->forwardToValidator($submission, test()->operator);

    return $submission->fresh();
}

it('snapshots the routing office onto the request when forwarded', function (): void {
    $submission = forwardTo(OfficialPosition::VillageSecretary);

    expect($submission->assigned_position)->toBe(OfficialPosition::VillageSecretary)
        ->and($submission->status)->toBe(SubmissionStatus::AwaitingValidation);
});

it('lets only the official of the routed office sign', function (): void {
    $submission = forwardTo(OfficialPosition::VillageSecretary);

    // the village head may not sign a letter addressed to the secretary.
    Auth::login($this->kepdes);
    expect(fn () => $this->workflow->approveAndSign($submission, $this->kepdes))
        ->toThrow(InvalidArgumentException::class);

    // the secretary signs it.
    Auth::login($this->sekdes);
    $document = $this->workflow->approveAndSign($submission->fresh(), $this->sekdes);

    expect($document->submission_id)->toBe($submission->id)
        ->and($submission->fresh()->status)->toBe(SubmissionStatus::Issued);
});

it('forbids the wrong official at the policy layer too', function (): void {
    $submission = forwardTo(OfficialPosition::VillageSecretary);

    // the signing-desk detail is gated by the validate policy.
    $this->actingAs($this->kepdes)->get("/validation/{$submission->ticket_no}")->assertForbidden();
    $this->actingAs($this->sekdes)->get("/validation/{$submission->ticket_no}")->assertOk();
});

it('shows an official only the queue for the office they hold', function (): void {
    $toSekdes = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => LetterType::factory()->create(['signer_position' => OfficialPosition::VillageSecretary])->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageSecretary,
        'submitted_at' => now(),
    ]);

    $toKepdes = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => LetterType::factory()->create(['signer_position' => OfficialPosition::VillageHead])->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    // the shell carries the office; the queue itself is a deferred prop, so it
    // is fetched separately — see TestCase::getDeferred().
    $this->actingAs($this->sekdes)
        ->get('/validation')
        ->assertInertia(fn ($page) => $page
            ->component('validation/Index')
            ->where('position', 'Sekretaris Kampung'));

    $this->actingAs($this->sekdes)
        ->getDeferred('/validation', 'validation/Index', 'queue')
        ->assertJsonCount(1, 'props.queue.data')
        ->assertJsonPath('props.queue.data.0.ticket_no', $toSekdes->ticket_no);

    $this->actingAs($this->kepdes)
        ->getDeferred('/validation', 'validation/Index', 'queue')
        ->assertJsonCount(1, 'props.queue.data')
        ->assertJsonPath('props.queue.data.0.ticket_no', $toKepdes->ticket_no);
});
