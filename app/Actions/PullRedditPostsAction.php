<?php

namespace App\Actions;

use App\Exceptions\GroqRateLimitException;
use App\Models\Post;
use App\Services\RedditService;
use Carbon\Carbon;

class PullRedditPostsAction
{
    public function __construct(
        private RedditService $reddit,
        private ClassifyPostAction $classify,
    ) {}

    /**
     * @return array{pulled: int, skipped: int, classified: int, failed: int, quota_exceeded: bool}
     */
    public function execute(bool $classifyImmediately = true): array
    {
        $subreddits = config('postimporter.reddit.subreddits', []);
        $defaultQueries = config('postimporter.reddit.default_queries', []);

        $rawPosts = [];

        foreach ($subreddits as $subreddit => $subredditConfig) {
            $queries = $subredditConfig['queries'] ?? $defaultQueries;

            foreach ($queries as $query) {
                $results = $this->reddit->search($subreddit, $query);
                $rawPosts = array_merge($rawPosts, $results);

                // Public API allows ~1 req/sec without credentials
                usleep(1_100_000);
            }
        }

        $rawPosts = $this->deduplicate($rawPosts);

        $pulled = 0;
        $skipped = 0;
        $classified = 0;
        $failed = 0;
        $quotaExceeded = false;

        foreach ($rawPosts as $raw) {
            $content = trim($raw['title']."\n\n".$raw['selftext']);
            $sourceId = 'reddit_'.$raw['id'];

            $existingPost = Post::where('source_id', $sourceId)->first();

            if ($existingPost) {
                if ($classifyImmediately && ! $quotaExceeded && $existingPost->ai_signal === 'unclassified') {
                    try {
                        $this->classify->execute($existingPost);
                        $classified++;
                        usleep(2_500_000);
                    } catch (GroqRateLimitException) {
                        $quotaExceeded = true;
                    } catch (\Throwable) {
                        $failed++;
                    }
                } else {
                    $skipped++;
                }

                continue;
            }

            $post = Post::create([
                'source' => 'reddit',
                'source_id' => $sourceId,
                'source_url' => $raw['url'],
                'author_name' => $raw['author'],
                'content' => $content,
                'posted_at' => Carbon::createFromTimestamp($raw['created_utc']),
            ]);

            $pulled++;

            if ($classifyImmediately && ! $quotaExceeded) {
                try {
                    $this->classify->execute($post);
                    $classified++;
                    // Stay under Groq free tier: 30 RPM → 1 req per 2.5s
                    usleep(2_500_000);
                } catch (GroqRateLimitException) {
                    $quotaExceeded = true;
                } catch (\Throwable) {
                    $failed++;
                }
            }
        }

        return [...compact('pulled', 'skipped', 'classified', 'failed'), 'quota_exceeded' => $quotaExceeded];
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
