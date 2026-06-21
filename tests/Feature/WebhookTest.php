<?php

use App\Models\FacebookPage;
use App\Models\MessengerThread;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->webhookPayload = fn (string $pageId, string $senderId, string $messageId, string $text) => [
        'object' => 'page',
        'entry' => [[
            'id' => $pageId,
            'messaging' => [[
                'sender' => ['id' => $senderId],
                'recipient' => ['id' => $pageId],
                'timestamp' => now()->timestamp,
                'message' => ['mid' => $messageId, 'text' => $text],
            ]],
        ]],
    ];
});

// ── Webhook verification ──────────────────────────────────────────────────────

test('verify returns challenge with correct token', function () {
    config(['services.facebook.webhook_verify_token' => 'my-secret-token']);

    $this->get(route('webhook.facebook.verify', [
        'hub_mode' => 'subscribe',
        'hub_verify_token' => 'my-secret-token',
        'hub_challenge' => 'challenge_abc123',
    ]))->assertOk()->assertSee('challenge_abc123');
});

test('verify returns 403 with wrong token', function () {
    config(['services.facebook.webhook_verify_token' => 'my-secret-token']);

    $this->get(route('webhook.facebook.verify', [
        'hub_mode' => 'subscribe',
        'hub_verify_token' => 'wrong-token',
        'hub_challenge' => 'challenge_abc123',
    ]))->assertForbidden();
});

// ── Incoming messages ─────────────────────────────────────────────────────────

test('new message from unknown sender creates thread and sends greeting', function () {
    Http::preventStrayRequests();
    Http::fake([
        'graph.facebook.com/*/messages' => Http::response(['recipient_id' => '111'], 200),
        'graph.facebook.com/*' => Http::response(['name' => 'Juan dela Cruz'], 200),
    ]);

    $agent = User::factory()->create();
    FacebookPage::factory()->create([
        'user_id' => $agent->id,
        'page_id' => 'page_001',
        'page_access_token' => 'page-token',
    ]);

    $this->postJson(route('webhook.facebook.receive'), ($this->webhookPayload)(
        pageId: 'page_001', senderId: 'sender_001',
        messageId: 'mid_001', text: 'Magkano po ang monthly?',
    ))->assertOk()->assertSee('EVENT_RECEIVED');

    $thread = MessengerThread::where('facebook_message_id', 'mid_001')->first();
    expect($thread)->not->toBeNull();
    expect($thread->ai_reply)->toContain('unit number');
    Http::assertSent(fn ($req) => str_contains($req->url(), '/me/messages'));
});

test('message from sender with linked unit sends ai reply', function () {
    Http::preventStrayRequests();
    Http::fake([
        'graph.facebook.com/*/messages' => Http::response(['recipient_id' => '111'], 200),
        'graph.facebook.com/*' => Http::response(['name' => 'Maria Santos'], 200),
        'api.groq.com/*' => Http::response([
            'choices' => [['message' => ['content' => 'Your turnover date is March 2026.']]],
        ], 200),
    ]);

    $agent = User::factory()->create();
    FacebookPage::factory()->create([
        'user_id' => $agent->id,
        'page_id' => 'page_002',
        'page_access_token' => 'page-token',
    ]);

    $unit = Unit::factory()->for($agent->projects()->create([
        'name' => 'Sunshine Residences', 'developer' => 'Dev Co',
        'location' => 'BGC', 'address' => 'BGC, Taguig',
    ]))->create(['status' => 'reserved']);

    MessengerThread::factory()->create([
        'user_id' => $agent->id,
        'sender_id' => 'sender_002',
        'unit_id' => $unit->id,
    ]);

    $this->postJson(route('webhook.facebook.receive'), ($this->webhookPayload)(
        pageId: 'page_002', senderId: 'sender_002',
        messageId: 'mid_002', text: 'Kailan po ang turnover?',
    ))->assertOk()->assertSee('EVENT_RECEIVED');

    $this->assertModelExists(MessengerThread::where('facebook_message_id', 'mid_002')->first());
    Http::assertSent(fn ($req) => str_contains($req->url(), '/me/messages'));
});

test('duplicate message id is skipped', function () {
    Http::preventStrayRequests();

    $agent = User::factory()->create();
    FacebookPage::factory()->create([
        'user_id' => $agent->id,
        'page_id' => 'page_003',
        'page_access_token' => 'page-token',
    ]);

    MessengerThread::factory()->create([
        'user_id' => $agent->id,
        'facebook_message_id' => 'mid_dup',
        'sender_id' => 'sender_003',
    ]);

    $this->postJson(route('webhook.facebook.receive'), ($this->webhookPayload)(
        pageId: 'page_003', senderId: 'sender_003',
        messageId: 'mid_dup', text: 'Duplicate message',
    ))->assertOk();

    expect(MessengerThread::where('facebook_message_id', 'mid_dup')->count())->toBe(1);
});

test('echo message from page itself is skipped', function () {
    Http::preventStrayRequests();

    $agent = User::factory()->create();
    FacebookPage::factory()->create([
        'user_id' => $agent->id,
        'page_id' => 'page_004',
        'page_access_token' => 'page-token',
    ]);

    $this->postJson(route('webhook.facebook.receive'), ($this->webhookPayload)(
        pageId: 'page_004', senderId: 'page_004',
        messageId: 'mid_echo', text: 'Message sent by the page',
    ))->assertOk();

    expect(MessengerThread::where('facebook_message_id', 'mid_echo')->first())->toBeNull();
});

test('unknown page id is skipped gracefully', function () {
    Http::preventStrayRequests();

    $this->postJson(route('webhook.facebook.receive'), ($this->webhookPayload)(
        pageId: 'unknown_page', senderId: 'sender_005',
        messageId: 'mid_005', text: 'Hello',
    ))->assertOk()->assertSee('EVENT_RECEIVED');

    expect(MessengerThread::where('facebook_message_id', 'mid_005')->first())->toBeNull();
});

test('non page object type returns 200', function () {
    Http::preventStrayRequests();

    $this->postJson(route('webhook.facebook.receive'), [
        'object' => 'user',
        'entry' => [],
    ])->assertOk()->assertSee('NOT_A_PAGE_EVENT');
});
