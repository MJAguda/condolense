<?php

namespace Tests\Feature;

use App\Models\Lead;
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

    public function test_unread_count_requires_authentication(): void
    {
        $this->getJson(route('leads.unread-count'))->assertUnauthorized();
    }

    public function test_unread_count_returns_zero_when_no_leads(): void
    {
        $this->actingAs($this->user)
            ->getJson(route('leads.unread-count'))
            ->assertOk()
            ->assertJson(['count' => 0]);
    }

    public function test_unread_count_only_counts_unread_leads_for_current_user(): void
    {
        Lead::factory()->unread()->count(3)->create(['user_id' => $this->user->id]);
        Lead::factory()->read()->count(2)->create(['user_id' => $this->user->id]);
        Lead::factory()->unread()->count(4)->create(); // other user

        $this->actingAs($this->user)
            ->getJson(route('leads.unread-count'))
            ->assertOk()
            ->assertJson(['count' => 3]);
    }

    // ── Mark as read ──────────────────────────────────────────────────────────

    public function test_read_endpoint_marks_lead_as_read(): void
    {
        $lead = Lead::factory()->unread()->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)
            ->getJson(route('leads.read', $lead))
            ->assertOk()
            ->assertJsonStructure(['count']);

        $this->assertNotNull($lead->fresh()->read_at);
    }

    public function test_read_endpoint_returns_updated_unread_count(): void
    {
        Lead::factory()->unread()->count(3)->create(['user_id' => $this->user->id]);
        $lead = Lead::factory()->unread()->create(['user_id' => $this->user->id]);

        $this->actingAs($this->user)
            ->getJson(route('leads.read', $lead))
            ->assertJson(['count' => 3]);
    }

    public function test_read_endpoint_requires_authentication(): void
    {
        $lead = Lead::factory()->create();

        $this->get(route('leads.read', $lead))->assertRedirect(route('login'));
    }

    public function test_read_endpoint_rejects_another_users_lead(): void
    {
        $lead = Lead::factory()->unread()->create(); // different user

        $this->actingAs($this->user)
            ->getJson(route('leads.read', $lead))
            ->assertForbidden();
    }

    // ── Lead factory states ───────────────────────────────────────────────────

    public function test_buyer_posts_are_created_with_correct_signal(): void
    {
        $post = Post::factory()->buyer()->create();
        $this->assertSame('buyer', $post->ai_signal);
        $this->assertTrue($post->isBuyerSignal());
    }

    public function test_unread_leads_have_null_read_at(): void
    {
        $lead = Lead::factory()->unread()->create();
        $this->assertNull($lead->read_at);
    }

    public function test_read_leads_have_non_null_read_at(): void
    {
        $lead = Lead::factory()->read()->create();
        $this->assertNotNull($lead->read_at);
    }
}
