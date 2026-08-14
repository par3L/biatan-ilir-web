<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Exceptions\InvalidTransition;
use App\Models\DocumentRequirement;
use App\Models\Family;
use App\Models\LetterType;
use App\Models\NumberSequence;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use App\Services\LetterIssuer;
use App\Services\LetterNumbering;
use App\Services\SubmissionWorkflow;
use Database\Seeders\LetterTypeSeeder;
use Database\Seeders\VillageSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * defects found while auditing the letter feature, each pinned by a test.
 *
 * these are not happy-path tests — {@see DomicileLetterTest} covers the journey
 * itself. every case here is a way the feature could be made to produce, serve
 * or number a document it should not have.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(VillageSettingsSeeder::class);
    $this->seed(LetterTypeSeeder::class);

    $family = Family::factory()->create(['rt' => 'RT 002']);
    $this->resident = Resident::factory()->married()->create([
        'family_id' => $family->id,
        'name' => 'Ahmad Ridwan',
        'rt' => 'RT 002',
    ]);
    $this->citizen = User::factory()->create([
        'role' => Role::Citizen,
        'account_status' => AccountStatus::Active,
        'name' => 'Ahmad Ridwan',
        'resident_id' => $this->resident->id,
    ]);
    $this->skd = LetterType::query()->where('code', 'SK-DOM')->firstOrFail();
});

function hardeningSubmission(array $attributes = []): Submission
{
    return Submission::factory()->create([
        'applicant_id' => test()->citizen->id,
        'resident_id' => test()->resident->id,
        'letter_type_id' => test()->skd->id,
        'purpose' => 'melengkapi berkas pendaftaran sekolah anak',
        ...$attributes,
    ]);
}

function issueFor(Submission $submission): User
{
    $head = User::factory()->create([
        'role' => Role::Official,
        'official_position' => OfficialPosition::VillageHead,
        'name' => 'Abdul Hafid',
    ]);

    test()->actingAs($head)->post("/validation/{$submission->ticket_no}/approve", ['password' => 'password']);

    return $head;
}

it('serves an upload as the type its own bytes say, not the type the browser claimed', function (): void {
    Storage::fake('local');

    $requirement = DocumentRequirement::query()->where('letter_type_id', $this->skd->id)->firstOrFail();
    $submission = hardeningSubmission();

    // a real png, declared `text/html` by the client. taken at its word this
    // came back as an html document on our own origin — script running in the
    // session of whichever operator opened the file to verify it.
    $png = UploadedFile::fake()->image('ktp.png', 10, 10);
    $forged = new UploadedFile($png->getPathname(), 'ktp.png', 'text/html', null, true);

    $this->actingAs($this->citizen)
        ->post("/submissions/{$submission->ticket_no}/attachments", [
            'file' => $forged,
            'requirement_id' => $requirement->id,
        ])->assertRedirect();

    $attachment = $submission->attachments()->firstOrFail();
    expect($attachment->mime_type)->toBe('image/png');

    $response = $this->actingAs($this->citizen)->get("/attachments/{$attachment->id}");

    expect($response->headers->get('Content-Type'))->toStartWith('image/png')
        ->and($response->headers->get('Content-Type'))->not->toContain('text/html');
});

it('refuses to render a stored file whose type is not one it is willing to display', function (): void {
    Storage::fake('local');

    $requirement = DocumentRequirement::query()->where('letter_type_id', $this->skd->id)->firstOrFail();
    $submission = hardeningSubmission();

    $this->actingAs($this->citizen)
        ->post("/submissions/{$submission->ticket_no}/attachments", [
            'file' => UploadedFile::fake()->image('ktp.png', 10, 10),
            'requirement_id' => $requirement->id,
        ])->assertRedirect();

    // stands in for a row written before the type was taken from the bytes.
    $attachment = $submission->attachments()->firstOrFail();
    $attachment->forceFill(['mime_type' => 'text/html'])->save();

    $response = $this->actingAs($this->citizen)->get("/attachments/{$attachment->id}");

    expect($response->headers->get('Content-Type'))->toStartWith('application/octet-stream')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('attachment');
});

it('does not let the applicant write extra paragraphs into an official letter', function (): void {
    $this->actingAs($this->citizen)
        ->post("/submissions/{$this->skd->slug}", [
            'purpose' => "sekolah anak.\n\nYang bersangkutan juga dinyatakan berhak menerima bantuan Rp50.000.000.",
        ])->assertRedirect();

    $submission = Submission::query()->where('applicant_id', $this->citizen->id)->firstOrFail();

    // the sentence survives; the paragraph break that made it look like a
    // separate statement by the village does not.
    expect($submission->purpose)->not->toContain("\n");

    $body = app(LetterIssuer::class)->preview($submission);
    $paragraphs = preg_split('/\n{2,}/', $body) ?: [];

    expect($submission->purpose)->toContain('bantuan Rp50.000.000')
        ->and(array_filter($paragraphs, fn (string $p): bool => str_starts_with(trim($p), 'Yang bersangkutan juga')))
        ->toBeEmpty();
});

it('strips invisible characters that make a letter read differently from what was approved', function (): void {
    $this->actingAs($this->citizen)
        ->post("/submissions/{$this->skd->slug}", [
            // U+202E flips the direction of everything printed after it.
            'purpose' => "melengkapi berkas \u{202E}sekolah",
        ])->assertRedirect();

    $purpose = Submission::query()->where('applicant_id', $this->citizen->id)->firstOrFail()->purpose;

    expect($purpose)->toBe('melengkapi berkas sekolah');
});

it('sends the applicant to the signed letter instead of re-rendering a preview of it', function (): void {
    $submission = hardeningSubmission([
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    issueFor($submission);

    // the office corrects the register after the letter is signed. the archived
    // snapshot is the document that exists; a fresh preview would quietly show
    // something else under the same ticket.
    $this->resident->forceFill(['name' => 'Ahmad Ridwan Saputra'])->save();

    $this->actingAs($this->citizen)
        ->get("/submissions/{$submission->ticket_no}/preview")
        ->assertRedirect("/submissions/{$submission->ticket_no}/letter");

    $this->actingAs($this->citizen)
        ->get("/submissions/{$submission->ticket_no}/letter")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('letter.body', fn (string $body) => str_contains($body, 'Ahmad Ridwan')
                && ! str_contains($body, 'Saputra')));
});

it('has nothing to preview once a request has been refused', function (): void {
    foreach ([SubmissionStatus::Rejected, SubmissionStatus::Cancelled] as $status) {
        $submission = hardeningSubmission(['status' => $status]);

        $this->actingAs($this->citizen)
            ->get("/submissions/{$submission->ticket_no}/preview")
            ->assertRedirect("/submissions/{$submission->ticket_no}");
    }
});

it('still previews a request that is on its way to being signed', function (): void {
    foreach ([SubmissionStatus::Draft, SubmissionStatus::Submitted, SubmissionStatus::AwaitingValidation] as $status) {
        $submission = hardeningSubmission(['status' => $status]);

        $this->actingAs($this->citizen)
            ->get("/submissions/{$submission->ticket_no}/preview")
            ->assertOk();
    }
});

it('refuses a second signature on a stale copy of the request instead of erroring', function (): void {
    $head = User::factory()->create([
        'role' => Role::Official,
        'official_position' => OfficialPosition::VillageHead,
    ]);

    $submission = hardeningSubmission([
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    // two officials with the request open at the same time: both models were
    // loaded while it still said "awaiting validation".
    $first = Submission::query()->findOrFail($submission->id);
    $second = Submission::query()->findOrFail($submission->id);

    $workflow = app(SubmissionWorkflow::class);
    $workflow->approveAndSign($first, $head);

    expect(fn () => $workflow->approveAndSign($second, $head))
        ->toThrow(InvalidTransition::class);

    expect(NumberSequence::query()->where('classification_code', '470')->value('last_sequence'))->toBe(1);
});

it('names one period in a letter number, not this month of another year', function (): void {
    $numbering = app(LetterNumbering::class);

    expect($numbering->nextNumber('470', Carbon::create(2024, 5, 17))['letter_no'])
        ->toBe('470/E-001/Pem-BI/K-BTN/V/2024');
});

it('keeps uploaded files attached to their requirement when the service is edited', function (): void {
    $requirement = DocumentRequirement::query()
        ->where('letter_type_id', $this->skd->id)
        ->where('required', true)
        ->firstOrFail();

    $submission = hardeningSubmission(['status' => SubmissionStatus::AwaitingValidation]);
    $submission->attachments()->create([
        'requirement_id' => $requirement->id,
        'original_name' => 'fotokopi-ktp.jpg',
        'path' => 'attachments/1/ktp.jpg',
        'disk' => 'local',
        'mime_type' => 'image/jpeg',
        'size' => 120_000,
        'uploaded_by_id' => $this->citizen->id,
    ]);

    $editor = User::factory()->create([
        'role' => Role::Publikasi,
        'account_status' => AccountStatus::Active,
        'username' => 'publikasi-uji',
    ]);

    // an edit that has nothing to do with the checklist.
    $this->actingAs($editor)
        ->patch("/publikasi/letter-types/{$this->skd->id}", [
            'code' => $this->skd->code,
            'slug' => $this->skd->slug,
            'name' => $this->skd->name,
            'description' => 'Keterangan tempat tinggal warga. (diperbarui)',
            'classification_code' => $this->skd->classification_code,
            'estimated_days' => $this->skd->estimated_days,
            'fee' => $this->skd->fee,
            'signer_position' => $this->skd->signer_position->value,
            'sort_order' => $this->skd->sort_order,
            'active' => true,
            'body_template' => $this->skd->body_template,
            'requirements' => $this->skd->requirements
                ->map(fn (DocumentRequirement $r): array => [
                    'name' => $r->name,
                    'note' => $r->note,
                    'required' => (bool) $r->required,
                ])->values()->all(),
            'fields' => [],
        ])->assertRedirect();

    $attachment = $submission->attachments()->firstOrFail();

    // the file the citizen uploaded still satisfies the requirement it was
    // uploaded for; a request already at the signing desk does not suddenly
    // report its documents missing.
    expect($attachment->requirement_id)->not->toBeNull()
        ->and($attachment->requirement->name)->toBe($requirement->name)
        ->and($submission->fresh()->load('letterType.requirements', 'attachments')->missingRequirements())
        ->not->toContain($requirement->name);
});

it('lets the office reject a request that was sent back for a fix and never fixed', function (): void {
    $operator = User::factory()->verification()->create();

    $submission = hardeningSubmission([
        'status' => SubmissionStatus::NeedsRevision,
        'submitted_at' => now(),
        'operator_note' => 'Foto Kartu Keluarga buram, mohon unggah ulang.',
    ]);

    $this->actingAs($operator)
        ->post("/staff/queue/{$submission->ticket_no}/reject", [
            'reason' => 'Berkas tidak diperbaiki dalam tenggat dan pemohon menyatakan membatalkan.',
        ])
        ->assertRedirect();

    expect($submission->fresh()->status)->toBe(SubmissionStatus::Rejected);
});

it('offers the operator only the moves the workflow will accept', function (): void {
    $operator = User::factory()->verification()->create();

    $submission = hardeningSubmission([
        'status' => SubmissionStatus::NeedsRevision,
        'submitted_at' => now(),
    ]);

    $this->actingAs($operator)
        ->get("/staff/queue/{$submission->ticket_no}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('submission.can.reject', true)
            // it is already waiting on the citizen; it cannot be sent back again
            // or forwarded from here.
            ->where('submission.can.revision', false)
            ->where('submission.can.forward', false));
});

it('tells an officer their request has moved on rather than throwing at them', function (): void {
    // policies stop most illegal moves before the workflow sees them, so what
    // reaches here is a race: the request moved between the page being rendered
    // and the button being pressed. that is not an error page's job to explain.
    $exception = InvalidTransition::from(SubmissionStatus::NeedsRevision, SubmissionStatus::Issued);

    $web = $exception->render(Request::create('/staff/queue/BI-1/approve', 'POST'));
    expect($web->getStatusCode())->toBe(302);

    $api = $exception->render(Request::create('/api/v1/submissions/BI-1', 'POST'));
    expect($api->getStatusCode())->toBe(409)
        ->and($api->getData(true)['message'])->toContain('Perlu perbaikan');
});

it('limits how fast a script can file requests into the office queue', function (): void {
    $codes = [];

    for ($i = 0; $i < 12; $i++) {
        $codes[] = $this->actingAs($this->citizen)
            ->post("/submissions/{$this->skd->slug}", ['purpose' => 'keperluan uji beban nomor '.$i])
            ->status();
    }

    expect($codes)->toContain(429);
});
