<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class RedditService
{
    private string $userAgent = 'php:condolense:v1.0 (hackathon demo, read-only public posts)';

    /**
     * Fetch condo-related posts from Metro Manila subreddits using the public JSON API.
     * No OAuth or API credentials required — public posts only.
     *
     * @return array<int, array{id: string, author: string, title: string, selftext: string, subreddit: string, created_utc: int, url: string, score: int}>
     */
    public function fetchCondoPosts(): array
    {
        $posts = [];

        foreach ($this->subreddits() as $subreddit) {
            foreach ($this->searchQueries() as $query) {
                $results = $this->search($subreddit, $query);
                $posts = array_merge($posts, $results);

                // Public API allows ~1 req/sec without credentials
                usleep(1_100_000);
            }
        }

        return $this->deduplicate($posts);
    }

    private function search(string $subreddit, string $query): array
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

    private function subreddits(): array
    {
        return ['phinvest', 'Philippines', 'manila'];
    }

    private function searchQueries(): array
    {
        return [
            'condo buying',
            'condo looking budget',
            '1BR 2BR studio buy',
        ];
    }

    /** @param array<int, array<string, mixed>> $posts */
    private function deduplicate(array $posts): array
    {
        $seen = [];
        $unique = [];

        foreach ($posts as $post) {
            if (! isset($seen[$post['id']])) {
                $seen[$post['id']] = true;
                $unique[] = $post;
            }
        }

        return $unique;
    }
}
