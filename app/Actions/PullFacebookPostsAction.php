<?php

namespace App\Actions;

use App\Exceptions\GroqRateLimitException;
use App\Models\Post;
use App\Models\User;
use App\Services\FacebookService;
use Carbon\Carbon;

class PullFacebookPostsAction
{
    public function __construct(
        private FacebookService $facebook,
        private ClassifyPostAction $classify,
    ) {}

    /**
     * @return array{pulled: int, skipped: int, classified: int, failed: int, quota_exceeded: bool}
     */
    public function execute(bool $classifyImmediately = true): array
    {
        $pulled = 0;
        $skipped = 0;
        $classified = 0;
        $failed = 0;
        $quotaExceeded = false;

        User::whereNotNull('facebook_page_id')
            ->whereNotNull('facebook_page_access_token')
            ->chunkById(50, function ($agents) use (&$pulled, &$skipped, &$classified, &$failed, &$quotaExceeded, $classifyImmediately): bool {
                foreach ($agents as $agent) {
                    $pagePosts = $this->facebook->getPagePosts(
                        $agent->facebook_page_id,
                        $agent->facebook_page_access_token,
                    );

                    foreach ($pagePosts as $pagePost) {
                        $comments = $this->facebook->getPostComments(
                            $pagePost['id'],
                            $agent->facebook_page_access_token,
                        );

                        foreach ($comments as $comment) {
                            if (strlen(trim($comment['content'])) < 30) {
                                continue;
                            }

                            $sourceId = "facebook_comment_{$comment['id']}";

                            $existingPost = Post::where('source_id', $sourceId)->first();

                            if ($existingPost) {
                                if ($classifyImmediately && ! $quotaExceeded && $existingPost->ai_signal === 'unclassified') {
                                    try {
                                        $this->classify->execute($existingPost);
                                        $classified++;
                                        usleep(2_500_000);
                                    } catch (GroqRateLimitException) {
                                        $quotaExceeded = true;

                                        return false;
                                    } catch (\Throwable) {
                                        $failed++;
                                    }
                                } else {
                                    $skipped++;
                                }

                                continue;
                            }

                            $post = Post::create([
                                'user_id' => $agent->id,
                                'source' => 'facebook',
                                'source_id' => $sourceId,
                                'source_url' => $comment['permalink_url'] ?? null,
                                'facebook_sender_id' => $comment['author_id'] ?? null,
                                'author_name' => $comment['author_name'],
                                'content' => $comment['content'],
                                'posted_at' => Carbon::createFromTimestamp($comment['posted_at']),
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

                                    return false;
                                } catch (\Throwable) {
                                    $failed++;
                                }
                            }
                        }
                    }
                }

                return true;
            });

        return [...compact('pulled', 'skipped', 'classified', 'failed'), 'quota_exceeded' => $quotaExceeded];
    }
}
