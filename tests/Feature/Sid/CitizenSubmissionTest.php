<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Enums\SubmissionStatus;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;

/**
 * the citizen request flow (srs m-04, br-05).
 */
beforeEach(function (): void {
    $this->seed(LetterTypeSeeder::class);
    $this->type = LetterType::where('code', 'SP-SKCK')->firstOrFail();
});

it('lets a verified citizen save a draft request', function (): void {
    $citizen = User::factory()->citizen()->create();

    $this->actingAs($citizen)
        ->post("/submissions/{$this->type->slug}", [
            'purpose' => 'melamar pekerjaan di kota',
            'form_data' => [],
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('submissions', [
        'applicant_id' => $citizen->id,
        'status' => SubmissionStatus::Draft->value,
    ]);
});

it('lets an owner cancel a draft but forbids a stranger', function (): void {
    $citizen = User::factory()->citizen()->create();
    $other = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    $this->actingAs($other)
        ->post("/submissions/{$submission->ticket_no}/cancel")
        ->assertForbidden();

    $this->actingAs($citizen)
        ->post("/submissions/{$submission->ticket_no}/cancel")
        ->assertRedirect();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Cancelled);
});

it('stops an unverified account from submitting a request', function (): void {
    // pending accounts may draft but not send (br-05).
    $citizen = User::factory()->citizen()->pendingVerification()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Draft,
    ]);

    $this->actingAs($citizen)
        ->post("/submissions/{$submission->ticket_no}/submit")
        ->assertForbidden();

    expect($citizen->account_status)->toBe(AccountStatus::PendingVerification)
        ->and($submission->fresh()->status)->toBe(SubmissionStatus::Draft);
});
