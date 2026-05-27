<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RedditService
{
    private string $userAgent = 'php:condolense:v1.0 (by /u/condolense_app)';

    /**
     * Search a subreddit for posts matching a query.
     * Uses OAuth API (oauth.reddit.com) when credentials are configured — works from server IPs.
     * Falls back to the public JSON API when no credentials are set (blocked on AWS).
     *
     * @return array<int, array{id: string, author: string, title: string, selftext: string, subreddit: string, created_utc: int, url: string, score: int}>
     */
    public function search(string $subreddit, string $query): array
    {
        $token = $this->getAccessToken();

        if ($token) {
            $response = Http::withUserAgent($this->userAgent)
                ->withToken($token)
                ->timeout(15)
                ->get("https://oauth.reddit.com/r/{$subreddit}/search", [
                    'q' => $query,
                    'sort' => 'new',
                    'limit' => 25,
                    't' => 'month',
                    'restrict_sr' => 'true',
                    'type' => 'link',
                ]);
        } else {
            $response = Http::withUserAgent($this->userAgent)
                ->timeout(15)
                ->get("https://www.reddit.com/r/{$subreddit}/search.json", [
                    'q' => $query,
                    'sort' => 'new',
                    'limit' => 25,
                    't' => 'month',
                    'restrict_sr' => 'true',
                    'type' => 'link',
                ]);
        }

        if (! $response->successful()) {
            return [];
        }

        return collect($response->json('data.children', []))
            ->map(fn ($child) => $child['data'] ?? null)
            ->filter()
            ->filter(fn ($post) => $this->isRelevant($post))
            ->map(fn ($post) => [
                'id' => $post['id'],
                'author' => $post['author'] ?? 'Anonymous',
                'title' => $post['title'] ?? '',
                'selftext' => $post['selftext'] ?? '',
                'subreddit' => $post['subreddit'] ?? $subreddit,
                'created_utc' => (int) ($post['created_utc'] ?? time()),
                'url' => 'https://reddit.com'.$post['permalink'],
                'score' => (int) ($post['score'] ?? 0),
            ])
            ->values()
            ->all();
    }

    private function getAccessToken(): ?string
    {
        $clientId = config('services.reddit.client_id');
        $clientSecret = config('services.reddit.client_secret');

        if (! $clientId || ! $clientSecret) {
            return null;
        }

        $response = Http::withUserAgent($this->userAgent)
            ->withBasicAuth($clientId, $clientSecret)
            ->timeout(15)
            ->asForm()
            ->post('https://www.reddit.com/api/v1/access_token', [
                'grant_type' => 'client_credentials',
            ]);

        return $response->successful() ? $response->json('access_token') : null;
    }

    private function isRelevant(array $post): bool
    {
        if (in_array($post['author'] ?? '', ['[deleted]', 'AutoModerator'])) {
            return false;
        }

        $text = strtolower(($post['title'] ?? '').' '.($post['selftext'] ?? ''));

        $condoTerms = ['condo', 'condominium', '1br', '2br', '3br', 'studio unit', 'bgc', 'makati', 'ortigas', 'taguig', 'pasig'];

        return collect($condoTerms)->contains(fn ($t) => str_contains($text, $t))
            && strlen(trim(($post['title'] ?? '').' '.($post['selftext'] ?? ''))) >= 30;
    }
}
