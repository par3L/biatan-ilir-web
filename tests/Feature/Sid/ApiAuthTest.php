<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * Token issuance and identity for the citizen API (SRS §6.4).
 */
it('issues a token to a citizen with valid credentials', function (): void {
    $citizen = User::factory()->citizen()->create([
        'email' => 'warga.api@biatanilir.desa.id',
    ]);

    $this->postJson('/api/v1/auth/token', [
        'email' => $citizen->email,
        'password' => 'password',
        'device_name' => 'ponsel-uji',
    ])
        ->assertCreated()
        ->assertJsonStructure(['token', 'token_type', 'user' => ['id', 'name', 'role']])
        ->assertJsonPath('user.role', 'citizen');

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $citizen->id,
        'name' => 'ponsel-uji',
    ]);
});

it('refuses a wrong password with a generic error', function (): void {
    $citizen = User::factory()->citizen()->create();

    $this->postJson('/api/v1/auth/token', [
        'email' => $citizen->email,
        'password' => 'salah-total',
        'device_name' => 'ponsel-uji',
    ])->assertStatus(422)->assertJsonValidationErrors('email');
});

it('refuses a non-citizen account a token', function (): void {
    // Staff work through the web dashboard; the API is citizen-only.
    $operator = User::factory()->verification()->create();

    $this->postJson('/api/v1/auth/token', [
        'email' => $operator->email,
        'password' => 'password',
        'device_name' => 'ponsel-uji',
    ])->assertStatus(422)->assertJsonValidationErrors('email');
});

it('rejects an unauthenticated call to a protected endpoint', function (): void {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->getJson('/api/v1/submissions')->assertUnauthorized();
});

it('returns the authenticated citizen profile with a masked NIK', function (): void {
    $citizen = User::factory()->citizen()->create();

    Sanctum::actingAs($citizen);

    $response = $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $citizen->id)
        ->assertJsonPath('data.role', 'citizen');

    // The real NIK is never returned in full.
    expect($response->json('data.nik_masked'))->not->toBe($citizen->nik);
});

it('revokes the current token on logout', function (): void {
    $citizen = User::factory()->citizen()->create();
    $token = $citizen->createToken('ponsel-uji')->plainTextToken;

    $this->withToken($token)->deleteJson('/api/v1/auth/token')->assertOk();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});
