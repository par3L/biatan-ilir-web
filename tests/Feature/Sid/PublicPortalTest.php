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
 * public portal and letter verification (srs m-01, f-04.13).
 */
beforeEach(function (): void {
    $this->seed([VillageSettingsSeeder::class, LetterTypeSeeder::class]);
});

it('serves the public portal pages without a login', function (string $url): void {
    $this->get($url)->assertOk();
})->with(['/', '/profile', '/location', '/structure', '/products', '/tourism', '/news', '/services']);

it('shows a service detail with its requirements and cost', function (): void {
    $type = LetterType::where('code', 'SK-DOM')->firstOrFail();

    $this->get("/services/{$type->slug}")->assertOk();
});

it('confirms a genuine letter through its QR token without leaking full data', function (): void {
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
        'qr_token' => 'token-uji-verifikasi',
        'signer_name' => 'Sudirman',
        'signer_position' => 'Kepala Kampung Biatan Ilir',
        'issued_date' => now(),
        'valid_until' => now()->addMonths(6),
    ]);

    $this->get("/verify/{$document->qr_token}")
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('verify/Result')
            ->where('result.letter_no', '470/001/BI/VII/2026')
            ->where('result.valid', true)
            // the full name is masked on the public verification page.
            ->whereNot('result.on_behalf_of', 'Ahmad Ridwan'));
});

it('reports an unknown QR token as not found rather than erroring', function (): void {
    $this->get('/verify/token-yang-tidak-ada')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('verify/Result')->where('result', null));
});
