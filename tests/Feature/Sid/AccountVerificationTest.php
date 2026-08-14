<?php

declare(strict_types=1);

use App\Enums\AccountStatus;
use App\Models\Resident;
use App\Models\User;

/**
 * verifying a citizen account against the population register (srs br-05).
 *
 * the flow has two endings and both had gone untested. matching succeeds and
 * the account goes active; matching fails and the operator gets a reason. the
 * second one was reaching the browser as an empty page refresh, because the
 * screen rendered no errors at all — so these cases pin the refusal itself, not
 * only the happy path.
 */
beforeEach(function (): void {
    $this->operator = User::factory()->verification()->create();
});

it('activates a pending account whose nik is in the register', function (): void {
    $resident = Resident::factory()->create(['nik' => '6405014403959001']);

    $pending = User::factory()->pendingVerification()->create([
        'nik' => $resident->nik,
    ]);

    $this->actingAs($this->operator)
        ->post("/staff/accounts/{$pending->id}/verify")
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $pending->refresh();

    expect($pending->account_status)->toBe(AccountStatus::Active)
        // the link the operator's action creates: account to register entry.
        ->and($pending->resident_id)->toBe($resident->id)
        ->and($pending->verified_by)->toBe($this->operator->id)
        ->and($pending->verified_at)->not->toBeNull();
});

it('refuses, with a reason, when the nik is not in the register', function (): void {
    $pending = User::factory()->pendingVerification()->create([
        'nik' => '6405014403959002',
    ]);

    $this->actingAs($this->operator)
        ->post("/staff/accounts/{$pending->id}/verify")
        ->assertRedirect()
        // the message is the whole point: without it the operator sees a page
        // refresh and an account that is still pending.
        ->assertSessionHasErrors('account');

    expect($pending->fresh()->account_status)->toBe(AccountStatus::PendingVerification);
});

it('carries the refusal into the page props so the screen can show it', function (): void {
    $pending = User::factory()->pendingVerification()->create([
        'nik' => '6405014403959003',
    ]);

    $this->actingAs($this->operator)
        ->post("/staff/accounts/{$pending->id}/verify");

    $this->actingAs($this->operator)
        ->get('/staff/accounts')
        ->assertInertia(fn ($page) => $page
            ->component('staff/Accounts')
            ->where('errors.account', fn (string $m) => str_contains($m, 'tidak ditemukan')));
});

it('logs the verification on the audit trail', function (): void {
    $resident = Resident::factory()->create(['nik' => '6405014403959004']);

    $pending = User::factory()->pendingVerification()->create([
        'nik' => $resident->nik,
    ]);

    $this->actingAs($this->operator)->post("/staff/accounts/{$pending->id}/verify");

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'account.verify',
        'entity_id' => $pending->id,
    ]);
});

it('keeps account verification away from roles that may not do it', function (): void {
    $pending = User::factory()->pendingVerification()->create();

    foreach ([User::factory()->citizen(), User::factory()->publikasi()] as $factory) {
        $this->actingAs($factory->create())
            ->post("/staff/accounts/{$pending->id}/verify")
            ->assertForbidden();
    }

    expect($pending->fresh()->account_status)->toBe(AccountStatus::PendingVerification);
});
