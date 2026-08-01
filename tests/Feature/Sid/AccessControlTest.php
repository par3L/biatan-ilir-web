<?php

declare(strict_types=1);

use App\Models\User;

/**
 * Role-based access control (SRS §3.1). Each staff area must refuse the roles
 * the access matrix excludes, and citizen-side roles must not reach staff
 * screens.
 */
beforeEach(function (): void {
    $this->citizen = User::factory()->citizen()->create();
    $this->rt = User::factory()->rt()->create();
    $this->publikasi = User::factory()->publikasi()->create();
    $this->verification = User::factory()->verification()->create();
    $this->official = User::factory()->official()->create();
    $this->superAdmin = User::factory()->superAdmin()->create();
});

it('keeps guests out of the citizen and staff areas', function (string $url): void {
    $this->get($url)->assertRedirect(route('login'));
})->with(['/dashboard', '/submissions', '/staff/queue', '/validation', '/admin/users', '/publikasi/content', '/rt/residents']);

it('forbids a citizen from the verification queue', function (): void {
    $this->actingAs($this->citizen)->get('/staff/queue')->assertForbidden();
});

it('forbids verification staff from the signing desk', function (): void {
    // Only a signing official may reach the desk — separation of duties (§3.1).
    $this->actingAs($this->verification)->get('/validation')->assertForbidden();
});

it('forbids anyone but the super administrator from user administration', function (): void {
    $this->actingAs($this->official)->get('/admin/users')->assertForbidden();
    $this->actingAs($this->verification)->get('/admin/users')->assertForbidden();
    $this->actingAs($this->superAdmin)->get('/admin/users')->assertOk();
});

it('lets verification staff open the queue but not the content CMS', function (): void {
    $this->actingAs($this->verification)->get('/staff/queue')->assertOk();
    $this->actingAs($this->verification)->get('/publikasi/content')->assertForbidden();
});

it('lets an official open the signing desk', function (): void {
    $this->actingAs($this->official)->get('/validation')->assertOk();
});

it('confines Staff Publikasi to content, away from submissions and the register', function (): void {
    $this->actingAs($this->publikasi)->get('/publikasi/content')->assertOk();
    $this->actingAs($this->publikasi)->get('/publikasi/profile')->assertOk();
    $this->actingAs($this->publikasi)->get('/staff/queue')->assertForbidden();
    $this->actingAs($this->publikasi)->get('/staff/residents')->assertForbidden();
});

it('gives a Ketua RT their scoped resident view but not the full register', function (): void {
    $this->actingAs($this->rt)->get('/rt/residents')->assertOk();
    $this->actingAs($this->rt)->get('/staff/residents')->assertForbidden();
    // A plain citizen has no RT view.
    $this->actingAs($this->citizen)->get('/rt/residents')->assertForbidden();
});

it('lets an official read the audit trail but forbids verification staff', function (): void {
    $this->actingAs($this->official)->get('/admin/audit')->assertOk();
    $this->actingAs($this->verification)->get('/admin/audit')->assertForbidden();
});
