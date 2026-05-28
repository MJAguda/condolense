<?php

namespace App\Console\Commands;

use App\Actions\PullTelegramPostsAction;
use Illuminate\Console\Command;

class PullTelegramPosts extends Command
{
    protected $signature = 'postdata:pull:telegram {--no-classify : Store posts without running AI classification}';

    protected $description = 'Pull condo-related posts from public Telegram channels';

    public function handle(PullTelegramPostsAction $action): int
    {
        $channels = config('postimporter.telegram.channels', []);

        if (empty($channels)) {
            $this->warn('No Telegram channels configured in config/postimporter.php.');

            return self::FAILURE;
        }

        $this->info('Fetching posts from '.count($channels).' Telegram channel(s)...');

        $classifyImmediately = ! $this->option('no-classify');

        if ($classifyImmediately && ! config('services.groq.api_key')) {
            $this->warn('GROQ_API_KEY not set - posts will be stored without classification.');
            $classifyImmediately = false;
        }

        if ($classifyImmediately) {
            $this->info('Classifying posts via Groq (2.5s delay between calls to respect rate limits)...');
        }

        $result = $action->execute($classifyImmediately);

        $this->table(
            ['Pulled', 'Skipped (duplicates)', 'Classified', 'Classification failed'],
            [[$result['pulled'], $result['skipped'], $result['classified'], $result['failed']]]
        );

        if ($result['pulled'] === 0 && $result['skipped'] === 0) {
            $this->warn('No posts found. Check your channel names in config/postimporter.php.');

            return self::FAILURE;
        }

        if ($result['quota_exceeded']) {
            $this->error('Groq daily token quota reached. Posts were stored but not classified. Run again tomorrow or upgrade your Groq plan.');

            return self::FAILURE;
        }

        if ($result['failed'] > 0) {
            $this->warn($result['failed'].' post(s) could not be classified. Run again later to retry.');
        }

        $this->info('Done. Visit /leads to see the new leads.');

        return self::SUCCESS;
    }
}
