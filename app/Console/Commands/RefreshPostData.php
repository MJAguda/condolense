<?php

namespace App\Console\Commands;

use App\Actions\PullFacebookPostsAction;
use App\Actions\PullRedditPostsAction;
use App\Actions\PullTelegramPostsAction;
use Illuminate\Console\Command;

class RefreshPostData extends Command
{
    protected $signature = 'postdata:refresh {--no-classify : Store posts without running AI classification}';

    protected $description = 'Pull condo-related posts from all configured platforms (Reddit + Telegram + Facebook)';

    public function handle(PullRedditPostsAction $reddit, PullTelegramPostsAction $telegram, PullFacebookPostsAction $facebook): int
    {
        $classifyImmediately = ! $this->option('no-classify');

        if ($classifyImmediately && ! config('services.groq.api_key')) {
            $this->warn('GROQ_API_KEY not set - posts will be stored without classification.');
            $classifyImmediately = false;
        }

        if ($classifyImmediately) {
            $this->info('Classifying posts via Groq (2.5s delay between calls to respect rate limits)...');
        }

        $this->info('--- Reddit ---');
        $redditResult = $reddit->execute($classifyImmediately);
        $this->table(
            ['Pulled', 'Skipped (duplicates)', 'Classified', 'Classification failed'],
            [[$redditResult['pulled'], $redditResult['skipped'], $redditResult['classified'], $redditResult['failed']]]
        );

        $this->info('--- Telegram ---');
        $telegramResult = $telegram->execute($classifyImmediately);
        $this->table(
            ['Pulled', 'Skipped (duplicates)', 'Classified', 'Classification failed'],
            [[$telegramResult['pulled'], $telegramResult['skipped'], $telegramResult['classified'], $telegramResult['failed']]]
        );

        $this->info('--- Facebook ---');
        $facebookResult = $facebook->execute($classifyImmediately);
        $this->table(
            ['Pulled', 'Skipped (duplicates)', 'Classified', 'Classification failed'],
            [[$facebookResult['pulled'], $facebookResult['skipped'], $facebookResult['classified'], $facebookResult['failed']]]
        );

        $totalPulled = $redditResult['pulled'] + $telegramResult['pulled'] + $facebookResult['pulled'];
        $totalFailed = $redditResult['failed'] + $telegramResult['failed'] + $facebookResult['failed'];
        $anyQuotaExceeded = $redditResult['quota_exceeded'] || $telegramResult['quota_exceeded'] || $facebookResult['quota_exceeded'];

        $this->info("Done. {$totalPulled} new post(s) pulled across all platforms. Visit /leads to see the new leads.");

        if ($anyQuotaExceeded) {
            $this->error('Groq daily token quota reached. Posts were stored but not classified. Run again tomorrow or upgrade your Groq plan.');

            return self::FAILURE;
        }

        if ($totalFailed > 0) {
            $this->warn("{$totalFailed} post(s) could not be classified. Run again later to retry.");
        }

        return self::SUCCESS;
    }
}
