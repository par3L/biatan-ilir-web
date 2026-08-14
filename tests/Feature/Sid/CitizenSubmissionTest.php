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

/**
 * choosing which letter to request happens inside the dashboard (srs f-04.2).
 *
 * the catalogue also exists publicly at /services, but sending a signed-in
 * resident there drops them out of the dashboard shell mid-task. these cases
 * pin the in-dashboard route and, more importantly, that the buttons which
 * start the flow point at it.
 */
it('serves the letter catalogue inside the dashboard', function (): void {
    $citizen = User::factory()->citizen()->create();

    $this->actingAs($citizen)
        ->get('/submissions/new')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('submissions/Choose')
            ->where('accountActive', true)
            ->has('services', LetterType::query()->where('active', true)->count())
            ->has('services.0.slug')
            ->has('services.0.estimated_days')
            ->has('services.0.requirement_count'));
});

it('warns an unverified account before it fills in a form', function (): void {
    // br-05: a pending account may draft but never send, and it should learn
    // that before typing rather than at the last step.
    $pending = User::factory()->citizen()->create([
        'account_status' => AccountStatus::PendingVerification,
    ]);

    $this->actingAs($pending)
        ->get('/submissions/new')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('accountActive', false));
});

it('keeps the catalogue closed to accounts that cannot request letters', function (): void {
    $publikasi = User::factory()->publikasi()->create();

    $this->actingAs($publikasi)->get('/submissions/new')->assertForbidden();
});

it('does not route a resident out of the dashboard to pick a letter', function (): void {
    // the regression this whole route exists to prevent: every "ajukan surat"
    // affordance on a signed-in screen must stay inside the dashboard shell.
    $citizen = User::factory()->citizen()->create();

    foreach (['/dashboard', '/submissions'] as $path) {
        $html = $this->actingAs($citizen)->get($path)->getContent();

        expect($html)->not->toContain('href=\"/services\"');
    }
});
