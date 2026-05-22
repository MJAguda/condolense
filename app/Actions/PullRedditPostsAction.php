<?php

namespace App\Actions;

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
     * @return array{pulled: int, skipped: int, classified: int, failed: int}
     */
    public function execute(bool $classifyImmediately = true): array
    {
        $rawPosts = $this->reddit->fetchCondoPosts();

        $pulled = 0;
        $skipped = 0;
        $classified = 0;
        $failed = 0;

        foreach ($rawPosts as $raw) {
            $content = trim($raw['title']."\n\n".$raw['selftext']);
            $sourceId = 'reddit_'.$raw['id'];

            if (Post::where('source_id', $sourceId)->exists()) {
                $skipped++;

                continue;
            }

            $post = Post::create([
                'source' => 'reddit',
                'source_id' => $sourceId,
                'author_name' => $raw['author'],
                'content' => $content,
                'posted_at' => Carbon::createFromTimestamp($raw['created_utc']),
                'is_demo' => false,
            ]);

            $pulled++;

            if ($classifyImmediately) {
                try {
                    $this->classify->execute($post);
                    $classified++;
                    // Stay under Gemini free tier: 30 RPM → 1 req per 2.5s
                    usleep(2_500_000);
                } catch (\Throwable) {
                    $failed++;
                }
            }
        }

        return compact('pulled', 'skipped', 'classified', 'failed');
    }
}
