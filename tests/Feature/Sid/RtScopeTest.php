<?php

declare(strict_types=1);

use App\Enums\Role;
use App\Models\Resident;
use App\Models\User;

/**
 * The Ketua RT scope (SRS §3.1). A leader sees only their own RT, and the RT
 * role is granted through the accounts screen.
 */
it('shows a Ketua RT only the residents of their own RT', function (): void {
    $leader = User::factory()->rt('RT 05', 'Dusun Sido Mulyo')->create();

    $inScope = Resident::factory()->create(['rt' => 'RT 05', 'hamlet' => 'Dusun Sido Mulyo']);
    $outScope = Resident::factory()->create(['rt' => 'RT 09', 'hamlet' => 'Dusun Muara Baru']);

    $this->actingAs($leader)
        ->get('/rt/residents')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('rt/Residents')
            ->where('ready', true)
            // The leader's own record plus the one in-scope resident.
            ->where('summary.residents', 2));

    // A resident in another RT is invisible — 404, not 403, so the existence of
    // out-of-scope records is not revealed.
    $this->actingAs($leader)->get("/rt/residents/{$outScope->id}")->assertNotFound();
    $this->actingAs($leader)->get("/rt/residents/{$inScope->id}")->assertOk();
});

it('shows a clear notice when the leader has no RT scope', function (): void {
    // An RT account not linked to a register entry has no scope to show.
    $leader = User::factory()->create(['role' => Role::Rt]);

    $this->actingAs($leader)
        ->get('/rt/residents')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('rt/Residents')->where('ready', false));
});

it('lets verification staff appoint and dismiss a Ketua RT', function (): void {
    $staff = User::factory()->verification()->create();
    $citizen = User::factory()->citizen()->create();
    $citizen->resident?->forceFill(['rt' => 'RT 03', 'hamlet' => 'Dusun Ilir Jaya'])->save();

    $this->actingAs($staff)->post("/staff/accounts/{$citizen->id}/rt-role")->assertRedirect();
    expect($citizen->fresh()->role)->toBe(Role::Rt);

    $this->actingAs($staff)->post("/staff/accounts/{$citizen->id}/rt-role")->assertRedirect();
    expect($citizen->fresh()->role)->toBe(Role::Citizen);
});

it('refuses to appoint a Ketua RT with no RT on their register entry', function (): void {
    $staff = User::factory()->official()->create();
    // Plain factory: a citizen account with no linked resident.
    $citizen = User::factory()->create();

    $this->actingAs($staff)
        ->post("/staff/accounts/{$citizen->id}/rt-role")
        ->assertSessionHasErrors('rt');

    expect($citizen->fresh()->role)->toBe(Role::Citizen);
});

it('forbids a plain citizen from appointing a Ketua RT', function (): void {
    $citizen = User::factory()->citizen()->create();
    $target = User::factory()->citizen()->create();

    // Not in the staff route group at all.
    $this->actingAs($citizen)
        ->post("/staff/accounts/{$target->id}/rt-role")
        ->assertForbidden();
});
