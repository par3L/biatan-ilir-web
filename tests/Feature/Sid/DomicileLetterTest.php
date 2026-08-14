<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Family;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Database\Seeders\VillageSettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * the domicile letter, end to end (srs f-04).
 *
 * the office's own template (SURAT KETERANGAN DOMISILI.docx) states the
 * applicant's name, birth place and date, nik, religion, sex, marital status,
 * occupation, address and rt — every one of which the village already holds in
 * the resident register. so the test that matters is not "can the form collect
 * these" but "does the citizen avoid retyping them, and does the issued letter
 * still carry them correctly".
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(VillageSettingsSeeder::class);
    $this->seed(LetterTypeSeeder::class);

    $family = Family::factory()->create([
        'family_card_no' => '6405010203040009',
        'rt' => 'RT 002',
    ]);

    $this->resident = Resident::factory()->married()->create([
        'family_id' => $family->id,
        'nik' => '6405012501900077',
        'name' => 'Ahmad Ridwan',
        'birth_place' => 'Biatan Ilir',
        'birth_date' => '1990-01-25',
        'gender' => 'L',
        'religion' => 'Islam',
        'occupation' => 'Petani/Perkebunan',
        'marital_status' => 'Kawin',
        'address' => 'Jalan Poros Biatan Ilir No. 12',
        'rt' => 'RT 002',
    ]);

    $this->citizen = User::factory()->create([
        'role' => Role::Citizen,
        'account_status' => AccountStatus::Active,
        'name' => 'Ahmad Ridwan',
        'nik' => $this->resident->nik,
        'resident_id' => $this->resident->id,
    ]);

    $this->skd = LetterType::query()->where('code', 'SK-DOM')->firstOrFail();
});

it('asks the applicant for nothing the register already holds', function () {
    // the domicile letter needs no extra questions: identity comes from the
    // register, so the only thing the citizen supplies is what it is for.
    expect($this->skd->fields()->count())->toBe(0);

    $this->actingAs($this->citizen)
        ->get("/submissions/new/{$this->skd->slug}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('submissions/Form')
            // the form shows who is applying, read from the account
            ->where('applicant.name', 'Ahmad Ridwan')
            ->where('type.fields', []));
});

it('lets a citizen file a domicile request with only a purpose', function () {
    $this->actingAs($this->citizen)
        ->post("/submissions/{$this->skd->slug}", [
            'purpose' => 'melengkapi berkas pendaftaran sekolah anak',
        ])
        ->assertRedirect();

    $submission = Submission::query()->where('applicant_id', $this->citizen->id)->firstOrFail();

    expect($submission->status)->toBe(SubmissionStatus::Draft)
        ->and($submission->resident_id)->toBe($this->resident->id);
});

it('shows the applicant a preview carrying their register data, unsigned', function () {
    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'resident_id' => $this->resident->id,
        'letter_type_id' => $this->skd->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'purpose' => 'melengkapi berkas pendaftaran sekolah anak',
    ]);

    $this->actingAs($this->citizen)
        ->get("/submissions/{$submission->ticket_no}/preview")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('letter/Print')
            ->where('draft', true)
            // no number, signature or qr before an official signs
            ->where('letter.letter_no', null)
            ->where('letter.signer_name', null)
            ->where('letter.qr', null)
            // but the body already carries the register data verbatim
            ->where('letter.body', fn (string $body) => str_contains($body, 'Ahmad Ridwan')
                && str_contains($body, '6405012501900077')
                && str_contains($body, 'Islam')
                && str_contains($body, 'Laki-laki')
                && str_contains($body, 'Kawin')
                && str_contains($body, 'Petani/Perkebunan')
                && str_contains($body, 'RT 002')));
});

it('forbids previewing somebody else request', function () {
    $other = User::factory()->create(['role' => Role::Citizen, 'account_status' => AccountStatus::Active]);
    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'letter_type_id' => $this->skd->id,
    ]);

    $this->actingAs($other)
        ->get("/submissions/{$submission->ticket_no}/preview")
        ->assertForbidden();
});

it('issues the letter with an e-surat number and lets the applicant download it', function () {
    $head = User::factory()->create([
        'role' => Role::Official,
        'official_position' => OfficialPosition::VillageHead,
        'name' => 'Abdul Hafid',
    ]);

    $submission = Submission::factory()->create([
        'applicant_id' => $this->citizen->id,
        'resident_id' => $this->resident->id,
        'letter_type_id' => $this->skd->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'purpose' => 'melengkapi berkas pendaftaran sekolah anak',
        'submitted_at' => now(),
    ]);

    $this->actingAs($head)
        ->post("/validation/{$submission->ticket_no}/approve", ['password' => 'password'])
        ->assertRedirect();

    $document = $submission->fresh()->document;

    expect($document)->not->toBeNull()
        ->and($document->letter_no)->toMatch('#^470/E-\d{3}/Pem-BI/K-BTN/[IVX]+/\d{4}$#');

    // the applicant can now open the signed letter to save/print it
    $this->actingAs($this->citizen)
        ->get("/submissions/{$submission->ticket_no}/letter")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('letter/Print')
            ->where('draft', false)
            ->where('letter.letter_no', $document->letter_no)
            ->where('letter.signer_name', 'Abdul Hafid'));
});
