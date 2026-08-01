<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register()
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'nik' => '6405010203040567',
            'phone' => '081234567890',
            'consent' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        // A new citizen account starts pending operator verification (F-03.3).
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'account_status' => AccountStatus::PendingVerification->value,
        ]);
    }
}
