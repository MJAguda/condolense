<?php

namespace Tests\Feature;

use App\Services\RedditService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RedditServiceTest extends TestCase
{
    private function redditResponse(array $posts): array
    {
        return [
            'data' => [
                'children' => collect($posts)->map(fn ($p) => ['data' => $p])->all(),
            ],
        ];
    }

    private function redditPost(array $overrides = []): array
    {
        return array_merge([
            'id' => 'abc123',
            'author' => 'testuser',
            'title' => 'Looking for 1BR condo in BGC',
            'selftext' => 'Budget is 30k/month',
            'subreddit' => 'phinvest',
            'created_utc' => now()->timestamp,
            'permalink' => '/r/phinvest/comments/abc123/looking_for_1br_condo',
            'score' => 5,
        ], $overrides);
    }

    // ── OAuth path ────────────────────────────────────────────────────────────

    public function test_uses_oauth_api_when_credentials_are_configured(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.reddit.com/api/v1/access_token' => Http::response(['access_token' => 'test-token', 'token_type' => 'bearer'], 200),
            'https://oauth.reddit.com/*' => Http::response($this->redditResponse([$this->redditPost()]), 200),
        ]);

        config([
            'services.reddit.client_id' => 'test-client-id',
            'services.reddit.client_secret' => 'test-client-secret',
        ]);

        $results = app(RedditService::class)->search('phinvest', 'condo');

        $this->assertCount(1, $results);
        $this->assertSame('abc123', $results[0]['id']);

        Http::assertSent(fn ($req) => str_contains($req->url(), 'oauth.reddit.com'));
    }

    public function test_falls_back_to_public_api_when_no_credentials(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.reddit.com/*' => Http::response($this->redditResponse([$this->redditPost()]), 200),
        ]);

        config([
            'services.reddit.client_id' => null,
            'services.reddit.client_secret' => null,
        ]);

        $results = app(RedditService::class)->search('phinvest', 'condo');

        $this->assertCount(1, $results);
        Http::assertSent(fn ($req) => str_contains($req->url(), 'www.reddit.com'));
    }

    public function test_falls_back_to_public_api_when_token_fetch_fails(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.reddit.com/api/v1/access_token' => Http::response([], 401),
            'https://www.reddit.com/*' => Http::response($this->redditResponse([$this->redditPost()]), 200),
        ]);

        config([
            'services.reddit.client_id' => 'bad-id',
            'services.reddit.client_secret' => 'bad-secret',
        ]);

        $results = app(RedditService::class)->search('phinvest', 'condo');

        $this->assertCount(1, $results);
    }

    // ── Relevance filtering ───────────────────────────────────────────────────

    public function test_filters_out_deleted_authors(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.reddit.com/*' => Http::response($this->redditResponse([
                $this->redditPost(['author' => '[deleted]']),
            ]), 200),
        ]);

        config(['services.reddit.client_id' => null, 'services.reddit.client_secret' => null]);

        $this->assertEmpty(app(RedditService::class)->search('phinvest', 'condo'));
    }

    public function test_filters_out_posts_with_no_condo_keywords(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.reddit.com/*' => Http::response($this->redditResponse([
                $this->redditPost(['title' => 'Best restaurants in Manila', 'selftext' => 'Where to eat?']),
            ]), 200),
        ]);

        config(['services.reddit.client_id' => null, 'services.reddit.client_secret' => null]);

        $this->assertEmpty(app(RedditService::class)->search('phinvest', 'condo'));
    }

    public function test_maps_post_fields_correctly(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://www.reddit.com/*' => Http::response($this->redditResponse([$this->redditPost()]), 200),
        ]);

        config(['services.reddit.client_id' => null, 'services.reddit.client_secret' => null]);

        $result = app(RedditService::class)->search('phinvest', 'condo')[0];

        $this->assertSame('abc123', $result['id']);
        $this->assertSame('testuser', $result['author']);
        $this->assertStringContainsString('reddit.com', $result['url']);
    }
}
