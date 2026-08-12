<?php

declare(strict_types=1);

use App\Enums\SubmissionStatus;
use App\Models\IssuedDocument;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Database\Seeders\VillageSettingsSeeder;

/**
 * the public (unauthenticated) surface of the json api (srs §6.4).
 */
beforeEach(function (): void {
    $this->seed([VillageSettingsSeeder::class, LetterTypeSeeder::class]);
});

it('serves the OpenAPI document and the docs page', function (): void {
    $this->getJson('/api/openapi.json')
        ->assertOk()
        ->assertJsonPath('openapi', '3.1.0')
        ->assertJsonPath('info.title', 'API Kampung Biatan Ilir');

    $this->get('/api/docs')->assertOk();
});

it('lists the service catalogue with fee labels', function (): void {
    $this->getJson('/api/v1/services')
        ->assertOk()
        ->assertJsonStructure(['data' => [['code', 'slug', 'name', 'fee', 'fee_label', 'estimated_days']]]);
});

it('returns a service detail with its requirements', function (): void {
    // the domicile letter asks no extra questions — every value it states is
    // already in the register — so it is the case that proves `fields` may be
    // empty while `requirements` still lists the documents to attach.
    $type = LetterType::where('code', 'SK-DOM')->firstOrFail();

    $this->getJson("/api/v1/services/{$type->slug}")
        ->assertOk()
        ->assertJsonPath('data.code', 'SK-DOM')
        ->assertJsonPath('data.fields', [])
        ->assertJsonStructure(['data' => ['requirements' => [['id', 'name', 'required']]]]);
});

it('returns a service detail with its form fields when it has any', function (): void {
    // the business letter does need answers the register cannot supply.
    $type = LetterType::where('code', 'SK-USA')->firstOrFail();

    $this->getJson("/api/v1/services/{$type->slug}")
        ->assertOk()
        ->assertJsonStructure(['data' => ['fields' => [['key', 'label']]]]);
});

it('exposes statistics, officials and the village profile', function (): void {
    $this->getJson('/api/v1/statistics')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/officials')->assertOk()->assertJsonStructure(['data']);
    $this->getJson('/api/v1/village')
        ->assertOk()
        ->assertJsonStructure(['data' => ['identity', 'profile', 'location']]);
});

it('paginates published content by type', function (): void {
    $this->getJson('/api/v1/content/news')
        ->assertOk()
        ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);
});

it('rejects an unknown content type with 404', function (): void {
    $this->getJson('/api/v1/content/nonsense')->assertNotFound();
});

it('verifies a genuine letter through its QR token without leaking the full name', function (): void {
    $citizen = User::factory()->citizen()->create(['name' => 'Ahmad Ridwan']);
    $type = LetterType::where('code', 'SK-DOM')->firstOrFail();

    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'resident_id' => $citizen->resident_id,
        'letter_type_id' => $type->id,
        'status' => SubmissionStatus::Issued,
    ]);

    $document = IssuedDocument::create([
        'submission_id' => $submission->id,
        'letter_no' => '470/001/BI/VII/2026',
        'classification_code' => '470',
        'year' => 2026,
        'sequence' => 1,
        'letter_body' => 'Isi surat contoh.',
        'document_hash' => str_repeat('a', 64),
        'qr_token' => 'token-uji-api',
        'signer_name' => 'Sudirman',
        'signer_position' => 'Kepala Kampung Biatan Ilir',
        'issued_date' => now(),
        'valid_until' => now()->addMonths(6),
    ]);

    $this->getJson("/api/v1/verify/{$document->qr_token}")
        ->assertOk()
        ->assertJsonPath('data.letter_no', '470/001/BI/VII/2026')
        ->assertJsonPath('data.valid', true)
        ->assertJsonPath('data.status', 'Berlaku')
        ->assertJsonMissingPath('data.qr_token');

    // the full applicant name must not appear anywhere in the response.
    $this->getJson("/api/v1/verify/{$document->qr_token}")
        ->assertDontSee('Ahmad Ridwan');
});

it('reports an unknown QR token as not found rather than erroring', function (): void {
    $this->getJson('/api/v1/verify/token-tidak-ada')
        ->assertNotFound()
        ->assertJsonPath('valid', false);
});
