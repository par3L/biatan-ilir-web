<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\SubmissionStatus;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use App\Services\SubmissionWorkflow;
use Database\Seeders\LetterTypeSeeder;
use Database\Seeders\VillageSettingsSeeder;

/**
 * defects reported from the office desk, and the rules that now hold them shut.
 *
 * all four came from the same afternoon of real use: a blank nik on the queue,
 * a letter that could only ever be addressed to one office, a signature that
 * was a button and nothing more, and — underneath the first and worst — an
 * issued letter certifying that its holder lived at "-".
 */
beforeEach(function (): void {
    $this->seed(VillageSettingsSeeder::class);
    $this->seed(LetterTypeSeeder::class);

    $this->type = LetterType::query()->where('code', 'SK-DOM')->firstOrFail();
    $this->operator = User::factory()->verification()->create();
});

it('binds a draft written before verification to the register when it is sent', function (): void {
    // the reported sequence exactly: draft while still pending, get verified,
    // then send. the request used to keep the null it was created with.
    $resident = Resident::factory()->create(['nik' => '6405014403950911']);

    $citizen = User::factory()->pendingVerification()->create([
        'nik' => $resident->nik,
    ]);

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => null,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Draft,
    ]);

    // the office verifies the account, which links it to the register entry.
    $citizen->forceFill([
        'account_status' => AccountStatus::Active,
        'resident_id' => $resident->id,
    ])->save();

    // this letter type asks for supporting files; they are not what is under
    // test here, so the requirement list is cleared to reach the linking step.
    $this->type->requirements()->delete();

    app(SubmissionWorkflow::class)->submit(
        $submission->fresh()->load('letterType.requirements', 'attachments'),
        $citizen->fresh(),
    );

    expect($submission->fresh()->resident_id)->toBe($resident->id);
});

it('shows the applicant nik on the operator queue rather than a dash', function (): void {
    $resident = Resident::factory()->create(['nik' => '6405014403950912']);
    $citizen = User::factory()->citizen()->create([
        'nik' => $resident->nik,
        'resident_id' => $resident->id,
    ]);

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $resident->id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::Submitted,
        'submitted_at' => now(),
    ]);

    $this->actingAs($this->operator)
        ->get("/staff/queue/{$submission->ticket_no}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('submission.applicant.nik', fn (string $nik) => $nik !== '—' && str_contains($nik, '6405')));
});

it('refuses to issue a letter for a request with no register entry', function (): void {
    // the last line before a numbered, signed document goes out certifying an
    // address of "-".
    $citizen = User::factory()->pendingVerification()->create(['nik' => '6405014403950913']);

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => null,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    $head = User::factory()->official(OfficialPosition::VillageHead)->create();

    expect(fn () => app(SubmissionWorkflow::class)->approveAndSign($submission, $head))
        ->toThrow(InvalidArgumentException::class);

    expect($submission->fresh()->status)->toBe(SubmissionStatus::AwaitingValidation)
        ->and($submission->fresh()->document)->toBeNull();
});

it('routes a request to the office the operator chose', function (): void {
    $citizen = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::VerifyingDocuments,
        'submitted_at' => now(),
    ]);

    // the letter type defaults to the kepala kampung; the operator sends it to
    // the sekretaris instead, because the kepala is away.
    $this->actingAs($this->operator)
        ->post("/staff/queue/{$submission->ticket_no}/forward", [
            'position' => OfficialPosition::VillageSecretary->value,
        ])
        ->assertRedirect();

    expect($submission->fresh()->assigned_position)->toBe(OfficialPosition::VillageSecretary);
});

it('puts the request on the chosen office desk and nobody else', function (): void {
    $citizen = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageSecretary,
        'submitted_at' => now(),
    ]);

    $head = User::factory()->official(OfficialPosition::VillageHead)->create();
    $secretary = User::factory()->official(OfficialPosition::VillageSecretary)->create();

    // asserted on the record rather than the list markup: the queue is a
    // deferred prop, so the first response carries skeletons and no tickets.
    // reaching the request at all is the property that matters anyway — it is
    // what stops one office signing another office's letter.
    $this->actingAs($secretary)
        ->get("/validation/{$submission->ticket_no}")
        ->assertOk();

    $this->actingAs($head)
        ->get("/validation/{$submission->ticket_no}")
        ->assertForbidden();
});

it('prints the signing officer name and title on the letter', function (): void {
    $citizen = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageSecretary,
        'submitted_at' => now(),
    ]);

    $secretary = User::factory()->official(OfficialPosition::VillageSecretary)->create([
        'name' => 'Rahmawati',
    ]);

    $document = app(SubmissionWorkflow::class)->approveAndSign($submission, $secretary);

    // whoever signed is who the letter names — not the letter type's default.
    expect($document->signer_name)->toBe('Rahmawati')
        ->and($document->signer_position)->toContain('Sekretaris');
});

it('will not sign without the officer password', function (): void {
    $citizen = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    $head = User::factory()->official(OfficialPosition::VillageHead)->create();

    // no password at all
    $this->actingAs($head)
        ->post("/validation/{$submission->ticket_no}/approve")
        ->assertSessionHasErrors('password');

    // and a wrong one
    $this->actingAs($head)
        ->post("/validation/{$submission->ticket_no}/approve", ['password' => 'bukan-sandi-saya'])
        ->assertSessionHasErrors('password');

    expect($submission->fresh()->status)->toBe(SubmissionStatus::AwaitingValidation)
        ->and($submission->fresh()->document)->toBeNull();
});

it('issues a numbered letter with a verification token once the password is right', function (): void {
    $citizen = User::factory()->citizen()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $this->type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    $head = User::factory()->official(OfficialPosition::VillageHead)->create();

    $this->actingAs($head)
        ->post("/validation/{$submission->ticket_no}/approve", ['password' => 'password'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $document = $submission->fresh()->document;

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Issued)
        ->and($document)->not->toBeNull()
        ->and($document->letter_no)->not->toBeEmpty()
        ->and($document->qr_token)->not->toBeEmpty()
        // the body carries the applicant's real identity, not a row of dashes.
        ->and($document->letter_body)->not->toContain('Alamat: -');
});
