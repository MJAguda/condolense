<?php

namespace App\Actions;

use App\Models\MessengerThread;
use App\Models\User;
use App\Services\FacebookService;
use Carbon\Carbon;

class PullMessengerAction
{
    public function __construct(private FacebookService $facebook) {}

    /**
     * @return array{pulled: int, skipped: int}
     */
    public function execute(User $agent): array
    {
        $pageId = config('services.facebook.page_id');
        $pageAccessToken = config('services.facebook.page_access_token');

        $messages = $this->facebook->getPageConversations($pageId, $pageAccessToken);

        $pulled = 0;
        $skipped = 0;

        foreach ($messages as $msg) {
            if (MessengerThread::where('facebook_message_id', $msg['message_id'])->exists()) {
                $skipped++;

                continue;
            }

            MessengerThread::create([
                'user_id' => $agent->id,
                'facebook_thread_id' => $msg['thread_id'],
                'facebook_message_id' => $msg['message_id'],
                'sender_name' => $msg['sender_name'],
                'sender_id' => $msg['sender_id'],
                'message' => $msg['message'],
                'received_at' => Carbon::createFromTimestamp($msg['received_at']),
            ]);

            $pulled++;
        }

        return compact('pulled', 'skipped');
    }
}
