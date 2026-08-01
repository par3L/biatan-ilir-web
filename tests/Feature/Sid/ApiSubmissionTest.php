<?php

declare(strict_types=1);

use App\Enums\SubmissionStatus;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * The citizen request flow over JSON. It shares the domain (policies, workflow,
 * audit) with the web dashboard, so these tests focus on the transport and on
 * authorisation boundaries (SRS M-04, BR-05).
 */
beforeEach(function (): void {
    $this->seed(LetterTypeSeeder::class);
    $this->type = LetterType::where('code', 'SK-DOM')->firstOrFail();
});

it('creates a draft for a verified citizen', function (): void {
    $citizen = User::factory()->citizen()->create();
    Sanctum::actingAs($citizen);

    $this->postJson("/api/v1/submissions/{$this->type->slug}", [
        'purpose' => 'melamar pekerjaan di kota',
        'form_data' => ['residence_since' => 'tahun 2015'],
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonStructure(['data' => ['ticket_no', 'attachments', 'history', 'missing_requirements']]);

    $this->assertDatabaseHas('submissions', [
        'applicant_id' => $citizen->id,
        'status' => SubmissionStatus::Draft->value,
    ]);
});

it('lists only the caller\'s own submissions', function (): void {
    $citizen = User::factory()->citizen()->create();
    $other = User::factory()->citizen()->create();

    Submission::factory()->count(2)->create([
        'applicant_id' => $citizen->id,
        'letter_type_id' => $this->type->id,
    ]);
    Submission::factory()->create([
        'applicant_id' => $other->id,
        'letter_type_id' => $this->type->id,
    ]);

    Sanctum::actingAs($citizen);

    $this->getJson('/api/v1/submissions')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure(['data', 'links', 'meta']);
});

it('forbids viewing another citizen\'s submission', function (): void {
    $citizen = User::factory()->citizen()->create();
    $other = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $other->id,
        'letter_type_id' => $this->type->id,
    ]);

    Sanctum::actingAs($citizen);

    $this->getJson("/api/v1/submissions/{$submission->ticket_no}")->assertForbidden();
});

it('blocks submitting until every required attachment is present, then succeeds', function (): void {
    Storage::fake('local');

    $citizen = User::factory()->citizen()->create();
    Sanctum::actingAs($citizen);

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Draft,
    ]);

    // Missing required attachments — submission is refused with 422.
    $this->postJson("/api/v1/submissions/{$submission->ticket_no}/submit")
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachments');

    // Upload every required document.
    foreach ($this->type->requirements()->where('required', true)->get() as $requirement) {
        $this->postJson("/api/v1/submissions/{$submission->ticket_no}/attachments", [
            'file' => UploadedFile::fake()->image('berkas.png'),
            'requirement_id' => $requirement->id,
        ])->assertCreated();
    }

    $this->postJson("/api/v1/submissions/{$submission->ticket_no}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', 'submitted');

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Submitted);
});

it('stops an unverified account from submitting (BR-05)', function (): void {
    $citizen = User::factory()->citizen()->pendingVerification()->create();
    Sanctum::actingAs($citizen);

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Draft,
    ]);

    $this->postJson("/api/v1/submissions/{$submission->ticket_no}/submit")->assertForbidden();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Draft);
});

it('lets an owner cancel but forbids a stranger', function (): void {
    $citizen = User::factory()->citizen()->create();
    $other = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    Sanctum::actingAs($other);
    $this->postJson("/api/v1/submissions/{$submission->ticket_no}/cancel")->assertForbidden();

    Sanctum::actingAs($citizen);
    $this->postJson("/api/v1/submissions/{$submission->ticket_no}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');
});
