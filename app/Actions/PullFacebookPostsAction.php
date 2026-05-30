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
     * @return array{pulled: int, classified: int, failed: int, quota_exceeded: bool}
     */
    public function execute(bool $classifyImmediately = true): array
    {
        $pulled = 0;
        $classified = 0;
        $failed = 0;
        $quotaExceeded = false;

        // Group agents by page so each page is fetched from the Graph API exactly once,
        // even when multiple agents share the same Facebook page.
        $agentsByPage = User::whereNotNull('facebook_page_id')
            ->whereNotNull('facebook_page_access_token')
            ->get()
            ->groupBy('facebook_page_id');

        foreach ($agentsByPage as $pageId => $agents) {
            if ($quotaExceeded) {
                break;
            }

            $primaryAgent = $agents->first();

            $pagePosts = $this->facebook->getPagePosts(
                $pageId,
                $primaryAgent->facebook_page_access_token,
            );

            foreach ($pagePosts as $pagePost) {
                $comments = $this->facebook->getPostComments(
                    $pagePost['id'],
                    $primaryAgent->facebook_page_access_token,
                );

                foreach ($comments as $comment) {
                    if (strlen(trim($comment['content'])) < 30) {
                        continue;
                    }

                    $sourceId = "facebook_comment_{$comment['id']}";

                    // Create or update one Post record per agent sharing this page.
                    foreach ($agents as $agent) {
                        if ($quotaExceeded) {
                            break 3;
                        }

                        $post = Post::updateOrCreate(
                            ['source_id' => $sourceId, 'user_id' => $agent->id],
                            [
                                'source' => 'facebook',
                                'source_url' => $comment['permalink_url'] ?? null,
                                'facebook_sender_id' => $comment['author_id'] ?? null,
                                'author_name' => $comment['author_name'],
                                'content' => $comment['content'],
                                'posted_at' => Carbon::createFromTimestamp($comment['posted_at']),
                            ]
                        );

                        $isNew = $post->wasRecentlyCreated;

                        if ($isNew) {
                            $pulled++;
                        }

                        $shouldClassify = $classifyImmediately && ! $quotaExceeded
                            && ($isNew || $post->ai_signal === 'unclassified');

                        if ($shouldClassify) {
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
                }
            }
        }

        return [...compact('pulled', 'classified', 'failed'), 'quota_exceeded' => $quotaExceeded];
    }
}
