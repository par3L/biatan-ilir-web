<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Database\Seeders\VillageSettingsSeeder;

/**
 * adversarial review of the correspondence flow.
 *
 * the existing suites walk the happy path and guard the coarse role gates. this
 * one goes after the seams a determined account would actually try: writing a
 * letter in somebody else's name, editing a request after the office has begun
 * work on it, reading an issued letter's contents through the public
 * verification endpoint, and getting a refused letter to verify as genuine.
 */
beforeEach(function (): void {
    $this->seed(VillageSettingsSeeder::class);
    $this->seed(LetterTypeSeeder::class);

    $this->type = LetterType::query()->where('code', 'SK-DOM')->firstOrFail();
    $this->citizen = User::factory()->citizen()->create();
});

it('will not let an applicant name a different resident on their request', function (): void {
    // the letter states an identity. if the applicant could choose whose, the
    // whole document is worthless — so resident_id is taken from the account,
    // never from the request body.
    $someoneElse = Resident::factory()->create(['name' => 'Warga Lain']);

    $this->actingAs($this->citizen)
        ->post("/submissions/{$this->type->slug}", [
            'purpose' => 'keperluan administrasi sekolah anak',
            'resident_id' => $someoneElse->id,
            'applicant_id' => $someoneElse->id,
        ])
        ->assertRedirect();

    $submission = Submission::query()->where('applicant_id', $this->citizen->id)->firstOrFail();

    expect($submission->resident_id)->not->toBe($someoneElse->id)
        ->and($submission->applicant_id)->toBe($this->citizen->id);
});

it('will not let an applicant edit a request the office has started working on', function (): void {
    // once an operator is checking the documents, the text under review has to
    // stop moving, or what gets signed is not what was verified.
    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::VerifyingDocuments,
        'purpose' => 'alasan asli',
        'submitted_at' => now(),
    ]);

    $this->actingAs($this->citizen)
        ->patch("/submissions/{$submission->ticket_no}", [
            'purpose' => 'alasan yang diubah diam-diam',
            'form_data' => [],
        ])
        ->assertForbidden();

    expect($submission->fresh()->purpose)->toBe('alasan asli');
});

it('will not let an applicant delete a request that is already in the queue', function (): void {
    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'submitted_at' => now(),
    ]);

    $this->actingAs($this->citizen)
        ->delete("/submissions/{$submission->ticket_no}")
        ->assertForbidden();

    expect(Submission::query()->whereKey($submission->id)->exists())->toBeTrue();
});

it('gives every issued letter an unguessable verification token', function (): void {
    $head = User::factory()->official(OfficialPosition::VillageHead)->create();

    $tokens = [];

    foreach (range(1, 5) as $ignored) {
        $submission = Submission::factory()->create([
            'applicant_id' => $this->citizen->id,
            'resident_id' => $this->citizen->resident_id,
            'letter_type_id' => $this->type->id,
            'status' => SubmissionStatus::AwaitingValidation,
            'assigned_position' => OfficialPosition::VillageHead,
            'submitted_at' => now(),
        ]);

        $this->actingAs($head)->post("/validation/{$submission->ticket_no}/approve", ['password' => 'password']);

        $tokens[] = $submission->fresh()->document?->qr_token;
    }

    // long, unique, and drawn from a large alphabet — a sequential or short
    // token would let anyone walk the register of issued letters.
    expect($tokens)->toHaveCount(5)
        ->and(array_unique($tokens))->toHaveCount(5);

    foreach ($tokens as $token) {
        expect(strlen((string) $token))->toBeGreaterThanOrEqual(32);
    }
});

it('does not expose the applicant full identity through public verification', function (): void {
    $head = User::factory()->official(OfficialPosition::VillageHead)->create();

    $resident = Resident::factory()->create([
        'nik' => '6405019876540001',
        'name' => 'Ahmad Ridwan Santoso',
    ]);

    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'resident_id' => $resident->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    $this->actingAs($head)->post("/validation/{$submission->ticket_no}/approve", ['password' => 'password']);
    $token = $submission->fresh()->document?->qr_token;

    // anybody may check a letter — that is the point of the qr code — so the
    // response must confirm the document without handing over the register
    // entry behind it.
    $body = $this->get("/verify/{$token}")->assertOk()->getContent();

    expect($body)->not->toContain('6405019876540001');
});

it('does not report a refused request as a genuine letter', function (): void {
    $rejected = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Rejected,
        'rejection_reason' => 'berkas tidak memenuhi syarat',
    ]);

    expect($rejected->document)->toBeNull();

    // and a made-up token is a clean miss rather than an error page that leaks
    // whether the code shape was close.
    $this->get('/verify/'.str_repeat('a', 48))->assertOk();
});

it('keeps letter numbers unique when two letters are signed in the same period', function (): void {
    $head = User::factory()->official(OfficialPosition::VillageHead)->create();

    $numbers = [];

    foreach (range(1, 4) as $ignored) {
        $submission = Submission::factory()->create([
            'applicant_id' => $this->citizen->id,
            'resident_id' => $this->citizen->resident_id,
            'letter_type_id' => $this->type->id,
            'status' => SubmissionStatus::AwaitingValidation,
            'assigned_position' => OfficialPosition::VillageHead,
            'submitted_at' => now(),
        ]);

        $this->actingAs($head)->post("/validation/{$submission->ticket_no}/approve", ['password' => 'password']);
        $numbers[] = $submission->fresh()->document?->letter_no;
    }

    expect(array_unique($numbers))->toHaveCount(4);
});

it('refuses an unverified account the letter it never earned', function (): void {
    // br-05 again, but from the signing end: a pending account cannot get a
    // request into a signable state at all.
    $pending = User::factory()->citizen()->create([
        'account_status' => AccountStatus::PendingVerification,
    ]);

    $draft = Submission::factory()->create([
        'applicant_id' => $pending->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Draft,
    ]);

    $this->actingAs($pending)
        ->post("/submissions/{$draft->ticket_no}/submit")
        ->assertForbidden();

    expect($draft->fresh()->status)->toBe(SubmissionStatus::Draft);
});

it('keeps one citizen out of another citizen timeline', function (): void {
    $other = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::VerifyingDocuments,
        'submitted_at' => now(),
    ]);

    $this->actingAs($other)
        ->get("/submissions/{$submission->ticket_no}")
        ->assertForbidden();
});

it('does not let a citizen drive the workflow through staff routes', function (): void {
    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    foreach (['start', 'forward', 'reject', 'revision'] as $action) {
        $this->actingAs($this->citizen)
            ->post("/staff/queue/{$submission->ticket_no}/{$action}", ['reason' => 'alasan yang cukup panjang'])
            ->assertForbidden();
    }

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Submitted);
});

it('does not let an rt leader sign or verify anything', function (): void {
    // an rt leader is a trusted reader of their own rt, not an officer of the
    // service flow.
    $rt = User::factory()->rt()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    $this->actingAs($rt)->post("/validation/{$submission->ticket_no}/approve")->assertForbidden();
    $this->actingAs($rt)->post("/staff/queue/{$submission->ticket_no}/start")->assertForbidden();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::AwaitingValidation);
});

it('will not archive a letter that was never issued', function (): void {
    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::VerifyingDocuments,
        'submitted_at' => now(),
    ]);

    $operator = User::factory()->verification()->create();

    // 403 rather than a redirect: the policy refuses before the state machine
    // is consulted at all, which is the stronger of the two places to stop it.
    // archiving is what closes a letter's life, and a document that was never
    // issued has no life to close.
    $this->actingAs($operator)
        ->post("/staff/queue/{$submission->ticket_no}/archive")
        ->assertForbidden();

    expect($submission->fresh()->status)->not->toBe(SubmissionStatus::Archived);
});
