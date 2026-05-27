<?php

namespace App\Actions;

use App\Models\MessengerThread;
use App\Models\Unit;
use App\Models\User;
use App\Services\FacebookService;
use Illuminate\Support\Str;

class AutoReplyToClientAction
{
    public function __construct(
        private AnswerContractQueryAction $answer,
        private FacebookService $facebook,
    ) {}

    public function execute(MessengerThread $thread, User $agent): void
    {
        $linkedUnit = $this->findLinkedUnit($thread, $agent) ?? $this->detectUnitFromMessage($thread, $agent);

        if ($linkedUnit) {
            $reply = $this->answer->execute($thread, $linkedUnit);
        } else {
            $reply = 'Salamat sa inyong mensahe! Para makapag-assist ko po kayo nang tama, '
                   .'paki-ibigay po ang inyong unit number, pangalan ng may-ari, o contract number. '
                   .'Tutulungan ko po kayo agad. 😊';
            $thread->update(['ai_reply' => $reply]);
        }

        $this->facebook->sendMessage(
            pageAccessToken: $agent->facebook_page_access_token,
            recipientId: $thread->sender_id,
            text: $reply,
        );
    }

    private function findLinkedUnit(MessengerThread $thread, User $agent): ?Unit
    {
        return MessengerThread::where('user_id', $agent->id)
            ->where('sender_id', $thread->sender_id)
            ->whereNotNull('unit_id')
            ->with('unit.project')
            ->latest()
            ->first()
            ?->unit;
    }

    private function detectUnitFromMessage(MessengerThread $thread, User $agent): ?Unit
    {
        $message = Str::lower($thread->message);

        $units = Unit::whereHas('project', fn ($q) => $q->where('user_id', $agent->id))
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
