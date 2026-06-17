<?php

use App\Actions\ClassifyPostAction;
use App\Actions\PullFacebookPostsAction;
use App\Exceptions\GroqRateLimitException;
use App\Models\User;
use App\Services\FacebookService;
use App\Services\GroqService;
use Illuminate\Support\Facades\Http;

// ── GroqService ───────────────────────────────────────────────────────────────

test('classify throws GroqRateLimitException on http 429', function () {
    Http::fake([
        'https://api.groq.com/*' => Http::response(
            ['error' => ['message' => 'Rate limit reached', 'code' => 'rate_limit_exceeded']],
            429,
        ),
    ]);

    expect(fn () => app(GroqService::class)->classify('Looking for a condo in BGC.'))
        ->toThrow(GroqRateLimitException::class, 'AI quota reached for today.');
});

test('classify throws GroqRateLimitException when body contains rate_limit_exceeded', function () {
    Http::fake([
        'https://api.groq.com/*' => Http::response(
            ['error' => ['message' => 'rate_limit_exceeded daily tokens exhausted', 'code' => 'rate_limit_exceeded']],
            400,
        ),
    ]);

    expect(fn () => app(GroqService::class)->classify('Looking for a condo in BGC.'))
        ->toThrow(GroqRateLimitException::class);
});

test('classify throws RuntimeException for other api errors', function () {
    Http::fake([
        'https://api.groq.com/*' => Http::response(
            ['error' => ['message' => 'Invalid API key', 'code' => 'invalid_api_key']],
            401,
        ),
    ]);

    expect(fn () => app(GroqService::class)->classify('Looking for a condo in BGC.'))
        ->toThrow(RuntimeException::class, 'Groq API error');
});

// ── PullFacebookPostsAction ───────────────────────────────────────────────────

test('pull facebook stops classification and returns quota exceeded on rate limit', function () {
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
                ['id' => 'c2', 'message' => 'Also looking for a 2BR condo in Makati, budget 8M PHP.', 'from' => ['id' => 'u2', 'name' => 'Maria'], 'created_time' => '2026-05-28T09:01:00+0000'],
            ]],
            200,
        ),
    ]);

    $classify = $this->createMock(ClassifyPostAction::class);
    $classify->expects($this->once())
        ->method('execute')
        ->willThrowException(new GroqRateLimitException('AI quota reached for today.'));

    $result = (new PullFacebookPostsAction(app(FacebookService::class), $classify))->execute(classifyImmediately: true);

    expect($result['quota_exceeded'])->toBeTrue();
    expect($result['failed'])->toBe(0);
});

test('pull facebook returns quota exceeded false on successful classification', function () {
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

    $result = (new PullFacebookPostsAction(app(FacebookService::class), $classify))->execute(classifyImmediately: true);

    expect($result['quota_exceeded'])->toBeFalse();
    expect($result['classified'])->toBe(1);
});

test('pull facebook returns quota exceeded false when classify immediately is false', function () {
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

    $result = (new PullFacebookPostsAction(app(FacebookService::class), $classify))->execute(classifyImmediately: false);

    expect($result['quota_exceeded'])->toBeFalse();
    expect($result['pulled'])->toBe(1);
});
