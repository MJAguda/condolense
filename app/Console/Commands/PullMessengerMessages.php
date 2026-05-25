<?php

namespace App\Console\Commands;

use App\Actions\PullMessengerAction;
use App\Models\User;
use Illuminate\Console\Command;

class PullMessengerMessages extends Command
{
    protected $signature = 'messages:pull:messenger {--user= : Agent user ID to attribute pulled messages to (defaults to first user)}';

    protected $description = 'Pull incoming Messenger messages from the connected Facebook Page inbox';

    public function handle(PullMessengerAction $action): int
    {
        $userId = $this->option('user');
        $agent = $userId
            ? User::findOrFail($userId)
            : User::first();

        if (! $agent) {
            $this->warn('No users found. Create an account first at /register.');

            return self::FAILURE;
        }

        if (! $agent->facebook_page_access_token || ! $agent->facebook_page_id) {
            $this->warn("User [{$agent->name}] has not connected a Facebook Page. Visit /profile to connect.");

            return self::FAILURE;
        }

        $this->info("Pulling Messenger messages for page: {$agent->facebook_page_name} ({$agent->facebook_page_id})");

        $result = $action->execute($agent);

        $this->table(
            ['Pulled', 'Skipped (duplicates)'],
            [[$result['pulled'], $result['skipped']]],
        );

        if ($result['pulled'] === 0 && $result['skipped'] === 0) {
            $this->warn('No messages found. Verify FACEBOOK_PAGE_ID and FACEBOOK_PAGE_ACCESS_TOKEN are correct and the Page has incoming Messenger messages.');

            return self::FAILURE;
        }

        $this->info('Done. Visit /messenger to view and reply to messages.');

        return self::SUCCESS;
    }
}
