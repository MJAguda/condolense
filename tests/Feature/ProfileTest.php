<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use LazilyRefreshDatabase;

    // ── Access ────────────────────────────────────────────────────────────────

    public function test_profile_page_requires_authentication(): void
    {
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_profile(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile'))
            ->assertOk();
    }

    // ── Reddit OAuth ──────────────────────────────────────────────────────────

    public function test_reddit_redirect_requires_authentication(): void
    {
        $this->get(route('auth.reddit.redirect'))->assertRedirect(route('login'));
    }

    public function test_reddit_callback_rejects_invalid_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['reddit_oauth_state' => 'valid-state'])
            ->get(route('auth.reddit.callback', ['code' => 'abc', 'state' => 'wrong-state']))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('error');
    }

    public function test_reddit_callback_handles_denied_authorization(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['reddit_oauth_state' => 'state123'])
            ->get(route('auth.reddit.callback', ['error' => 'access_denied', 'state' => 'state123']))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('error');
    }

    public function test_reddit_disconnect_clears_tokens(): void
    {
        $user = User::factory()->create([
            'reddit_username' => 'mark123',
            'reddit_access_token' => 'token-abc',
            'reddit_refresh_token' => 'refresh-abc',
            'reddit_token_expires_at' => now()->addHour(),
        ]);

        $this->actingAs($user)
            ->post(route('auth.reddit.disconnect'))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNull($user->reddit_access_token);
        $this->assertNull($user->reddit_refresh_token);
        $this->assertNull($user->reddit_token_expires_at);
    }

    public function test_reddit_disconnect_requires_authentication(): void
    {
        $this->post(route('auth.reddit.disconnect'))->assertRedirect(route('login'));
    }

    // ── Telegram Auth ─────────────────────────────────────────────────────────

    public function test_telegram_callback_rejects_invalid_signature(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('auth.telegram.callback', [
                'id' => '123456',
                'first_name' => 'Mark',
                'auth_date' => time(),
                'hash' => 'invalid-hash',
            ]))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('error');
    }

    public function test_telegram_disconnect_clears_telegram_id(): void
    {
        $user = User::factory()->create([
            'telegram_id' => 123456789,
            'telegram_username' => 'markjayson',
        ]);

        $this->actingAs($user)
            ->post(route('auth.telegram.disconnect'))
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success');

        $this->assertNull($user->fresh()->telegram_id);
    }

    public function test_telegram_disconnect_requires_authentication(): void
    {
        $this->post(route('auth.telegram.disconnect'))->assertRedirect(route('login'));
    }
}
