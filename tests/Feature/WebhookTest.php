<?php

namespace Tests\Feature;

use App\Models\MessengerThread;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function webhookPayload(string $pageId, string $senderId, string $messageId, string $text): array
    {
        return [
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
    }

    // ── Webhook verification ──────────────────────────────────────────────────

    public function test_verify_returns_challenge_with_correct_token(): void
    {
        config(['services.facebook.webhook_verify_token' => 'my-secret-token']);

        $this->get(route('webhook.facebook.verify', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'my-secret-token',
            'hub_challenge' => 'challenge_abc123',
        ]))->assertOk()->assertSee('challenge_abc123');
    }

    public function test_verify_returns_403_with_wrong_token(): void
    {
        config(['services.facebook.webhook_verify_token' => 'my-secret-token']);

        $this->get(route('webhook.facebook.verify', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'wrong-token',
            'hub_challenge' => 'challenge_abc123',
        ]))->assertForbidden();
    }

    // ── Incoming messages ─────────────────────────────────────────────────────

    public function test_new_message_from_unknown_sender_creates_thread_and_sends_greeting(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response(['recipient_id' => '111'], 200),
            'graph.facebook.com/*' => Http::response(['name' => 'Juan dela Cruz'], 200),
        ]);

        $agent = User::factory()->create([
            'facebook_page_id' => 'page_001',
            'facebook_page_access_token' => 'page-token',
        ]);

        $this->postJson(route('webhook.facebook.receive'), $this->webhookPayload(
            pageId: 'page_001', senderId: 'sender_001',
            messageId: 'mid_001', text: 'Magkano po ang monthly?',
        ))->assertOk()->assertSee('EVENT_RECEIVED');

        $thread = MessengerThread::where('facebook_message_id', 'mid_001')->first();
        $this->assertNotNull($thread);
        $this->assertStringContainsString('reservation number', $thread->ai_reply);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/me/messages'));
    }

    public function test_message_from_sender_with_linked_unit_sends_ai_reply(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response(['recipient_id' => '111'], 200),
            'graph.facebook.com/*' => Http::response(['name' => 'Maria Santos'], 200),
            'api.groq.com/*' => Http::response([
                'choices' => [['message' => ['content' => 'Your turnover date is March 2026.']]],
            ], 200),
        ]);

        $agent = User::factory()->create([
            'facebook_page_id' => 'page_002',
            'facebook_page_access_token' => 'page-token',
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

        $this->postJson(route('webhook.facebook.receive'), $this->webhookPayload(
            pageId: 'page_002', senderId: 'sender_002',
            messageId: 'mid_002', text: 'Kailan po ang turnover?',
        ))->assertOk()->assertSee('EVENT_RECEIVED');

        $this->assertModelExists(MessengerThread::where('facebook_message_id', 'mid_002')->first());
        Http::assertSent(fn ($req) => str_contains($req->url(), '/me/messages'));
    }

    public function test_duplicate_message_id_is_skipped(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'graph.facebook.com/*/messages' => Http::response(['recipient_id' => '111'], 200),
            'graph.facebook.com/*' => Http::response(['name' => 'Test User'], 200),
        ]);

        $agent = User::factory()->create([
            'facebook_page_id' => 'page_003',
            'facebook_page_access_token' => 'page-token',
        ]);

        MessengerThread::factory()->create([
            'user_id' => $agent->id,
            'facebook_message_id' => 'mid_dup',
            'sender_id' => 'sender_003',
        ]);

        $this->postJson(route('webhook.facebook.receive'), $this->webhookPayload(
            pageId: 'page_003', senderId: 'sender_003',
            messageId: 'mid_dup', text: 'Duplicate message',
        ))->assertOk();

        $this->assertSame(1, MessengerThread::where('facebook_message_id', 'mid_dup')->count());
    }

    public function test_echo_message_from_page_itself_is_skipped(): void
    {
        Http::preventStrayRequests();

        $agent = User::factory()->create([
            'facebook_page_id' => 'page_004',
            'facebook_page_access_token' => 'page-token',
        ]);

        // sender_id === page_id means it's an echo (page sent this)
        $this->postJson(route('webhook.facebook.receive'), $this->webhookPayload(
            pageId: 'page_004', senderId: 'page_004',
            messageId: 'mid_echo', text: 'Message sent by the page',
        ))->assertOk();

        $this->assertNull(MessengerThread::where('facebook_message_id', 'mid_echo')->first());
    }

    public function test_unknown_page_id_is_skipped_gracefully(): void
    {
        Http::preventStrayRequests();

        $this->postJson(route('webhook.facebook.receive'), $this->webhookPayload(
            pageId: 'unknown_page', senderId: 'sender_005',
            messageId: 'mid_005', text: 'Hello',
        ))->assertOk()->assertSee('EVENT_RECEIVED');

        $this->assertNull(MessengerThread::where('facebook_message_id', 'mid_005')->first());
    }

    public function test_non_page_object_type_returns_200(): void
    {
        Http::preventStrayRequests();

        $this->postJson(route('webhook.facebook.receive'), [
            'object' => 'user',
            'entry' => [],
        ])->assertOk()->assertSee('NOT_A_PAGE_EVENT');
    }
}
