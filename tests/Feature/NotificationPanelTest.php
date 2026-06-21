<?php

use App\Models\Lead;
use App\Models\MessengerThread;
use App\Models\Post;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

// ── Leads unread panel ────────────────────────────────────────────────────────

test('leads unread endpoint requires authentication', fn () => $this->getJson(route('leads.unread'))->assertUnauthorized());

test('leads unread returns empty items when no unread leads', function () {
    $this->actingAs($this->user)
        ->getJson(route('leads.unread'))
        ->assertOk()
        ->assertJson(['count' => 0, 'items' => []]);
});

test('leads unread returns up to 10 unread leads for current user', function () {
    Lead::factory()->unread()->count(12)->create(['user_id' => $this->user->id]);
    Lead::factory()->read()->count(3)->create(['user_id' => $this->user->id]);
    Lead::factory()->unread()->count(2)->create(); // other user

    $response = $this->actingAs($this->user)
        ->getJson(route('leads.unread'))
        ->assertOk();

    expect($response->json('count'))->toBe(12)
        ->and($response->json('items'))->toHaveCount(10);
});

test('leads unread items have required fields', function () {
    $lead = Lead::factory()->unread()->create(['user_id' => $this->user->id, 'author_name' => 'John Doe']);
    Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $lead->id, 'content' => 'Looking for a 2BR condo in BGC']);

    $response = $this->actingAs($this->user)
        ->getJson(route('leads.unread'))
        ->assertOk();

    $item = $response->json('items.0');
    expect($item)->toHaveKeys(['id', 'author_name', 'snippet', 'created_at'])
        ->and($item['author_name'])->toBe('John Doe');
});

// ── Messenger unread panel ────────────────────────────────────────────────────

test('messenger unread endpoint requires authentication', fn () => $this->getJson(route('messenger.unread'))->assertUnauthorized());

test('messenger unread returns empty items when no unread threads', function () {
    $this->actingAs($this->user)
        ->getJson(route('messenger.unread'))
        ->assertOk()
        ->assertJson(['count' => 0, 'items' => []]);
});

test('messenger unread returns up to 10 unread threads for current user', function () {
    MessengerThread::factory()->unread()->count(12)->create(['user_id' => $this->user->id]);
    MessengerThread::factory()->read()->count(3)->create(['user_id' => $this->user->id]);
    MessengerThread::factory()->unread()->count(2)->create(); // other user

    $response = $this->actingAs($this->user)
        ->getJson(route('messenger.unread'))
        ->assertOk();

    expect($response->json('count'))->toBe(12)
        ->and($response->json('items'))->toHaveCount(10);
});

test('messenger unread items have required fields', function () {
    MessengerThread::factory()->unread()->create([
        'user_id' => $this->user->id,
        'sender_name' => 'Maria Santos',
        'message' => 'Hi, I am interested in a unit',
    ]);

    $response = $this->actingAs($this->user)
        ->getJson(route('messenger.unread'))
        ->assertOk();

    $item = $response->json('items.0');
    expect($item)->toHaveKeys(['id', 'sender_name', 'snippet', 'received_at'])
        ->and($item['sender_name'])->toBe('Maria Santos');
});

// ── Messenger mark-read ───────────────────────────────────────────────────────

test('messenger mark-read requires authentication', function () {
    $thread = MessengerThread::factory()->unread()->create();

    $this->postJson(route('messenger.thread.mark-read', $thread))->assertUnauthorized();
});

test('messenger mark-read marks thread as read', function () {
    $thread = MessengerThread::factory()->unread()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->postJson(route('messenger.thread.mark-read', $thread))
        ->assertOk()
        ->assertJsonStructure(['count']);

    expect($thread->fresh()->read_at)->not->toBeNull();
});

test('messenger mark-read returns updated unread count', function () {
    MessengerThread::factory()->unread()->count(3)->create(['user_id' => $this->user->id]);
    $thread = MessengerThread::factory()->unread()->create(['user_id' => $this->user->id]);

    $this->actingAs($this->user)
        ->postJson(route('messenger.thread.mark-read', $thread))
        ->assertJson(['count' => 3]);
});

test('messenger mark-read rejects another users thread', function () {
    $thread = MessengerThread::factory()->unread()->create();

    $this->actingAs($this->user)
        ->postJson(route('messenger.thread.mark-read', $thread))
        ->assertForbidden();
});

// ── MessengerThread factory states ────────────────────────────────────────────

test('unread messenger threads have null read_at', fn () => expect(MessengerThread::factory()->unread()->create()->read_at)->toBeNull());

test('read messenger threads have non-null read_at', fn () => expect(MessengerThread::factory()->read()->create()->read_at)->not->toBeNull());
