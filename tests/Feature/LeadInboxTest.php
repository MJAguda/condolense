<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LeadInboxTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    // ── Access ────────────────────────────────────────────────────────────────

    public function test_lead_inbox_requires_authentication(): void
    {
        $this->get(route('leads'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_lead_inbox(): void
    {
        $this->actingAs($this->user)
            ->get(route('leads'))
            ->assertOk();
    }

    // ── Unread count ──────────────────────────────────────────────────────────

    public function test_unread_count_returns_zero_when_no_buyer_posts(): void
    {
        $this->getJson(route('leads.unread-count'))
            ->assertOk()
            ->assertJson(['count' => 0]);
    }

    public function test_unread_count_only_counts_unread_buyer_posts(): void
    {
        Post::factory()->buyer()->unread()->count(3)->create();
        Post::factory()->buyer()->read()->count(2)->create();
        Post::factory()->seller()->unread()->create();

        $this->getJson(route('leads.unread-count'))
            ->assertOk()
            ->assertJson(['count' => 3]);
    }

    public function test_unread_count_is_publicly_accessible(): void
    {
        $this->getJson(route('leads.unread-count'))->assertOk();
    }

    // ── Mark as read ──────────────────────────────────────────────────────────

    public function test_read_endpoint_marks_post_as_read(): void
    {
        $post = Post::factory()->buyer()->unread()->create();

        $this->actingAs($this->user)
            ->getJson(route('leads.read', $post))
            ->assertOk()
            ->assertJsonStructure(['count']);

        $this->assertNotNull($post->fresh()->read_at);
    }

    public function test_read_endpoint_returns_updated_unread_count(): void
    {
        Post::factory()->buyer()->unread()->count(3)->create();
        $post = Post::factory()->buyer()->unread()->create();

        $this->actingAs($this->user)
            ->getJson(route('leads.read', $post))
            ->assertJson(['count' => 3]);
    }

    public function test_read_endpoint_requires_authentication(): void
    {
        $post = Post::factory()->buyer()->create();

        $this->get(route('leads.read', $post))->assertRedirect(route('login'));
    }

    // ── Post factory states ───────────────────────────────────────────────────

    public function test_buyer_posts_are_created_with_correct_signal(): void
    {
        $post = Post::factory()->buyer()->create();
        $this->assertSame('buyer', $post->ai_signal);
        $this->assertTrue($post->isBuyerSignal());
    }

    public function test_unread_posts_have_null_read_at(): void
    {
        $post = Post::factory()->unread()->create();
        $this->assertNull($post->read_at);
    }

    public function test_read_posts_have_non_null_read_at(): void
    {
        $post = Post::factory()->read()->create();
        $this->assertNotNull($post->read_at);
    }
}
