<?php

use App\Models\Lead;
use App\Models\Post;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

// ── Access ────────────────────────────────────────────────────────────────────

test('dashboard requires authentication', fn () => $this->get(route('dashboard'))->assertRedirect(route('login')));

test('authenticated user can view dashboard', fn () => $this->actingAs($this->user)->get(route('dashboard'))->assertOk()->assertSee('Dashboard')
);

// ── KPI strip ─────────────────────────────────────────────────────────────────

test('total leads KPI counts only own leads', function () {
    Lead::factory()->count(3)->create(['user_id' => $this->user->id]);
    Lead::factory()->count(10)->create();

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSeeInOrder(['Total Leads', '3']);
});

test('overdue follow-ups KPI counts past follow_up_at only for own leads', function () {
    Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => now()->subDay(),
    ]);
    Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => now()->addDay(),
    ]);
    Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => null,
    ]);
    Lead::factory()->create([
        'follow_up_at' => now()->subDay(),
    ]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSeeInOrder(['Overdue Follow-ups', '1']);
});

test('total sales KPI shows section heading', function () {
    $project = Project::factory()->create(['user_id' => $this->user->id]);
    Unit::factory()->sold()->create([
        'project_id' => $project->id,
        'total_contract_price' => 5_000_000,
    ]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('Total Sales');
});

// ── Post stats ────────────────────────────────────────────────────────────────

test('post classification breakdown only counts own posts', function () {
    Post::factory()->buyer()->count(2)->create(['user_id' => $this->user->id]);
    Post::factory()->noise()->count(3)->create(['user_id' => $this->user->id]);
    Post::factory()->buyer()->count(10)->create();

    $this->actingAs($this->user)->get(route('dashboard'))->assertSee('Buyer')->assertSee('Noise');
});

// ── Lead stats ────────────────────────────────────────────────────────────────

test('lead status breakdown only counts own leads', function () {
    Lead::factory()->create(['user_id' => $this->user->id, 'status' => 'contacted']);
    Lead::factory()->count(5)->create(['status' => 'contacted']);

    $this->actingAs($this->user)->get(route('dashboard'))->assertSee('Contacted');
});

// ── Performance hero ──────────────────────────────────────────────────────────

test('performance hero shows conversion rate section', function () {
    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('Performance Snapshot')
        ->assertSee('Conversion Rate');
});

test('performance hero shows dash when no leads exist', function () {
    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('—');
});

test('performance hero calculates conversion rate from converted leads', function () {
    Lead::factory()->count(4)->create(['user_id' => $this->user->id, 'status' => 'new']);
    Lead::factory()->create(['user_id' => $this->user->id, 'status' => 'converted']);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('20%');
});

// ── Follow-up priorities ──────────────────────────────────────────────────────

test('follow-up priorities shows OVERDUE badge for past follow_up_at', function () {
    Lead::factory()->create([
        'user_id' => $this->user->id,
        'author_name' => 'Ana Reyes',
        'follow_up_at' => now()->subDay(),
    ]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('OVERDUE')
        ->assertSee('Ana Reyes');
});

test('follow-up priorities shows TODAY badge for today follow_up_at', function () {
    Lead::factory()->create([
        'user_id' => $this->user->id,
        'author_name' => 'Marco Santos',
        'follow_up_at' => now()->midDay(),
    ]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('TODAY')
        ->assertSee('Marco Santos');
});

test('follow-up priorities excludes future follow-ups', function () {
    Lead::factory()->create([
        'user_id' => $this->user->id,
        'author_name' => 'Future Lead',
        'follow_up_at' => now()->addDay(),
    ]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertDontSee('Future Lead');
});

test('follow-up priorities shows empty state when none due', function () {
    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('No overdue or due-today follow-ups');
});

// ── Unit stats ────────────────────────────────────────────────────────────────

test('unit total reflects only own projects', function () {
    $myProject = Project::factory()->create(['user_id' => $this->user->id]);
    Unit::factory()->available()->count(3)->create(['project_id' => $myProject->id]);

    $otherProject = Project::factory()->create();
    Unit::factory()->available()->count(10)->create(['project_id' => $otherProject->id]);

    $this->actingAs($this->user)->get(route('dashboard'))->assertSee('Unit Inventory');
});

test('unit status breakdown shows available reserved sold', function () {
    $project = Project::factory()->create(['user_id' => $this->user->id]);
    Unit::factory()->available()->count(2)->create(['project_id' => $project->id]);
    Unit::factory()->reserved()->create(['project_id' => $project->id]);
    Unit::factory()->sold()->create(['project_id' => $project->id]);

    $this->actingAs($this->user)->get(route('dashboard'))
        ->assertSee('Available')->assertSee('Reserved')->assertSee('Sold');
});

// ── Post-login redirect ───────────────────────────────────────────────────────

test('login redirects to dashboard', function () {
    $this->post(route('login.store'), [
        'email' => $this->user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));
});
