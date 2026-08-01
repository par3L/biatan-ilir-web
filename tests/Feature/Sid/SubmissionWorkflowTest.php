<?php

declare(strict_types=1);

use App\Enums\SubmissionStatus;
use App\Exceptions\InvalidTransition;
use App\Models\DocumentRequirement;
use App\Models\IssuedDocument;
use App\Models\LetterType;
use App\Models\StatusHistory;
use App\Models\Submission;
use App\Models\User;
use App\Services\SubmissionWorkflow;
use Illuminate\Support\Facades\Auth;

/**
 * The verification and validation workflow (SRS §3.3, M-08).
 */
beforeEach(function (): void {
    $this->workflow = app(SubmissionWorkflow::class);
    $this->type = LetterType::factory()->create(['classification_code' => '470']);
    $this->citizen = User::factory()->citizen()->create();
    $this->operator = User::factory()->verification()->create();
    $this->validator = User::factory()->official()->create();
});

function makeSubmission(array $attributes = []): Submission
{
    return Submission::factory()->create([
        'applicant_id' => test()->citizen->id,
        'resident_id' => test()->citizen->resident_id,
        'letter_type_id' => test()->type->id,
        ...$attributes,
    ]);
}

it('walks a request from draft to an issued, numbered letter', function (): void {
    $submission = makeSubmission();

    Auth::login($this->citizen);
    $this->workflow->submit($submission, $this->citizen);
    expect($submission->fresh()->status)->toBe(SubmissionStatus::Submitted);

    Auth::login($this->operator);
    $this->workflow->startVerification($submission, $this->operator);
    $this->workflow->forwardToValidator($submission, $this->operator);
    expect($submission->fresh()->status)->toBe(SubmissionStatus::AwaitingValidation);

    Auth::login($this->validator);
    $document = $this->workflow->approveAndSign($submission->fresh(), $this->validator);

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Issued)
        ->and($document)->toBeInstanceOf(IssuedDocument::class)
        ->and($document->letter_no)->toContain('470')
        ->and($document->qr_token)->not->toBeEmpty();
});

it('rejects an illegal status transition', function (): void {
    // A brand-new draft cannot jump straight to issued.
    $submission = makeSubmission();

    Auth::login($this->validator);

    expect(fn () => $this->workflow->approveAndSign($submission, $this->validator))
        ->toThrow(InvalidTransition::class);
});

it('requires a reason of at least the minimum length to reject', function (): void {
    $submission = makeSubmission(['status' => SubmissionStatus::Submitted, 'submitted_at' => now()]);

    Auth::login($this->operator);

    expect(fn () => $this->workflow->reject($submission, $this->operator, 'terlalu pendek'))
        ->toThrow(InvalidArgumentException::class);
});

it('records every transition on the timeline with the actor role', function (): void {
    $submission = makeSubmission();

    Auth::login($this->citizen);
    $this->workflow->submit($submission, $this->citizen);

    Auth::login($this->operator);
    $this->workflow->startVerification($submission, $this->operator);
    $this->workflow->requestRevision(
        $submission,
        $this->operator,
        'Foto Kartu Keluarga tidak terbaca, mohon unggah ulang dengan jelas.',
    );

    $history = StatusHistory::where('submission_id', $submission->id)->get();

    expect($history)->toHaveCount(3)
        ->and($history->last()->to_status)->toBe(SubmissionStatus::NeedsRevision)
        ->and($history->last()->actor_role)->toBe('verification');
});

it('blocks submission until required attachments are present', function (): void {
    DocumentRequirement::create([
        'letter_type_id' => $this->type->id,
        'name' => 'Fotokopi KTP',
        'required' => true,
    ]);

    $submission = makeSubmission()->load('letterType.requirements', 'attachments');

    Auth::login($this->citizen);

    expect(fn () => $this->workflow->submit($submission, $this->citizen))
        ->toThrow(InvalidArgumentException::class);
});
