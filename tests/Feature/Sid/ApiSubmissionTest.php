<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Enums\SubmissionStatus;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * the citizen request flow over json. it shares the domain (policies, workflow,
 * audit) with the web dashboard, so these tests focus on the transport and on
 * authorisation boundaries (srs m-04, br-05).
 */
beforeEach(function (): void {
    $this->seed(LetterTypeSeeder::class);
    $this->type = LetterType::where('code', 'SK-DOM')->firstOrFail();
});

it('creates a draft for a verified citizen', function (): void {
    $citizen = User::factory()->citizen()->create();
    Sanctum::actingAs($citizen);

    // created against the collection, naming the service in the body (rest).
    $this->postJson('/api/v1/submissions', [
        'letter_type' => $this->type->slug,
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

it('rejects a draft for an unknown or inactive service', function (): void {
    Sanctum::actingAs(User::factory()->citizen()->create());

    $this->postJson('/api/v1/submissions', [
        'letter_type' => 'surat-yang-tidak-ada',
        'purpose' => 'keperluan administrasi',
    ])->assertStatus(422)->assertJsonValidationErrors('letter_type');
});

it('refuses a token whose account has since been deactivated', function (): void {
    $citizen = User::factory()->citizen()->create();
    $token = $citizen->createToken('ponsel-uji')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

    // the office deactivates the account after the token was issued.
    $citizen->forceFill(['account_status' => AccountStatus::Inactive])->save();

    // the auth guard caches the user it resolved for the rest of the test case,
    // so drop it here. a real deployment resolves the account afresh on every
    // request; without this the next call would still see the stale, active one.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->getJson('/api/v1/auth/me')->assertForbidden();

    // the stale credential is withdrawn rather than left usable.
    $this->assertDatabaseCount('personal_access_tokens', 0);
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

    // missing required attachments — submission is refused with 422.
    $this->postJson("/api/v1/submissions/{$submission->ticket_no}/submit")
        ->assertStatus(422)
        ->assertJsonValidationErrors('attachments');

    // upload every required document.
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
