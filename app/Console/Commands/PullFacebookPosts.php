<?php

namespace App\Console\Commands;

use App\Actions\PullFacebookPostsAction;
use Illuminate\Console\Command;

class PullFacebookPosts extends Command
{
    protected $signature = 'postdata:pull:facebook {--no-classify : Store posts without running AI classification}';

    protected $description = 'Pull condo-related posts from public Facebook pages via the Graph API';

    public function handle(PullFacebookPostsAction $action): int
    {
        $pages = config('postimporter.facebook.pages', []);

        if (empty($pages)) {
            $this->warn('No Facebook pages configured in config/postimporter.php.');

            return self::FAILURE;
        }

        if (! config('services.facebook.business_app_id') || ! config('services.facebook.business_app_secret')) {
            $this->warn('FACEBOOK_APP_ID_BUSINESS or FACEBOOK_APP_SECRET_BUSINESS not set in .env.');

            return self::FAILURE;
        }

        $this->info('Fetching posts from '.count($pages).' Facebook page(s)...');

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
            $this->warn('No posts found. Verify page slugs in config/postimporter.php and that the app has access to those pages.');

            return self::FAILURE;
        }

        if ($result['failed'] > 0) {
            $this->warn($result['failed'].' post(s) could not be classified. Run again later to retry.');
        }

        $this->info('Done. Visit /leads to see the new leads.');

        return self::SUCCESS;
    }
}
