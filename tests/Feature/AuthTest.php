<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use LazilyRefreshDatabase;

    // ── Registration ─────────────────────────────────────────────────────────

    public function test_register_page_is_accessible_to_guests(): void
    {
        $this->get(route('register'))->assertOk();
    }

    public function test_user_can_register_with_valid_data(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Mark Aguda',
            'email' => 'mark@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertModelExists(User::where('email', 'mark@example.com')->first());
        $this->assertAuthenticated();
    }

    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'mark@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Mark Aguda',
            'email' => 'mark@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_registration_fails_when_passwords_do_not_match(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Mark Aguda',
            'email' => 'mark@example.com',
            'password' => 'password123',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
    }

    // ── Login ─────────────────────────────────────────────────────────────────

    public function test_login_page_is_accessible_to_guests(): void
    {
        $this->get(route('login'))->assertOk();
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_fails_with_unknown_email(): void
    {
        $this->post(route('login.store'), [
            'email' => 'nobody@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    // ── Facebook Login ────────────────────────────────────────────────────────

    public function test_facebook_login_redirect_is_accessible_to_guests(): void
    {
        $this->get(route('auth.facebook.login'))->assertRedirect();
    }

    public function test_facebook_login_callback_rejects_invalid_state(): void
    {
        $this->withSession(['facebook_login_state' => 'valid-state'])
            ->get(route('auth.facebook.login.callback', ['code' => 'abc', 'state' => 'wrong-state']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_facebook_login_callback_handles_denied_authorization(): void
    {
        $this->withSession(['facebook_login_state' => 'state123'])
            ->get(route('auth.facebook.login.callback', ['error' => 'access_denied', 'state' => 'state123']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    // ── Guest redirects ───────────────────────────────────────────────────────

    public function test_guests_are_redirected_from_leads(): void
    {
        $this->get(route('leads'))->assertRedirect(route('login'));
    }

    public function test_guests_are_redirected_from_profile(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_are_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect();
    }

    public function test_authenticated_users_are_redirected_away_from_register(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect();
    }
}
