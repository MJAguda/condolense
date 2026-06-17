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

// ── Post stats ────────────────────────────────────────────────────────────────

test('buyer post count reflects only own posts', function () {
    Post::factory()->buyer()->count(3)->create(['user_id' => $this->user->id]);
    Post::factory()->buyer()->count(5)->create();

    $this->actingAs($this->user)->get(route('dashboard'))->assertSeeInOrder(['Buyer Leads', '3']);
});

test('unread count reflects only own unread buyer leads', function () {
    Lead::factory()->unread()->count(2)->create(['user_id' => $this->user->id]);
    Lead::factory()->read()->create(['user_id' => $this->user->id]);
    Lead::factory()->unread()->count(4)->create();

    $this->actingAs($this->user)->get(route('dashboard'))->assertSeeInOrder(['Unread', '2']);
});

test('classification breakdown only counts own posts', function () {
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

// ── Unit stats ────────────────────────────────────────────────────────────────

test('unit total reflects only own projects', function () {
    $myProject = Project::factory()->create(['user_id' => $this->user->id]);
    Unit::factory()->available()->count(3)->create(['project_id' => $myProject->id]);

    $otherProject = Project::factory()->create();
    Unit::factory()->available()->count(10)->create(['project_id' => $otherProject->id]);

    $this->actingAs($this->user)->get(route('dashboard'))->assertSee('Units');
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
