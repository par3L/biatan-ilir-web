<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\VillageOfficial;

/**
 * the editable leadership structure behind /structure (srs f-02.1, f-02.2).
 *
 * the structure is a tree with exactly one root, and the public page finds that
 * root by looking for the officer with no supervisor. every case below defends
 * that shape, because the ways it breaks are all invisible on the editing
 * screen and obvious on the public one.
 */
function official(array $attributes = []): VillageOfficial
{
    return VillageOfficial::create([
        'name' => 'Perangkat',
        'position' => 'Jabatan',
        'active' => true,
        'sort_order' => 0,
        ...$attributes,
    ]);
}

beforeEach(function (): void {
    $this->editor = User::factory()->publikasi()->create();
});

it('lets staff publikasi add an officer to the structure', function (): void {
    $this->actingAs($this->editor)
        ->post('/publikasi/officials', [
            'name' => 'Sudirman',
            'position' => 'Kepala Kampung',
            'supervisor_id' => '',
            'term' => '2022–2028',
            'active' => true,
            'sort_order' => 0,
        ])
        ->assertRedirect('/publikasi/officials');

    expect(VillageOfficial::query()->where('name', 'Sudirman')->exists())->toBeTrue();
});

it('lets the super administrator edit the structure too', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $head = official(['name' => 'Sudirman', 'position' => 'Kepala Kampung']);

    $this->actingAs($admin)
        ->post("/publikasi/officials/{$head->id}", [
            'name' => 'Sudirman S.Sos',
            'position' => 'Kepala Kampung',
            'supervisor_id' => '',
            'active' => true,
            'sort_order' => 0,
        ])
        ->assertRedirect();

    expect($head->fresh()->name)->toBe('Sudirman S.Sos');
});

it('keeps the structure closed to everybody else', function (): void {
    $citizen = User::factory()->citizen()->create();
    $operator = User::factory()->verification()->create();

    $this->actingAs($citizen)->get('/publikasi/officials')->assertForbidden();
    $this->actingAs($operator)->get('/publikasi/officials')->assertForbidden();
    $this->actingAs($operator)
        ->post('/publikasi/officials', ['name' => 'X', 'position' => 'Y'])
        ->assertForbidden();
});

it('refuses to let an officer supervise themselves', function (): void {
    $person = official();

    $this->actingAs($this->editor)
        ->post("/publikasi/officials/{$person->id}", [
            'name' => $person->name,
            'position' => $person->position,
            'supervisor_id' => $person->id,
            'active' => true,
            'sort_order' => 0,
        ])
        ->assertSessionHasErrors('supervisor_id');
});

it('refuses an edit that would close a loop in the structure', function (): void {
    // head → kaur → staf. pointing the head at the staf would make the tree a
    // ring, and the public page would then find no root at all.
    $head = official(['name' => 'Kepala']);
    $kaur = official(['name' => 'Kaur', 'supervisor_id' => $head->id]);
    $staf = official(['name' => 'Staf', 'supervisor_id' => $kaur->id]);

    $this->actingAs($this->editor)
        ->post("/publikasi/officials/{$head->id}", [
            'name' => $head->name,
            'position' => $head->position,
            'supervisor_id' => $staf->id,
            'active' => true,
            'sort_order' => 0,
        ])
        ->assertSessionHasErrors('supervisor_id');

    expect($head->fresh()->supervisor_id)->toBeNull();
});

it('re-parents subordinates instead of promoting them when an officer is removed', function (): void {
    $head = official(['name' => 'Kepala']);
    $kaur = official(['name' => 'Kaur', 'supervisor_id' => $head->id]);
    $staf = official(['name' => 'Staf', 'supervisor_id' => $kaur->id]);

    $this->actingAs($this->editor)
        ->delete("/publikasi/officials/{$kaur->id}")
        ->assertRedirect();

    // without this the foreign key would null the column out, and the public
    // page would show the staf as head of the village.
    expect($staf->fresh()->supervisor_id)->toBe($head->id)
        ->and(VillageOfficial::query()->whereKey($kaur->id)->exists())->toBeFalse();
});

it('hides an officer from the portal without deleting the record', function (): void {
    $person = official(['name' => 'Sedang Kosong']);

    $this->actingAs($this->editor)
        ->post("/publikasi/officials/{$person->id}/toggle")
        ->assertRedirect();

    expect($person->fresh()->active)->toBeFalse();

    $this->get('/structure')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('officials', fn ($officials) => collect($officials)
            ->doesntContain(fn (array $row): bool => $row['name'] === 'Sedang Kosong')));
});

it('saves a new display order in one pass', function (): void {
    $first = official(['name' => 'Satu', 'sort_order' => 0]);
    $second = official(['name' => 'Dua', 'sort_order' => 1]);

    $this->actingAs($this->editor)
        ->post('/publikasi/officials/order', ['order' => [$second->id, $first->id]])
        ->assertRedirect();

    expect($second->fresh()->sort_order)->toBe(0)
        ->and($first->fresh()->sort_order)->toBe(1);
});

it('shows the edited structure on the public page', function (): void {
    official(['name' => 'Sudirman', 'position' => 'Kepala Kampung', 'sort_order' => 0]);

    $this->get('/structure')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/Structure')
            ->where('officials.0.name', 'Sudirman'));
});
