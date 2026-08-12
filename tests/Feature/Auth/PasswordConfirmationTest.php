<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('password.confirm'));

        $response->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('auth/ConfirmPassword'),
        );
    }

    public function test_password_confirmation_requires_authentication()
    {
        $response = $this->get(route('password.confirm'));

        $response->assertRedirect(route('login'));
    }

    /**
     * the gate in front of role and credential changes has to actually open.
     *
     * this used to fail with a database error rather than a wrong-password
     * message: fortify confirms by looking the account up on the configured
     * username field, and here that field is a form input, not a column.
     */
    public function test_a_staff_password_can_be_confirmed()
    {
        $staff = User::factory()->superAdmin()->create();

        $this->actingAs($staff)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_a_citizen_password_can_be_confirmed()
    {
        // a citizen signs in by nik, which is encrypted and cannot be matched
        // with a plain where clause at all.
        $citizen = User::factory()->citizen()->create();

        $this->actingAs($citizen)
            ->post(route('password.confirm.store'), ['password' => 'password'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_a_wrong_password_is_not_confirmed()
    {
        $staff = User::factory()->superAdmin()->create();

        $this->actingAs($staff)
            ->post(route('password.confirm.store'), ['password' => 'bukan-kata-sandinya'])
            ->assertSessionHasErrors('password');
    }
}
