<?php

use App\Actions\ClassifyPostAction;
use App\Actions\HandleFacebookFeedWebhookAction;
use App\Exceptions\GroqRateLimitException;
use App\Models\FacebookPage;
use App\Models\Post;
use App\Models\User;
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

// ── HandleFacebookFeedWebhookAction ──────────────────────────────────────────

describe('HandleFacebookFeedWebhookAction rate limiting', function () {
    beforeEach(function () {
        $user = User::factory()->create();
        FacebookPage::factory()->create([
            'user_id' => $user->id,
            'page_id' => 'page_123',
            'page_access_token' => 'fake-page-token',
        ]);

        $this->entry = [
            'id' => 'page_123',
            'changes' => [[
                'field' => 'feed',
                'value' => [
                    'item' => 'comment',
                    'comment_id' => 'c1',
                    'message' => 'Looking for a 1BR condo in BGC, budget 6M PHP.',
                    'from' => ['id' => 'u1', 'name' => 'Juan'],
                    'created_time' => now()->timestamp,
                ],
            ]],
        ];
    });

    test('post is stored even when classification throws GroqRateLimitException', function () {
        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->expects($this->once())
            ->method('execute')
            ->willThrowException(new GroqRateLimitException('AI quota reached for today.'));

        (new HandleFacebookFeedWebhookAction($classify))->handle($this->entry);

        expect(Post::count())->toBe(1);
        expect(Post::first()->ai_signal)->toBe('unclassified');
    });

    test('post is stored and classified on successful classification', function () {
        $classify = $this->createMock(ClassifyPostAction::class);
        $classify->expects($this->once())
            ->method('execute')
            ->willReturnArgument(0);

        (new HandleFacebookFeedWebhookAction($classify))->handle($this->entry);

        expect(Post::count())->toBe(1);
    });
});
