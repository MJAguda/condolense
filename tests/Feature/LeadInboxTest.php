<?php

use App\Models\Lead;
use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

// ── Access ────────────────────────────────────────────────────────────────────

test('lead inbox requires authentication', fn () => $this->get(route('leads'))->assertRedirect(route('login')));

test('authenticated user can view lead inbox', fn () => $this->actingAs($this->user)->get(route('leads'))->assertOk()
);

// ── Unread count ──────────────────────────────────────────────────────────────

test('unread count requires authentication', fn () => $this->getJson(route('leads.unread-count'))->assertUnauthorized());

test('unread count returns zero when no leads', fn () => $this->actingAs($this->user)->getJson(route('leads.unread-count'))->assertOk()->assertJson(['count' => 0])
);

test('unread count only counts unread leads for current user', function () {
    Lead::factory()->unread()->count(3)->create(['user_id' => $this->user->id]);
    Lead::factory()->read()->count(2)->create(['user_id' => $this->user->id]);
    Lead::factory()->unread()->count(4)->create();

    $this->actingAs($this->user)
        ->getJson(route('leads.unread-count'))
        ->assertOk()
        ->assertJson(['count' => 3]);
});

// ── Mark as read ──────────────────────────────────────────────────────────────

test('read endpoint marks lead as read', function () {
    $lead = Lead::factory()->unread()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->getJson(route('leads.read', $lead))
        ->assertOk()
        ->assertJsonStructure(['count']);

    expect($lead->fresh()->read_at)->not->toBeNull();
});

test('read endpoint returns updated unread count', function () {
    Lead::factory()->unread()->count(3)->create(['user_id' => $this->user->id]);
    $lead = Lead::factory()->unread()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->getJson(route('leads.read', $lead))
        ->assertJson(['count' => 3]);
});

test('read endpoint requires authentication', fn () => $this->get(route('leads.read', Lead::factory()->create()))->assertRedirect(route('login'))
);

test('read endpoint rejects another users lead', function () {
    $lead = Lead::factory()->unread()->create();

    $this->actingAs($this->user)->getJson(route('leads.read', $lead))->assertForbidden();
});

// ── Lead factory states ───────────────────────────────────────────────────────

test('buyer posts are created with correct signal', function () {
    $post = Post::factory()->buyer()->create();
    expect($post->ai_signal)->toBe('buyer');
    expect($post->isBuyerSignal())->toBeTrue();
});

test('unread leads have null read_at', fn () => expect(Lead::factory()->unread()->create()->read_at)->toBeNull());

test('read leads have non-null read_at', fn () => expect(Lead::factory()->read()->create()->read_at)->not->toBeNull());
