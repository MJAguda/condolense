<?php

namespace App\Actions;

use App\Exceptions\GroqRateLimitException;
use App\Models\Post;
use App\Services\TelegramService;
use Carbon\Carbon;

class PullTelegramPostsAction
{
    public function __construct(
        private TelegramService $telegram,
        private ClassifyPostAction $classify,
    ) {}

    /**
     * @return array{pulled: int, skipped: int, classified: int, failed: int, quota_exceeded: bool}
     */
    public function execute(bool $classifyImmediately = true): array
    {
        $channels = config('postimporter.telegram.channels', []);

        $pulled = 0;
        $skipped = 0;
        $classified = 0;
        $failed = 0;
        $quotaExceeded = false;

        foreach ($channels as $channel => $channelConfig) {
            $rawPosts = $this->telegram->getChannelPosts($channel);

            foreach ($rawPosts as $raw) {
                $sourceId = "telegram_{$raw['channel']}_{$raw['id']}";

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

                if (! $this->isRelevant($raw['content'])) {
                    continue;
                }

                $post = Post::create([
                    'source' => 'telegram',
                    'source_id' => $sourceId,
                    'source_url' => $raw['url'],
                    'author_name' => "@{$raw['channel']}",
                    'content' => $raw['content'],
                    'posted_at' => Carbon::createFromTimestamp($raw['posted_at']),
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
        }

        return [...compact('pulled', 'skipped', 'classified', 'failed'), 'quota_exceeded' => $quotaExceeded];
    }

    private function isRelevant(string $content): bool
    {
        $text = strtolower($content);
        $condoTerms = ['condo', 'condominium', '1br', '2br', '3br', 'studio unit', 'bgc', 'makati', 'ortigas', 'taguig', 'pasig'];

        return collect($condoTerms)->contains(fn ($t) => str_contains($text, $t))
            && strlen(trim($content)) >= 30;
    }
}
