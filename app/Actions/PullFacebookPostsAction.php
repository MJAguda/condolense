<?php

namespace App\Actions;

use App\Models\Post;
use App\Services\FacebookService;
use Carbon\Carbon;

class PullFacebookPostsAction
{
    public function __construct(
        private FacebookService $facebook,
        private ClassifyPostAction $classify,
    ) {}

    /**
     * @return array{pulled: int, skipped: int, classified: int, failed: int}
     */
    public function execute(bool $classifyImmediately = true): array
    {
        $pages = config('postimporter.facebook.pages', []);

        $appToken = $this->facebook->getAppAccessToken(
            config('services.facebook.business_app_id', ''),
            config('services.facebook.business_app_secret', ''),
        );

        $pulled = 0;
        $skipped = 0;
        $classified = 0;
        $failed = 0;

        foreach ($pages as $page => $pageConfig) {
            $accessToken = $pageConfig['access_token'] ?? $appToken;

            if (empty($accessToken)) {
                continue;
            }

            $rawPosts = $this->facebook->getPagePosts($page, $accessToken);

            foreach ($rawPosts as $raw) {
                $sourceId = "facebook_{$raw['page']}_{$raw['id']}";

                if (Post::where('source_id', $sourceId)->exists()) {
                    $skipped++;

                    continue;
                }

                if (! $this->isRelevant($raw['content'])) {
                    continue;
                }

                $post = Post::create([
                    'source' => 'facebook',
                    'source_id' => $sourceId,
                    'source_url' => $raw['url'],
                    'author_name' => "@{$raw['page']}",
                    'content' => $raw['content'],
                    'posted_at' => Carbon::createFromTimestamp($raw['posted_at']),
                ]);

                $pulled++;

                if ($classifyImmediately) {
                    try {
                        $this->classify->execute($post);
                        $classified++;
                        // Stay under Groq free tier: 30 RPM → 1 req per 2.5s
                        usleep(2_500_000);
                    } catch (\Throwable) {
                        $failed++;
                    }
                }
            }
        }

        return compact('pulled', 'skipped', 'classified', 'failed');
    }

    private function isRelevant(string $content): bool
    {
        $text = strtolower($content);
        $condoTerms = ['condo', 'condominium', '1br', '2br', '3br', 'studio unit', 'bgc', 'makati', 'ortigas', 'taguig', 'pasig'];

        return collect($condoTerms)->contains(fn ($t) => str_contains($text, $t))
            && strlen(trim($content)) >= 30;
    }
}
