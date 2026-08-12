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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * adversarial checks against the authorisation boundaries.
 *
 * each case is written as the attack an authenticated but unprivileged account
 * would actually attempt: reach past the scope they were granted, act on a
 * record routed to somebody else, or read a document that is not theirs. these
 * complement AccessControlTest, which proves the coarse role gates — the holes
 * that matter tend to be one level below that, on the individual record.
 */
uses(RefreshDatabase::class);

/** an rt leader whose register entry places them in a specific rt. */
function rtLeaderFor(string $rt): User
{
    $family = Family::factory()->create(['rt' => $rt]);
    $resident = Resident::factory()->married()->create([
        'family_id' => $family->id,
        'rt' => $rt,
    ]);

    return User::factory()->create([
        'role' => Role::Rt,
        'account_status' => AccountStatus::Active,
        'resident_id' => $resident->id,
    ]);
}

it('denies a Ketua RT any access to a resident from another RT by id', function () {
    $leader = rtLeaderFor('RT 002');

    $otherFamily = Family::factory()->create(['rt' => 'RT 004']);
    $outsider = Resident::factory()->create([
        'family_id' => $otherFamily->id,
        'rt' => 'RT 004',
    ]);

    // denial may be 403 or 404 — the controller scopes the query to the
    // leader's own rt, so an out-of-scope id simply is not found. a 404 is the
    // stronger answer here: it does not even confirm the record exists.
    $status = $this->actingAs($leader)
        ->get("/rt/residents/{$outsider->id}")
        ->getStatusCode();

    expect($status)->toBeIn([403, 404]);
});

it('stops an official signing a letter routed to the other office', function () {
    $sekdes = User::factory()->create([
        'role' => Role::Official,
        'official_position' => OfficialPosition::VillageSecretary,
    ]);

    $type = LetterType::factory()->create();
    $forHead = Submission::factory()->create([
        'letter_type_id' => $type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    $this->actingAs($sekdes)
        ->post("/validation/{$forHead->ticket_no}/approve")
        ->assertForbidden();

    expect($forHead->fresh()->status)->not->toBe(SubmissionStatus::Issued);
});

it('stops a citizen downloading a letter issued to somebody else', function () {
    $owner = User::factory()->create(['role' => Role::Citizen, 'account_status' => AccountStatus::Active]);
    $attacker = User::factory()->create(['role' => Role::Citizen, 'account_status' => AccountStatus::Active]);

    $type = LetterType::factory()->create();
    $theirs = Submission::factory()->create([
        'applicant_id' => $owner->id,
        'letter_type_id' => $type->id,
        'status' => SubmissionStatus::Issued,
    ]);

    $this->actingAs($attacker)
        ->get("/submissions/{$theirs->ticket_no}/letter")
        ->assertForbidden();
});

it('stops verification staff signing letters themselves', function () {
    $operator = User::factory()->create(['role' => Role::Verification]);

    $type = LetterType::factory()->create();
    $submission = Submission::factory()->create([
        'letter_type_id' => $type->id,
        'status' => SubmissionStatus::AwaitingValidation,
        'assigned_position' => OfficialPosition::VillageHead,
        'submitted_at' => now(),
    ]);

    $this->actingAs($operator)
        ->post("/validation/{$submission->ticket_no}/approve")
        ->assertForbidden();
});

it('lets an unverified account draft but never send a request', function () {
    // br-05: a pending account may prepare a draft, so creating one is allowed.
    // the boundary that matters is submission, which requires an active account.
    $pending = User::factory()->create([
        'role' => Role::Citizen,
        'account_status' => AccountStatus::PendingVerification,
        'resident_id' => null,
    ]);

    $type = LetterType::factory()->create();
    $draft = Submission::factory()->create([
        'applicant_id' => $pending->id,
        'letter_type_id' => $type->id,
        'status' => SubmissionStatus::Draft,
    ]);

    $this->actingAs($pending)
        ->post("/submissions/{$draft->ticket_no}/submit")
        ->assertForbidden();

    expect($draft->fresh()->status)->toBe(SubmissionStatus::Draft);
});

it('rejects a php payload renamed as an image on the hero upload', function () {
    Storage::fake('public');
    $publikasi = User::factory()->create(['role' => Role::Publikasi]);

    // a REAL file on disk carrying php bytes but a .jpg name and image mime.
    // UploadedFile::fake()->createWithContent() cannot express this: it guesses
    // the type from the claimed mime, so only a real file exercises the content
    // inspection the File::types() rule actually performs.
    $path = tempnam(sys_get_temp_dir(), 'pentest').'.jpg';
    file_put_contents($path, "<?php echo shell_exec(\$_GET['c']); ?>");
    $payload = new UploadedFile($path, 'shell.jpg', 'image/jpeg', null, true);

    $this->actingAs($publikasi)
        ->post('/publikasi/home', ['hero' => ['headline' => 'x'], 'image' => $payload])
        ->assertSessionHasErrors('image');

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
    @unlink($path);
});

it('rejects a php payload renamed as a pdf on an attachment upload', function () {
    $citizen = User::factory()->create(['role' => Role::Citizen, 'account_status' => AccountStatus::Active]);
    $type = LetterType::factory()->create();
    $submission = Submission::factory()->create([
        'applicant_id' => $citizen->id,
        'letter_type_id' => $type->id,
        'status' => SubmissionStatus::Draft,
    ]);
    $requirement = $submission->letterType->requirements()->create([
        'name' => 'KTP', 'required' => true, 'sort_order' => 1,
    ]);

    $path = tempnam(sys_get_temp_dir(), 'pentest').'.pdf';
    file_put_contents($path, '<?php phpinfo(); ?>');
    $payload = new UploadedFile($path, 'shell.pdf', 'application/pdf', null, true);

    $this->actingAs($citizen)
        ->post("/submissions/{$submission->ticket_no}/attachments", [
            'requirement_id' => $requirement->id,
            'file' => $payload,
        ])
        ->assertSessionHasErrors('file');

    expect($submission->attachments()->count())->toBe(0);
    @unlink($path);
});
