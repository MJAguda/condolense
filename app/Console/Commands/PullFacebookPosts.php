<?php

namespace App\Console\Commands;

use App\Actions\PullFacebookPostsAction;
use App\Models\User;
use Illuminate\Console\Command;

class PullFacebookPosts extends Command
{
    protected $signature = 'postdata:pull:facebook {--no-classify : Store posts without running AI classification}';

    protected $description = 'Pull comments from agents\' connected Facebook Pages and classify as leads';

    public function handle(PullFacebookPostsAction $action): int
    {
        $agentCount = User::whereNotNull('facebook_page_id')
            ->whereNotNull('facebook_page_access_token')
            ->count();

        if ($agentCount === 0) {
            $this->warn('No agents have a connected Facebook Page. Connect one at /profile.');

            return self::FAILURE;
        }

        $this->info("Fetching page comments for {$agentCount} connected agent(s)...");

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
