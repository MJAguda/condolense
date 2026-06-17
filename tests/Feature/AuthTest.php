<?php

use App\Models\User;

// ── Registration ──────────────────────────────────────────────────────────────

test('register page is accessible to guests', fn () => $this->get(route('register'))->assertOk());

test('user can register with valid data', function () {
    $this->post(route('register.store'), [
        'name' => 'Mark Aguda',
        'email' => 'mark@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('dashboard'));

    expect(User::where('email', 'mark@example.com')->first())->not->toBeNull();
    $this->assertAuthenticated();
});

test('registration fails with duplicate email', function () {
    User::factory()->create(['email' => 'mark@example.com']);

    $this->post(route('register.store'), [
        'name' => 'Mark Aguda',
        'email' => 'mark@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('email');
});

test('registration fails when passwords do not match', function () {
    $this->post(route('register.store'), [
        'name' => 'Mark Aguda',
        'email' => 'mark@example.com',
        'password' => 'password123',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');
});

// ── Login ─────────────────────────────────────────────────────────────────────

test('login page is accessible to guests', fn () => $this->get(route('login'))->assertOk());

test('user can login with correct credentials', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('login fails with wrong password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login fails with unknown email', function () {
    $this->post(route('login.store'), [
        'email' => 'nobody@example.com',
        'password' => 'password',
    ])->assertSessionHasErrors('email');
});

// ── Logout ────────────────────────────────────────────────────────────────────

test('authenticated user can logout', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

// ── Facebook Login ────────────────────────────────────────────────────────────

test('facebook login redirect is accessible to guests', fn () => $this->get(route('auth.facebook.login'))->assertRedirect());

test('facebook login callback rejects invalid state', function () {
    $this->withSession(['facebook_login_state' => 'valid-state'])
        ->get(route('auth.facebook.login.callback', ['code' => 'abc', 'state' => 'wrong-state']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});

test('facebook login callback handles denied authorization', function () {
    $this->withSession(['facebook_login_state' => 'state123'])
        ->get(route('auth.facebook.login.callback', ['error' => 'access_denied', 'state' => 'state123']))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error');
});

// ── Guest redirects ───────────────────────────────────────────────────────────

test('guests are redirected from leads', fn () => $this->get(route('leads'))->assertRedirect(route('login')));
test('guests are redirected from profile', fn () => $this->get(route('profile'))->assertRedirect(route('login')));

test('authenticated users are redirected away from login', fn () => $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect()
);

test('authenticated users are redirected away from register', fn () => $this->actingAs(User::factory()->create())->get(route('register'))->assertRedirect()
);
