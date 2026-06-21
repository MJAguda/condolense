<?php

namespace App\Actions;

use App\Models\FacebookPage;
use App\Models\MessengerThread;
use App\Models\Unit;
use App\Services\FacebookService;
use Illuminate\Support\Str;

class AutoReplyToClientAction
{
    public function __construct(
        private AnswerContractQueryAction $answer,
        private FacebookService $facebook,
    ) {}

    public function execute(MessengerThread $thread, FacebookPage $facebookPage): void
    {
        $linkedUnit = $this->findLinkedUnit($thread, $facebookPage->user_id)
            ?? $this->detectUnitFromMessage($thread, $facebookPage->user_id);

        if ($linkedUnit) {
            $reply = $this->answer->execute($thread, $linkedUnit);
        } else {
            $reply = 'Salamat sa inyong mensahe! Para makapag-assist ko po kayo nang tama, '
                   .'paki-ibigay po ang inyong unit number, pangalan ng may-ari, o contract number. '
                   .'Tutulungan ko po kayo agad. 😊';
            $thread->update(['ai_reply' => $reply]);
        }

        $this->facebook->sendMessage(
            pageAccessToken: $facebookPage->page_access_token,
            recipientId: $thread->sender_id,
            text: $reply,
        );
    }

    private function findLinkedUnit(MessengerThread $thread, int $userId): ?Unit
    {
        return MessengerThread::where('user_id', $userId)
            ->where('sender_id', $thread->sender_id)
            ->whereNotNull('unit_id')
            ->with('unit.project')
            ->latest()
            ->first()
            ?->unit;
    }

    private function detectUnitFromMessage(MessengerThread $thread, int $userId): ?Unit
    {
        $message = Str::lower($thread->message);

        $units = Unit::whereHas('project', fn ($q) => $q->where('user_id', $userId))
            ->with('project')
            ->get();

        foreach ($units as $unit) {
            if ($this->messageMatchesUnit($message, $unit)) {
                $thread->update(['unit_id' => $unit->id]);

                return $unit;
            }
        }

        return null;
    }

    private function messageMatchesUnit(string $message, Unit $unit): bool
    {
        $candidates = array_filter([
            $unit->unit_number,
            $unit->contract_number,
            $unit->owner_name,
            $unit->project->name ?? null,
        ]);

        foreach ($candidates as $candidate) {
            if (Str::contains($message, Str::lower($candidate))) {
                return true;
            }
        }

        return false;
    }
}
