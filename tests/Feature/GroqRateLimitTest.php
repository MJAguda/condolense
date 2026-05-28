<?php

namespace Tests\Feature;

use App\Actions\ClassifyPostAction;
use App\Actions\PullFacebookPostsAction;
use App\Exceptions\GroqRateLimitException;
use App\Models\User;
use App\Services\FacebookService;
use App\Services\GroqService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GroqRateLimitTest extends TestCase
{
    use LazilyRefreshDatabase;

    // ── GroqService ───────────────────────────────────────────────────────────

    public function test_classify_throws_groq_rate_limit_exception_on_http_429(): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response(
                ['error' => ['message' => 'Rate limit reached', 'code' => 'rate_limit_exceeded']],
                429,
            ),
        ]);

        $this->expectException(GroqRateLimitException::class);
        $this->expectExceptionMessage('AI quota reached for today.');

        app(GroqService::class)->classify('Looking for a condo in BGC.');
    }

    public function test_classify_throws_groq_rate_limit_exception_when_body_contains_rate_limit_exceeded(): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response(
                ['error' => ['message' => 'rate_limit_exceeded daily tokens exhausted', 'code' => 'rate_limit_exceeded']],
                400,
            ),
        ]);

        $this->expectException(GroqRateLimitException::class);

        app(GroqService::class)->classify('Looking for a condo in BGC.');
    }

    public function test_classify_throws_runtime_exception_for_other_api_errors(): void
    {
        Http::fake([
            'https://api.groq.com/*' => Http::response(
                ['error' => ['message' => 'Invalid API key', 'code' => 'invalid_api_key']],
                401,
            ),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Groq API error/');

        app(GroqService::class)->classify('Looking for a condo in BGC.');
    }

    // ── PullFacebookPostsAction ───────────────────────────────────────────────

    public function test_pull_facebook_stops_classification_and_returns_quota_exceeded_on_rate_limit(): void
    {
        $agent = User::factory()->create([
            'facebook_page_id' => 'page_123',
            'facebook_page_access_token' => 'fake-page-token',
        ]);

        Http::fake([
            'https://graph.facebook.com/v20.0/*/posts*' => Http::response(
                ['data' => [['id' => '123_post_1', 'message' => 'Post', 'created_time' => '2026-05-28T08:00:00+0000', 'permalink_url' => 'https://fb.com/post1']]],
                200,
            ),
            'https://graph.facebook.com/v20.0/*/comments*' => Http::response(
                ['data' => [
                    ['id' => 'c1', 'message' => 'Looking for a 1BR condo in BGC, budget 6M PHP.', 'from' => ['id' => 'u1', 'name' => 'Juan'], 'created_time' => '2026-05-28T09:00:00+0000'],
                    ['id' => 'c2', 'message' => 'Also looking for a 2BR condo in Makati, budget 8M PHP.', 'from' => ['id' => 'u2', 'name' => 'Maria'], 'created_time' => '2026-05-28T09:01:00+0000'],
                ]],
                200,
            ),
        ]);

        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->expects($this->once())
            ->method('execute')
            ->willThrowException(new GroqRateLimitException('AI quota reached for today.'));

        $action = new PullFacebookPostsAction(app(FacebookService::class), $classify);
        $result = $action->execute(classifyImmediately: true);

        $this->assertTrue($result['quota_exceeded']);
        $this->assertSame(0, $result['failed']);
    }

    public function test_pull_facebook_returns_quota_exceeded_false_on_successful_classification(): void
    {
        User::factory()->create([
            'facebook_page_id' => 'page_123',
            'facebook_page_access_token' => 'fake-page-token',
        ]);

        Http::fake([
            'https://graph.facebook.com/v20.0/*/posts*' => Http::response(
                ['data' => [['id' => '123_post_1', 'message' => 'Post', 'created_time' => '2026-05-28T08:00:00+0000', 'permalink_url' => 'https://fb.com/post1']]],
                200,
            ),
            'https://graph.facebook.com/v20.0/*/comments*' => Http::response(
                ['data' => [
                    ['id' => 'c1', 'message' => 'Looking for a 1BR condo in BGC, budget 6M PHP.', 'from' => ['id' => 'u1', 'name' => 'Juan'], 'created_time' => '2026-05-28T09:00:00+0000'],
                ]],
                200,
            ),
        ]);

        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->method('execute')->willReturnArgument(0);

        $action = new PullFacebookPostsAction(app(FacebookService::class), $classify);
        $result = $action->execute(classifyImmediately: true);

        $this->assertFalse($result['quota_exceeded']);
        $this->assertSame(1, $result['classified']);
    }

    public function test_pull_facebook_returns_quota_exceeded_false_when_classify_immediately_is_false(): void
    {
        User::factory()->create([
            'facebook_page_id' => 'page_123',
            'facebook_page_access_token' => 'fake-page-token',
        ]);

        Http::fake([
            'https://graph.facebook.com/v20.0/*/posts*' => Http::response(
                ['data' => [['id' => '123_post_1', 'message' => 'Post', 'created_time' => '2026-05-28T08:00:00+0000', 'permalink_url' => 'https://fb.com/post1']]],
                200,
            ),
            'https://graph.facebook.com/v20.0/*/comments*' => Http::response(
                ['data' => [
                    ['id' => 'c1', 'message' => 'Looking for a 1BR condo in BGC, budget 6M PHP.', 'from' => ['id' => 'u1', 'name' => 'Juan'], 'created_time' => '2026-05-28T09:00:00+0000'],
                ]],
                200,
            ),
        ]);

        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->expects($this->never())->method('execute');

        $action = new PullFacebookPostsAction(app(FacebookService::class), $classify);
        $result = $action->execute(classifyImmediately: false);

        $this->assertFalse($result['quota_exceeded']);
        $this->assertSame(1, $result['pulled']);
    }
}
