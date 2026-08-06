<?php

declare(strict_types=1);

use App\Models\Attachment;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use App\Support\PersonalData;
use Illuminate\Support\Facades\DB;

/**
 * confidential-data handling (srs nf-09, f-06.10, br-05).
 */
it('stores the NIK encrypted but keeps it searchable through the blind index', function (): void {
    $resident = Resident::factory()->create(['nik' => '6405010203040001']);

    // the raw column is ciphertext, not the number.
    $raw = DB::table('residents')->where('id', $resident->id)->value('nik');
    expect($raw)->not->toContain('6405010203040001');

    // exact-match lookup still works, ignoring formatting.
    expect(Resident::query()->nik('6405 0102 0304 0001')->value('id'))->toBe($resident->id)
        ->and($resident->fresh()->nik)->toBe('6405010203040001');
});

it('masks the middle digits of a NIK for list views', function (): void {
    expect(PersonalData::maskNik('6405010203040001'))->toBe('6405••••••••0001');
});

it('masks a name for the public verification page', function (): void {
    expect(PersonalData::maskName('Ahmad Ridwan'))
        ->not->toBe('Ahmad Ridwan')
        ->toStartWith('Ah');
});

it('refuses a duplicate NIK registration (one NIK, one account)', function (): void {
    User::factory()->citizen()->create(['nik' => '6405019999990001']);

    $this->post(route('register.store'), [
        'name' => 'Pendaftar Kedua',
        'email' => 'kedua@contoh.id',
        'password' => 'password',
        'password_confirmation' => 'password',
        'nik' => '6405019999990001',
        'phone' => '081234567890',
        'consent' => true,
    ])->assertSessionHasErrors('nik');
});

it('streams an attachment only to its owner or staff', function (): void {
    $owner = User::factory()->citizen()->create();
    $intruder = User::factory()->citizen()->create();
    $operator = User::factory()->verification()->create();

    $submission = Submission::factory()->create([
        'applicant_id' => $owner->id,
        'resident_id' => $owner->resident_id,
    ]);

    $attachment = Attachment::create([
        'submission_id' => $submission->id,
        'original_name' => 'ktp.jpg',
        'path' => 'attachments/sample.jpg',
        'disk' => 'local',
        'mime_type' => 'image/jpeg',
        'size' => 1024,
    ]);

    // another citizen must not read someone else's identity document.
    $this->actingAs($intruder)->get("/attachments/{$attachment->id}")->assertForbidden();

    // the owner and staff are authorised (404 here only because the demo file
    // does not exist on disk — the policy check has already passed).
    $this->actingAs($owner)->get("/attachments/{$attachment->id}")->assertNotFound();
    $this->actingAs($operator)->get("/attachments/{$attachment->id}")->assertNotFound();
});
