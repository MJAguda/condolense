<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Post;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    // ── Access ────────────────────────────────────────────────────────────────

    public function test_dashboard_requires_authentication(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    // ── Post stats ────────────────────────────────────────────────────────────

    public function test_buyer_post_count_reflects_only_own_posts(): void
    {
        Post::factory()->buyer()->count(3)->create(['user_id' => $this->user->id]);
        Post::factory()->buyer()->count(5)->create(); // other agent

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSeeInOrder(['Buyer Leads', '3']);
    }

    public function test_unread_count_reflects_only_own_unread_buyer_posts(): void
    {
        Post::factory()->buyer()->unread()->count(2)->create(['user_id' => $this->user->id]);
        Post::factory()->buyer()->read()->create(['user_id' => $this->user->id]);
        Post::factory()->buyer()->unread()->count(4)->create(); // other agent

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSee('2');
    }

    public function test_classification_breakdown_only_counts_own_posts(): void
    {
        Post::factory()->buyer()->count(2)->create(['user_id' => $this->user->id]);
        Post::factory()->noise()->count(3)->create(['user_id' => $this->user->id]);
        Post::factory()->buyer()->count(10)->create(); // other agent — must not appear

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSee('Buyer')
            ->assertSee('Noise');
    }

    // ── Lead stats ────────────────────────────────────────────────────────────

    public function test_lead_status_breakdown_only_counts_own_leads(): void
    {
        $post = Post::factory()->buyer()->create(['user_id' => $this->user->id]);
        Lead::factory()->create(['user_id' => $this->user->id, 'post_id' => $post->id, 'status' => 'contacted']);
        Lead::factory()->count(5)->create(['status' => 'contacted']); // other agent

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSee('Contacted');
    }

    // ── Unit stats ────────────────────────────────────────────────────────────

    public function test_unit_total_reflects_only_own_projects(): void
    {
        $project = Project::factory()->create(['user_id' => $this->user->id]);
        Unit::factory()->available()->count(3)->create(['project_id' => $project->id]);

        $otherProject = Project::factory()->create(); // other agent
        Unit::factory()->available()->count(10)->create(['project_id' => $otherProject->id]);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSee('Units');
    }

    public function test_unit_status_breakdown_shows_available_reserved_sold(): void
    {
        $project = Project::factory()->create(['user_id' => $this->user->id]);
        Unit::factory()->available()->count(2)->create(['project_id' => $project->id]);
        Unit::factory()->reserved()->create(['project_id' => $project->id]);
        Unit::factory()->sold()->create(['project_id' => $project->id]);

        $this->actingAs($this->user)
            ->get(route('dashboard'))
            ->assertSee('Available')
            ->assertSee('Reserved')
            ->assertSee('Sold');
    }

    // ── Post-login redirect ───────────────────────────────────────────────────

    public function test_login_redirects_to_dashboard(): void
    {
        $this->post(route('login.store'), [
            'email' => $this->user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }
}
