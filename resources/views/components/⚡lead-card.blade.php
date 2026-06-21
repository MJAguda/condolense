<?php

use App\Actions\DraftOutreachAction;
use App\Actions\MatchLeadToUnitsAction;
use App\Exceptions\GroqRateLimitException;
use App\Models\Lead;
use App\Models\Post;
use App\Services\FacebookService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public Lead $lead;

    public ?Post $post = null;

    public bool $drafting = false;

    public bool $showDraft = false;

    public string $draftedMessage = '';

    public string $aiError = '';

    public bool $sending = false;

    public string $sendResult = '';

    public int $sendErrorCode = 0;

    public string $conversationUrl = '';

    public string $followUpAt = '';

    public string $followUpNote = '';

    public function mount(Lead $lead): void
    {
        $this->lead = $lead;
        $this->post = $lead->latestPost;

        if ($lead->drafted_message) {
            $this->draftedMessage = $lead->drafted_message;
            $this->showDraft = true;
        }

        $this->followUpAt = $lead->follow_up_at?->format('Y-m-d') ?? '';
        $this->followUpNote = $lead->follow_up_note ?? '';
    }

    public function updateTemperature(string $temperature): void
    {
        if (! in_array($temperature, ['cold', 'warm', 'hot', ''])) {
            return;
        }

        $this->lead->update(['temperature' => $temperature ?: null]);
        $this->lead->refresh();
    }

    public function saveFollowUp(): void
    {
        $this->lead->update([
            'follow_up_at' => $this->followUpAt ? Carbon::parse($this->followUpAt) : null,
            'follow_up_note' => $this->followUpNote ?: null,
        ]);
        $this->lead->refresh();
        $this->followUpAt = $this->lead->follow_up_at?->format('Y-m-d') ?? '';
    }

    #[Computed]
    public function matchedUnits(): Collection
    {
        if (! $this->post) {
            return new Collection;
        }

        return app(MatchLeadToUnitsAction::class)->execute($this->post, auth()->user());
    }

    public function redraftWithUnit(int $unitId, DraftOutreachAction $action): void
    {
        if (! $this->post) {
            return;
        }

        $unit = $this->matchedUnits->firstWhere('id', $unitId);

        if (! $unit) {
            return;
        }

        $this->aiError = '';
        $this->drafting = true;

        try {
            $lead = $action->execute($this->post, auth()->user(), $unit);
            $this->lead = $lead;
            $this->draftedMessage = $lead->drafted_message ?? '';
            $this->showDraft = true;
        } catch (GroqRateLimitException $e) {
            $this->aiError = $e->getMessage();
        } catch (Throwable $e) {
            $this->aiError = 'Error drafting message: '.$e->getMessage();
        } finally {
            $this->drafting = false;
        }
    }

    public function draft(DraftOutreachAction $action): void
    {
        if (! $this->post) {
            return;
        }

        $this->aiError = '';
        $this->drafting = true;

        try {
            $lead = $action->execute($this->post, auth()->user());
            $this->lead = $lead;
            $this->draftedMessage = $lead->drafted_message ?? '';
            $this->showDraft = true;

            if (is_null($this->lead->read_at)) {
                $this->lead->update(['read_at' => now()]);
                $this->dispatch('lead-read');
            }
        } catch (GroqRateLimitException $e) {
            $this->aiError = $e->getMessage();
        } catch (Throwable $e) {
            $this->aiError = 'Error drafting message: '.$e->getMessage();
        } finally {
            $this->drafting = false;
        }
    }

    public function sendFacebookReply(FacebookService $facebook): void
    {
        if (! $this->post || ! $this->draftedMessage) {
            return;
        }

        $agent = auth()->user();

        if (! $agent->facebook_page_access_token) {
            $this->sendResult = 'error:Connect your Facebook Page at /profile first.';

            return;
        }

        $commentId = str_replace('facebook_comment_', '', $this->post->source_id ?? '');

        if (! $commentId) {
            $this->sendResult = 'error:Cannot resolve the comment ID for this post.';

            return;
        }

        $this->sending = true;
        $this->sendErrorCode = 0;

        try {
            $errorCode = $facebook->sendPrivateReply($agent->facebook_page_access_token, $commentId, $this->draftedMessage);

            if ($errorCode === 0) {
                $this->sendResult = 'sent';

                if (is_null($this->lead->read_at)) {
                    $this->lead->update(['read_at' => now()]);
                    $this->dispatch('lead-read');
                }

                if ($this->lead->status === 'new') {
                    $this->lead->update(['status' => 'contacted']);
                    $this->lead->refresh();
                }
            } else {
                $this->sendErrorCode = $errorCode;

                if ($errorCode === 10900) {
                    $senderId = $this->post?->facebook_sender_id;
                    $this->conversationUrl = $senderId
                        ? 'https://business.facebook.com/latest/inbox/messenger/?selected_item_id='.$senderId
                        : 'https://business.facebook.com/latest/inbox/all/';
                }

                $this->sendResult = 'error:'.match ($errorCode) {
                    10900 => 'You already sent a private message to this person from this comment.',
                    200 => 'Your Facebook Page does not have permission to send Messenger messages. Go to /profile, disconnect your Page, and reconnect to grant the pages_messaging permission.',
                    190 => 'Your Facebook Page access token has expired. Go to /profile and reconnect your Page to get a fresh token.',
                    10 => 'Your Facebook app does not have the pages_messaging permission approved. Check your app settings in Meta for Developers.',
                    4 => 'You have hit Facebook\'s messaging rate limit. Please wait a few minutes before trying again.',
                    default => 'Facebook returned an unexpected error. Please try again or check your Page connection at /profile.',
                };
            }
        } catch (Throwable $e) {
            $this->sendResult = 'error:'.$e->getMessage();
        } finally {
            $this->sending = false;
        }
    }

    public function sendAnyway(FacebookService $facebook): void
    {
        if (! $this->post || ! $this->draftedMessage) {
            return;
        }

        $senderId = $this->post->facebook_sender_id;

        if (! $senderId) {
            $this->sendResult = 'error:Sender ID not available for this post. Re-pull Facebook posts to capture it.';
            $this->sendErrorCode = 0;

            return;
        }

        $agent = auth()->user();
        $this->sending = true;

        try {
            $sent = $facebook->sendMessage($agent->facebook_page_access_token, $senderId, $this->draftedMessage);

            if ($sent) {
                $this->sendResult = 'sent';
                $this->sendErrorCode = 0;

                if (is_null($this->lead->read_at)) {
                    $this->lead->update(['read_at' => now()]);
                    $this->dispatch('lead-read');
                }

                if ($this->lead->status === 'new') {
                    $this->lead->update(['status' => 'contacted']);
                    $this->lead->refresh();
                }
            } else {
                $this->sendResult = 'error:Could not send the message. Please try from your Messenger inbox directly.';
                $this->sendErrorCode = 0;
            }
        } catch (Throwable $e) {
            $this->sendResult = 'error:'.$e->getMessage();
            $this->sendErrorCode = 0;
        } finally {
            $this->sending = false;
        }
    }

    public function updateStatus(string $status): void
    {
        $this->lead->update(['status' => $status]);
        $this->lead->refresh();

        if (is_null($this->lead->read_at)) {
            $this->lead->update(['read_at' => now()]);
            $this->dispatch('lead-read');
        }
    }
};
?>

<div x-data="{ open: false }" class="bg-white rounded-xl border border-gray-200 p-5 hover:border-gray-300 transition">
    @if($post)
    <div class="flex items-start justify-between gap-4">
        {{-- Post content --}}
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="font-semibold text-gray-900 text-sm">{{ $post->author_name }}</span>
                <span class="text-gray-400 text-xs">·</span>
                <span class="text-gray-400 text-xs">{{ $post->posted_at->diffForHumans() }}</span>
                <span class="text-gray-400 text-xs">·</span>
                <span class="inline-flex items-center gap-1 text-gray-400 text-xs">
                    @if($post->source === 'form')
                        Submitted
                    @else
                        {{ ucfirst($post->source) }}
                    @endif
                </span>

                @if($lead->temperature)
                    @php
                        $tempStyle = match($lead->temperature) {
                            'hot'  => 'background:#fee2e2;color:#991b1b;',
                            'warm' => 'background:#fef3c7;color:#92400e;',
                            'cold' => 'background:#dbeafe;color:#1e40af;',
                        };
                    @endphp
                    <span style="font-size:0.6875rem;font-weight:600;padding:0.15rem 0.5rem;border-radius:999px;{{ $tempStyle }}">
                        {{ ucfirst($lead->temperature) }}
                    </span>
                @endif

                @if($lead->posts->count() > 1)
                    <button x-on:click="open = !open"
                            class="inline-flex items-center gap-1 text-xs bg-indigo-50 text-indigo-600 hover:bg-indigo-100 px-2 py-0.5 rounded-full transition">
                        <span x-text="open ? 'Hide messages' : '{{ $lead->posts->count() }} messages ▼'">{{ $lead->posts->count() }} messages ▼</span>
                    </button>
                @endif

                @if($post->sourceUrl())
                    <a href="{{ $post->sourceUrl() }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       onclick="fetch('{{ route('leads.read', $lead) }}').then(r => r.json()).then(d => window.dispatchEvent(new CustomEvent('lead-read', { detail: d })))"
                       class="text-xs text-indigo-500 hover:text-indigo-700 font-medium">
                        View Original ↗
                    </a>
                @endif
            </div>

            <p class="text-gray-700 text-sm leading-relaxed mb-3">{{ $post->content }}</p>

            {{-- Collapsible: all messages from this person --}}
            @if($lead->posts->count() > 1)
                <div x-show="open"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display:none"
                     class="mb-3 border border-gray-100 rounded-lg divide-y divide-gray-100 max-h-72 overflow-y-auto">
                    @foreach($lead->posts as $p)
                        <div class="px-3 py-2.5 {{ $p->id === $post->id ? 'bg-indigo-50' : 'bg-white' }}">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-xs text-gray-400">{{ $p->posted_at->diffForHumans() }}</span>
                                @if($p->id === $post->id)
                                    <span class="text-xs text-indigo-500 font-medium">latest</span>
                                @endif
                            </div>
                            <p class="text-sm text-gray-700 leading-relaxed">{{ $p->content }}</p>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- AI tags --}}
            @if($post->isClassified())
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach(($post->ai_locations ?? []) as $loc)
                        <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded-full">{{ $loc }}</span>
                    @endforeach

                    @if($post->ai_unit_type)
                        <span class="bg-purple-50 text-purple-700 px-2 py-0.5 rounded-full">{{ strtoupper($post->ai_unit_type) }}</span>
                    @endif

                    @if($post->ai_budget_min || $post->ai_budget_max)
                        <span class="bg-green-50 text-green-700 px-2 py-0.5 rounded-full">
                            @if($post->ai_budget_min && $post->ai_budget_max)
                                ₱{{ number_format($post->ai_budget_min / 1000000, 1) }}M – ₱{{ number_format($post->ai_budget_max / 1000000, 1) }}M
                            @elseif($post->ai_budget_max)
                                Up to ₱{{ number_format($post->ai_budget_max / 1000000, 1) }}M
                            @else
                                From ₱{{ number_format($post->ai_budget_min / 1000000, 1) }}M
                            @endif
                        </span>
                    @endif

                    @if($post->ai_urgency)
                        <span class="{{ match($post->ai_urgency) { 'high' => 'bg-red-50 text-red-700', 'medium' => 'bg-yellow-50 text-yellow-700', default => 'bg-gray-50 text-gray-500' } }} px-2 py-0.5 rounded-full">
                            {{ ucfirst($post->ai_urgency) }} urgency
                        </span>
                    @endif
                </div>
            @endif

            @if($post->ai_profile)
                <p class="text-xs text-gray-400 mt-2 italic">{{ $post->ai_profile }}</p>
            @endif
        </div>

        {{-- Score badge --}}
        <div class="flex-shrink-0 text-center">
            @php
                $score = $post->ai_score;
                $badgeColor = $score >= 80
                    ? 'bg-green-100 text-green-800'
                    : ($score >= 60
                        ? 'bg-yellow-100 text-yellow-800'
                        : ($score >= 40 ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-500'));
                $signalColor = match($post->ai_signal) {
                    'buyer' => 'text-green-600',
                    'seller' => 'text-blue-600',
                    'noise' => 'text-gray-400',
                    default => 'text-gray-300',
                };
            @endphp
            <div class="w-14 h-14 rounded-full {{ $badgeColor }} flex flex-col items-center justify-center font-bold">
                <span class="text-lg leading-none">{{ $score }}</span>
                <span class="text-xs font-normal leading-none mt-0.5">score</span>
            </div>
            <span class="text-xs {{ $signalColor }} mt-1 block">{{ ucfirst($post->ai_signal) }}</span>
        </div>
    </div>

    {{-- Actions --}}
    <div class="mt-4 pt-4 border-t border-gray-100">
        @if($aiError)
            <p class="mt-2 text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">{{ $aiError }}</p>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <button wire:click="draft"
                    wire:loading.attr="disabled"
                    class="text-sm {{ $showDraft ? 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' : 'bg-indigo-600 text-white hover:bg-indigo-700' }} px-4 py-1.5 rounded-lg transition disabled:opacity-60">
                <span wire:loading.remove wire:target="draft">{{ $showDraft ? 'Redraft' : 'Draft Outreach' }}</span>
                <span wire:loading wire:target="draft">Drafting...</span>
            </button>

            {{-- Platform message button --}}
            @if($post->source === 'facebook' && $showDraft && $draftedMessage)
                <button wire:click="sendFacebookReply"
                        wire:loading.attr="disabled"
                        wire:target="sendFacebookReply"
                        class="inline-flex items-center gap-1.5 text-sm border border-blue-200 text-blue-700 hover:bg-blue-50 px-3 py-1.5 rounded-lg transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="sendFacebookReply" style="display:inline-flex;align-items:center;gap:6px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" style="flex-shrink:0;">
                            <path d="M12 2C6.477 2 2 6.145 2 11.259c0 2.928 1.42 5.538 3.64 7.25V22l3.33-1.832A10.7 10.7 0 0 0 12 20.517c5.523 0 10-4.144 10-9.258C22 6.144 17.523 2 12 2Zm1.007 12.464-2.55-2.72-4.976 2.72 5.476-5.808 2.613 2.72 4.914-2.72-5.477 5.808Z"/>
                        </svg>
                        Send via Messenger
                    </span>
                    <span wire:loading wire:target="sendFacebookReply">Sending...</span>
                </button>
            @endif

            <select wire:change="updateStatus($event.target.value)"
                    class="text-sm border border-gray-200 rounded-lg px-2 py-1.5 text-gray-700">
                @foreach(['new' => 'New', 'contacted' => 'Contacted', 'replied' => 'Replied', 'qualified' => 'Qualified', 'converted' => 'Converted', 'dismissed' => 'Dismissed'] as $val => $lbl)
                    <option value="{{ $val }}" @selected($lead->status === $val)>{{ $lbl }}</option>
                @endforeach
            </select>

            <select wire:change="updateTemperature($event.target.value)"
                    class="text-sm border border-gray-200 rounded-lg px-2 py-1.5 text-gray-700">
                <option value="" @selected(! $lead->temperature)>— Temp —</option>
                <option value="cold" @selected($lead->temperature === 'cold')>🔵 Cold</option>
                <option value="warm" @selected($lead->temperature === 'warm')>🟡 Warm</option>
                <option value="hot"  @selected($lead->temperature === 'hot')>🔴 Hot</option>
            </select>
        </div>

        {{-- Follow-up scheduling --}}
        <div class="mt-3 flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs text-gray-400 mb-1">Follow-up date</label>
                @php $isOverdue = $lead->follow_up_at && $lead->follow_up_at->lt(now()->startOfDay()); @endphp
                <input type="date" wire:model="followUpAt"
                       class="text-sm border rounded-lg px-2 py-1.5 text-gray-700"
                       style="{{ $isOverdue ? 'border-color:#ef4444;color:#dc2626;' : 'border-color:#e5e7eb;' }}">
            </div>
            <div class="flex-1 min-w-40">
                <label class="block text-xs text-gray-400 mb-1">Follow-up note</label>
                <input type="text" wire:model="followUpNote" placeholder="e.g. Call to confirm viewing"
                       class="w-full text-sm border border-gray-200 rounded-lg px-2 py-1.5 text-gray-700">
            </div>
            <button wire:click="saveFollowUp" class="text-sm border border-gray-200 text-gray-600 hover:bg-gray-50 px-3 py-1.5 rounded-lg transition">
                Save
            </button>
            @if($isOverdue)
                <span class="text-xs font-semibold" style="color:#dc2626;">Overdue</span>
            @endif
        </div>

        @if($showDraft && $draftedMessage)
            <div class="mt-3 bg-indigo-50 border border-indigo-100 rounded-lg p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-semibold text-indigo-700 uppercase tracking-wide">AI Draft</span>
                    <button onclick="
                        const p = this.closest('.bg-indigo-50').querySelector('p');
                        navigator.clipboard.writeText(p.innerText);
                        this.textContent = 'Copied!';
                        setTimeout(() => this.textContent = 'Copy', 2000);
                    " class="text-xs text-indigo-600 hover:text-indigo-800">Copy</button>
                </div>
                <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $draftedMessage }}</p>
            </div>
        @endif

        @if($sendResult === 'sent')
            <p class="mt-2 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-3 py-2">
                Message sent via Facebook Messenger. Lead status updated to Contacted.
            </p>
        @elseif($sendErrorCode === 10900)
            <div class="mt-2 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
                <p class="text-sm text-amber-800 mb-3">{{ substr($sendResult, 6) }} The conversation is already open in your Messenger inbox.</p>
                <div class="flex flex-wrap gap-2">
                    <button wire:click="sendAnyway"
                            wire:loading.attr="disabled"
                            wire:target="sendAnyway"
                            class="inline-flex items-center gap-1.5 text-sm bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg transition disabled:opacity-60">
                        <span wire:loading.remove wire:target="sendAnyway">Send Anyway</span>
                        <span wire:loading wire:target="sendAnyway">Sending...</span>
                    </button>
                    <a href="{{ $conversationUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 text-sm border border-gray-300 text-gray-700 hover:bg-gray-50 px-3 py-1.5 rounded-lg transition">
                        Check Conversation ↗
                    </a>
                </div>
            </div>
        @elseif(str_starts_with($sendResult, 'error:'))
            <p class="mt-2 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                {{ substr($sendResult, 6) }}
            </p>
        @endif

        @if($this->matchedUnits->isNotEmpty())
            <div class="mt-3 border border-emerald-100 rounded-lg overflow-hidden">
                <div class="bg-emerald-50 px-3 py-2">
                    <span class="text-xs font-semibold text-emerald-700 uppercase tracking-wide">Matching Units ({{ $this->matchedUnits->count() }})</span>
                </div>
                <div class="divide-y divide-gray-100">
                    @foreach($this->matchedUnits as $unit)
                        <div class="flex items-center justify-between gap-3 px-3 py-2 bg-white hover:bg-gray-50 transition">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="inline-flex items-center bg-purple-50 text-purple-700 text-xs px-2 py-0.5 rounded-full font-medium flex-shrink-0">{{ $unit->unitTypeLabel() }}</span>
                                <div class="min-w-0">
                                    <span class="text-sm font-medium text-gray-800 truncate block">{{ $unit->project->name }}</span>
                                    <span class="text-xs text-gray-400 truncate block">{{ $unit->project->location }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="text-sm font-semibold text-emerald-700">₱{{ number_format($unit->total_contract_price / 1_000_000, 1) }}M</span>
                                <button wire:click="redraftWithUnit({{ $unit->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="redraftWithUnit({{ $unit->id }})"
                                        class="text-xs text-indigo-600 hover:text-indigo-800 border border-indigo-200 hover:border-indigo-400 px-2 py-0.5 rounded transition disabled:opacity-50">
                                    <span wire:loading.remove wire:target="redraftWithUnit({{ $unit->id }})">Offer this unit</span>
                                    <span wire:loading wire:target="redraftWithUnit({{ $unit->id }})">Drafting...</span>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
    @endif
</div>
