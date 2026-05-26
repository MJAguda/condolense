<?php

namespace App\Actions;

use App\Models\MessengerThread;
use App\Models\User;
use App\Services\FacebookService;

class AutoReplyToClientAction
{
    public function __construct(
        private AnswerContractQueryAction $answer,
        private FacebookService $facebook,
    ) {}

    public function execute(MessengerThread $thread, User $agent): void
    {
        $linkedUnit = MessengerThread::where('user_id', $agent->id)
            ->where('sender_id', $thread->sender_id)
            ->whereNotNull('unit_id')
            ->with('unit.project')
            ->latest()
            ->first()
            ?->unit;

        if ($linkedUnit) {
            $reply = $this->answer->execute($thread, $linkedUnit);
        } else {
            $reply = 'Salamat sa inyong mensahe! Para makapag-assist ko po kayo nang tama, '
                   .'paki-share po ang inyong reservation number o contract number. '
                   .'Tutulungan ko po kayo agad. 😊';
            $thread->update(['ai_reply' => $reply]);
        }

        $this->facebook->sendMessage(
            pageAccessToken: $agent->facebook_page_access_token,
            recipientId: $thread->sender_id,
            text: $reply,
        );
    }
}
