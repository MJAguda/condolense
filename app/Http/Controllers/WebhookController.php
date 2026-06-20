<?php

namespace App\Http\Controllers;

use App\Actions\AutoReplyToClientAction;
use App\Actions\HandleFacebookFeedWebhookAction;
use App\Models\MessengerThread;
use App\Models\User;
use App\Services\FacebookService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController
{
    public function __construct(private FacebookService $facebook) {}

    public function verify(Request $request): Response
    {
        abort_unless(
            $request->input('hub_mode') === 'subscribe'
            && $request->input('hub_verify_token') === config('services.facebook.webhook_verify_token'),
            403,
        );

        return response($request->input('hub_challenge'))
            ->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, AutoReplyToClientAction $autoReply, HandleFacebookFeedWebhookAction $feedWebhook): Response
    {
        if ($request->input('object') !== 'page') {
            return response('NOT_A_PAGE_EVENT');
        }

        foreach ($request->input('entry', []) as $entry) {
            if (isset($entry['changes'])) {
                $feedWebhook->handle($entry);
            }
            if (isset($entry['messaging'])) {
                $this->processEntry($entry, $autoReply);
            }
        }

        return response('EVENT_RECEIVED');
    }

    private function processEntry(array $entry, AutoReplyToClientAction $autoReply): void
    {
        $pageId = $entry['id'];
        $agent = User::where('facebook_page_id', $pageId)
            ->whereNotNull('facebook_page_access_token')
            ->first();

        if (! $agent) {
            return;
        }

        foreach ($entry['messaging'] ?? [] as $event) {
            $this->processEvent($event, $pageId, $agent, $autoReply);
        }
    }

    private function processEvent(array $event, string $pageId, User $agent, AutoReplyToClientAction $autoReply): void
    {
        $text = $event['message']['text'] ?? null;
        $senderId = $event['sender']['id'] ?? null;
        $messageId = $event['message']['mid'] ?? null;

        if (! $text || ! $senderId || $senderId === $pageId) {
            return;
        }

        if (MessengerThread::where('facebook_message_id', $messageId)->exists()) {
            return;
        }

        $senderName = $this->facebook->getSenderName($agent->facebook_page_access_token, $senderId);

        $thread = MessengerThread::create([
            'user_id' => $agent->id,
            'facebook_thread_id' => $senderId,
            'facebook_message_id' => $messageId,
            'sender_name' => $senderName,
            'sender_id' => $senderId,
            'message' => $text,
            'received_at' => now(),
        ]);

        $autoReply->execute($thread, $agent);
    }
}
