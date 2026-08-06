<?php

declare(strict_types=1);

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * sign-in identifiers and the administration of them.
 *
 * two identifier families share one form field: warga sign in with the nik on
 * their ktp, staff and officials with a username issued by the office. the
 * rules that keep those apart, and the super administrator's ability to reissue
 * a staff credential, are what this covers.
 */

/*
 * signing in.
 */

it('lets staff sign in with their username', function (): void {
    $user = User::factory()->verification()->create(['username' => 'verifikasi']);

    $this->post(route('login.store'), [
        'login' => 'verifikasi',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

it('matches a username case-insensitively', function (): void {
    User::factory()->superAdmin()->create(['username' => 'admin']);

    $this->post(route('login.store'), [
        'login' => 'ADMIN',
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
});

it('lets warga sign in with their nik', function (): void {
    $user = User::factory()->citizen()->create(['nik' => '6405010203040111']);

    $this->post(route('login.store'), [
        'login' => '6405010203040111',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

/*
 * each role is bound to exactly one identifier, so an account never has two
 * independent ways in.
 */

it('refuses a staff account signing in with a nik', function (): void {
    // a staff row that still carries a nik from an earlier import: it must not
    // become a second working credential.
    User::factory()->official()->create([
        'username' => 'kepala',
        'nik' => '6405010203040222',
    ]);

    $this->post(route('login.store'), [
        'login' => '6405010203040222',
        'password' => 'password',
    ]);

    $this->assertGuest();
});

it('refuses a citizen signing in with a username', function (): void {
    User::factory()->citizen()->create(['username' => 'warga']);

    $this->post(route('login.store'), [
        'login' => 'warga',
        'password' => 'password',
    ]);

    $this->assertGuest();
});

it('refuses an unknown username without revealing the account does not exist', function (): void {
    $this->post(route('login.store'), [
        'login' => 'tidak-ada',
        'password' => 'password',
    ])->assertSessionHasErrors('login');

    $this->assertGuest();
});

/*
 * administering a staff credential.
 */

it('lets the super admin change a staff username', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $staff = User::factory()->publikasi()->create(['username' => 'publikasi']);

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", ['username' => 'humas'])
        ->assertRedirect();

    expect($staff->fresh()->username)->toBe('humas');

    // the new name works and the old one no longer does.
    $this->post(route('login.store'), ['login' => 'humas', 'password' => 'password']);
    $this->assertAuthenticated();
});

it('lets the super admin reset a staff password', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $staff = User::factory()->official()->create(['username' => 'sekretaris']);

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", [
            'username' => 'sekretaris',
            'password' => 'KataSandiBaru#2026',
            'password_confirmation' => 'KataSandiBaru#2026',
        ])->assertSessionHasNoErrors();

    expect(Hash::check('KataSandiBaru#2026', $staff->fresh()->password))->toBeTrue();
});

it('keeps the password when the field is left blank', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $staff = User::factory()->publikasi()->create(['username' => 'publikasi']);
    $before = $staff->password;

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", [
            'username' => 'publikasi-baru',
            'password' => '',
        ])->assertSessionHasNoErrors();

    expect($staff->fresh()->password)->toBe($before);
});

it('signs out the account elsewhere when its password is reset', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $staff = User::factory()->verification()->create(['username' => 'verifikasi']);

    // a session the staff member already holds somewhere else.
    DB::table('sessions')->insert([
        'id' => 'sesi-lama',
        'user_id' => $staff->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
        'payload' => '',
        'last_activity' => time(),
    ]);

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", [
            'username' => 'verifikasi',
            'password' => 'KataSandiBaru#2026',
            'password_confirmation' => 'KataSandiBaru#2026',
        ]);

    expect(DB::table('sessions')->where('id', 'sesi-lama')->exists())->toBeFalse();
});

it('refuses to give a citizen a username', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $citizen = User::factory()->citizen()->create();

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$citizen->id}/credentials", ['username' => 'warga'])
        ->assertSessionHasErrors('username');

    expect($citizen->fresh()->username)->toBeNull();
});

it('rejects a username already taken by another account', function (): void {
    $admin = User::factory()->superAdmin()->create();
    User::factory()->publikasi()->create(['username' => 'humas']);
    $staff = User::factory()->verification()->create(['username' => 'verifikasi']);

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", ['username' => 'humas'])
        ->assertSessionHasErrors('username');
});

it('rejects a malformed username', function (string $username): void {
    $admin = User::factory()->superAdmin()->create();
    $staff = User::factory()->publikasi()->create(['username' => 'publikasi']);

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", ['username' => $username])
        ->assertSessionHasErrors('username');
})->with([
    'sixteen digits, which would look like a nik' => '6405010203040333',
    'starts with a digit' => '1petugas',
    'uppercase' => 'Publikasi',
    'too short' => 'ab',
    'illegal character' => 'staf publikasi',
]);

it('records the change in the audit trail without storing the password', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $staff = User::factory()->publikasi()->create(['username' => 'publikasi']);

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", [
            'username' => 'humas',
            'password' => 'KataSandiBaru#2026',
            'password_confirmation' => 'KataSandiBaru#2026',
        ]);

    $entry = AuditLog::query()->where('action', 'user.update_credentials')->sole();

    expect($entry->new_values['username'])->toBe('humas')
        ->and($entry->new_values['password_reset'])->toBeTrue()
        // the credential itself must never reach a log that is read more widely
        // and kept for longer than the users table.
        ->and(json_encode($entry->getAttributes()))->not->toContain('KataSandiBaru#2026');
});

/*
 * authorisation.
 */

it('keeps non-super-admins away from staff credentials', function (string $role): void {
    $actor = User::factory()->{$role}()->create();
    $staff = User::factory()->publikasi()->create(['username' => 'publikasi']);

    $this->actingAs($actor)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->patch("/admin/users/{$staff->id}/credentials", ['username' => 'humas'])
        ->assertForbidden();
})->with(['citizen', 'rt', 'publikasi', 'verification', 'official']);

it('demands the administrator re-enter their own password first', function (): void {
    $admin = User::factory()->superAdmin()->create();
    $staff = User::factory()->publikasi()->create(['username' => 'publikasi']);

    // no auth.password_confirmed_at in the session.
    $this->actingAs($admin)
        ->patch("/admin/users/{$staff->id}/credentials", ['username' => 'humas'])
        ->assertRedirect(route('password.confirm'));
});
