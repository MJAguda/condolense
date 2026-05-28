<?php

namespace App\Console\Commands;

use App\Actions\PullRedditPostsAction;
use Illuminate\Console\Command;

class PullRedditPosts extends Command
{
    protected $signature = 'postdata:pull:reddit {--no-classify : Store posts without running AI classification}';

    protected $description = 'Pull condo-related posts from Reddit (r/phinvest, r/Philippines, r/manila)';

    public function handle(PullRedditPostsAction $action): int
    {
        $this->info('Fetching posts from Reddit...');

        $classifyImmediately = ! $this->option('no-classify');

        if ($classifyImmediately && ! config('services.groq.api_key')) {
            $this->warn('GROQ_API_KEY not set - posts will be stored without classification.');
            $classifyImmediately = false;
        }

        if ($classifyImmediately) {
            $this->info('Classifying posts via Groq (2s delay between calls to respect rate limits)...');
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
