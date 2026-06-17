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
}
