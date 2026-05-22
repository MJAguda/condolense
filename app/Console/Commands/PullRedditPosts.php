<?php

namespace App\Console\Commands;

use App\Actions\PullRedditPostsAction;
use Illuminate\Console\Command;

class PullRedditPosts extends Command
{
    protected $signature = 'postdata:download:reddit {--no-classify : Store posts without running AI classification}';

    protected $description = 'Pull condo-related posts from Reddit (r/phinvest, r/Philippines, r/manila)';

    public function handle(PullRedditPostsAction $action): int
    {
        $this->info('Fetching posts from Reddit...');

        $classifyImmediately = ! $this->option('no-classify');

        if ($classifyImmediately && ! config('services.gemini.api_key')) {
            $this->warn('GEMINI_API_KEY not set - posts will be stored without classification.');
            $classifyImmediately = false;
        }

        if ($classifyImmediately) {
            $this->info('Classifying posts via Gemini (2.5s delay between calls to respect rate limits)...');
        }

        $result = $action->execute($classifyImmediately);

        $this->table(
            ['Pulled', 'Skipped (duplicates)', 'Classified', 'Classification failed'],
            [[$result['pulled'], $result['skipped'], $result['classified'], $result['failed']]]
        );

        if ($result['pulled'] === 0 && $result['skipped'] === 0) {
            $this->warn('No posts returned. Check your internet connection.');

            return self::FAILURE;
        }

        if ($result['failed'] > 0) {
            $this->warn($result['failed'].' post(s) could not be classified (API error or rate limit). Run again later to retry.');
        }

        $this->info('Done. Visit /demo to see the new leads.');

        return self::SUCCESS;
    }
}
