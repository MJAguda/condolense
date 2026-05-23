<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RedditService
{
    private string $userAgent = 'php:condolense:v1.0 (hackathon demo, read-only public posts)';

    /**
     * Search a subreddit for posts matching a query using the public JSON API.
     * No OAuth or API credentials required — public posts only.
     *
     * @return array<int, array{id: string, author: string, title: string, selftext: string, subreddit: string, created_utc: int, url: string, score: int}>
     */
    public function search(string $subreddit, string $query): array
    {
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
