<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * the escalation paths a hostile account would actually try.
 *
 * `role` and `account_status` are mass-assignable on the user model — they have
 * to be, because staff screens legitimately set them — so the protection lives
 * in what each form request is willing to validate. these tests pin that down,
 * because a single extra key in a rules array would silently open it.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->citizen = User::factory()->create([
        'role' => Role::Citizen,
        'account_status' => AccountStatus::Active,
    ]);
});

it('ignores role and account_status smuggled into a profile update', function () {
    $this->actingAs($this->citizen)
        ->patch('/settings/profile', [
            'name' => 'Nama Baru',
            'email' => 'baru@contoh.test',
            'role' => Role::SuperAdmin->value,
            'account_status' => AccountStatus::Active->value,
            'username' => 'penyusup',
            'nik' => '9999999999999999',
        ]);

    $this->citizen->refresh();

    expect($this->citizen->role)->toBe(Role::Citizen)
        ->and($this->citizen->username)->toBeNull()
        ->and($this->citizen->name)->toBe('Nama Baru');
});

it('forbids a citizen from promoting anyone through the admin endpoint', function () {
    $victim = User::factory()->create(['role' => Role::Citizen]);

    $this->actingAs($this->citizen)
        ->patch("/admin/users/{$victim->id}", ['role' => Role::SuperAdmin->value])
        ->assertForbidden();

    expect($victim->fresh()->role)->toBe(Role::Citizen);
});

it('forbids reading another citizen submission by guessing its ticket', function () {
    $other = User::factory()->create([
        'role' => Role::Citizen,
        'account_status' => AccountStatus::Active,
    ]);

    $type = LetterType::factory()->create();
    $theirs = Submission::factory()->create([
        'applicant_id' => $other->id,
        'letter_type_id' => $type->id,
    ]);

    $this->actingAs($this->citizen)
        ->get("/submissions/{$theirs->ticket_no}")
        ->assertForbidden();
});

it('forbids cancelling another citizen submission', function () {
    $other = User::factory()->create([
        'role' => Role::Citizen,
        'account_status' => AccountStatus::Active,
    ]);

    $type = LetterType::factory()->create();
    $theirs = Submission::factory()->create([
        'applicant_id' => $other->id,
        'letter_type_id' => $type->id,
    ]);

    $this->actingAs($this->citizen)
        ->post("/submissions/{$theirs->ticket_no}/cancel")
        ->assertForbidden();
});
