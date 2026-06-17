<?php

namespace App\Console\Commands;

use App\Actions\PullFacebookPostsAction;
use Illuminate\Console\Command;

class RefreshPostData extends Command
{
    protected $signature = 'postdata:refresh {--no-classify : Store posts without running AI classification}';

    protected $description = 'Pull condo-related posts from Facebook';

    public function handle(PullFacebookPostsAction $facebook): int
    {
        $classifyImmediately = ! $this->option('no-classify');

        if ($classifyImmediately && ! config('services.groq.api_key')) {
            $this->warn('GROQ_API_KEY not set - posts will be stored without classification.');
            $classifyImmediately = false;
        }

        if ($classifyImmediately) {
            $this->info('Classifying posts via Groq (2.5s delay between calls to respect rate limits)...');
        }

        $result = $facebook->execute($classifyImmediately);

        $this->table(
            ['Pulled', 'Skipped (duplicates)', 'Classified', 'Classification failed'],
            [[$result['pulled'], $result['skipped'], $result['classified'], $result['failed']]]
        );

        $this->info("Done. {$result['pulled']} new post(s) pulled. Visit /leads to see the new leads.");

        if ($result['quota_exceeded']) {
            $this->error('Groq daily token quota reached. Posts were stored but not classified. Run again tomorrow or upgrade your Groq plan.');

            return self::FAILURE;
        }

        if ($result['failed'] > 0) {
            $this->warn($result['failed'].' post(s) could not be classified. Run again later to retry.');
        }

        return self::SUCCESS;
    }
}
