<?php

use App\Actions\AnswerContractQueryAction;
use App\Actions\PullMessengerAction;
use App\Exceptions\GroqRateLimitException;
use App\Models\MessengerThread;
use App\Models\Project;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public bool $pulling = false;

    public ?int $linkingThreadId = null;

    public string $selectedUnitId = '';

    public bool $generatingReplyId = false;

    public ?int $activeGenerating = null;

    #[Computed]
    public function threads(): Collection
    {
        return MessengerThread::where('user_id', auth()->id())
            ->with('unit.project')
            ->latest('received_at')
            ->get();
    }

    /** @return array<int, array{id: int, label: string}> */
    #[Computed]
    public function unitOptions(): array
    {
        return auth()->user()
            ->projects()
            ->with('units')
            ->get()
            ->flatMap(function (Project $project): array {
                return $project->units->map(function (Unit $unit) use ($project): array {
                    $label = "{$project->name} — {$unit->unitTypeLabel()}";
                    if ($unit->unit_number) {
                        $label .= " #{$unit->unit_number}";
                    }

                    return ['id' => $unit->id, 'label' => $label];
                })->all();
            })
            ->all();
    }

    public function pullMessages(PullMessengerAction $action): void
    {
        $this->pulling = true;

        try {
            $result = $action->execute(auth()->user());
            session()->flash('pull_result', "Pulled {$result['pulled']} new message(s), skipped {$result['skipped']} duplicate(s).");
        } catch (Throwable $e) {
            session()->flash('pull_error', 'Error: '.$e->getMessage());
        } finally {
            $this->pulling = false;
            unset($this->threads);
        }
    }

    public function startLinkUnit(int $threadId): void
    {
        $this->linkingThreadId = $threadId;
        $this->selectedUnitId = '';
    }

    public function cancelLink(): void
    {
        $this->linkingThreadId = null;
        $this->selectedUnitId = '';
    }

    public function saveUnitLink(): void
    {
        $this->validate(['selectedUnitId' => ['required', 'integer', 'exists:units,id']]);

        $thread = MessengerThread::findOrFail($this->linkingThreadId);
        abort_if($thread->user_id !== auth()->id(), 403);

        $unit = Unit::findOrFail($this->selectedUnitId);
        abort_if($unit->project->user_id !== auth()->id(), 403);

        $thread->update(['unit_id' => $unit->id]);

        $this->linkingThreadId = null;
        $this->selectedUnitId = '';
        unset($this->threads);
    }

    public function generateReply(int $threadId, AnswerContractQueryAction $action): void
    {
        $thread = MessengerThread::with('unit.project')->findOrFail($threadId);
        abort_if($thread->user_id !== auth()->id(), 403);

        if (! $thread->unit_id) {
            session()->flash('reply_error_'.$threadId, 'Link this message to a unit first so the AI knows which contract to use.');

            return;
        }

        $this->activeGenerating = $threadId;

        try {
            $action->execute($thread, $thread->unit);
        } catch (GroqRateLimitException $e) {
            session()->flash('reply_error_'.$threadId, $e->getMessage());
        } catch (Throwable $e) {
            session()->flash('reply_error_'.$threadId, 'Error: '.$e->getMessage());
        } finally {
            $this->activeGenerating = null;
            unset($this->threads);
        }
    }

    public function unlinkUnit(int $threadId): void
    {
        $thread = MessengerThread::findOrFail($threadId);
        abort_if($thread->user_id !== auth()->id(), 403);
        $thread->update(['unit_id' => null, 'ai_reply' => null]);
        unset($this->threads);
    }
};
?>

<div>
    {{-- Header bar --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            @if(session('pull_result'))
                <span class="text-sm text-green-600">{{ session('pull_result') }}</span>
            @elseif(session('pull_error'))
                <span class="text-sm text-red-600">{{ session('pull_error') }}</span>
            @endif
        </div>
        <div class="flex items-center gap-3">
            @if(!auth()->user()->facebook_page_access_token)
                <a href="{{ route('profile') }}"
                   class="text-xs text-amber-600 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg hover:bg-amber-100 transition">
                    Connect your Facebook Page on your profile to enable pulling →
                </a>
            @else
                <button wire:click="pullMessages"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                    <span wire:loading.remove wire:target="pullMessages">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="inline -mt-0.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        Pull from Facebook
                    </span>
                    <span wire:loading wire:target="pullMessages">Pulling...</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Thread list --}}
    @php $threads = $this->threads; @endphp

    @if($threads->isEmpty())
        <div class="text-center py-16 bg-white rounded-xl border border-gray-200">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="none" viewBox="0 0 24 24" stroke-width="1" stroke="currentColor" class="mx-auto text-gray-300 mb-3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
            </svg>
            <p class="text-gray-400 text-sm">No Messenger messages yet.</p>
            <p class="text-gray-400 text-xs mt-1">Click "Pull from Facebook" to fetch messages from your Page inbox.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($threads as $thread)
                <div class="bg-white rounded-xl border border-gray-200 p-5 hover:border-gray-300 transition">

                    {{-- Sender + time --}}
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 font-bold text-sm flex-shrink-0">
                                {{ strtoupper(substr($thread->sender_name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-gray-900 text-sm">{{ $thread->sender_name }}</p>
                                <p class="text-xs text-gray-400">{{ $thread->received_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <span class="text-xs bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full flex-shrink-0">Messenger</span>
                    </div>

                    {{-- Message --}}
                    <p class="text-gray-700 text-sm leading-relaxed mb-4">{{ $thread->message }}</p>

                    {{-- Linked unit --}}
                    @if($thread->unit)
                        <div class="flex items-center gap-2 mb-4">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" style="flex-shrink:0;color:#6366f1" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                            </svg>
                            <span class="text-xs text-indigo-700 font-medium">
                                {{ $thread->unit->project->name }} — {{ $thread->unit->unitTypeLabel() }}
                                @if($thread->unit->unit_number) #{{ $thread->unit->unit_number }}@endif
                            </span>
                            <button wire:click="unlinkUnit({{ $thread->id }})"
                                    class="text-xs text-gray-400 hover:text-red-500 transition">Unlink</button>
                        </div>
                    @endif

                    {{-- Actions row --}}
                    <div class="flex flex-wrap items-center gap-3">

                        {{-- Link unit or change --}}
                        @if($linkingThreadId === $thread->id)
                            <div class="flex items-center gap-2">
                                <select wire:model="selectedUnitId"
                                        class="text-sm border border-gray-300 rounded-lg px-2 py-1.5 text-gray-700 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                                    <option value="">Select unit...</option>
                                    @foreach($this->unitOptions as $opt)
                                        <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                                <button wire:click="saveUnitLink"
                                        class="text-sm bg-indigo-600 text-white px-3 py-1.5 rounded-lg hover:bg-indigo-700 transition">
                                    Link
                                </button>
                                <button wire:click="cancelLink"
                                        class="text-sm text-gray-500 hover:text-gray-700">Cancel</button>
                            </div>
                        @else
                            <button wire:click="startLinkUnit({{ $thread->id }})"
                                    class="text-sm border border-gray-200 text-gray-600 hover:bg-gray-50 px-3 py-1.5 rounded-lg transition">
                                {{ $thread->unit ? 'Change Unit' : 'Link to Unit' }}
                            </button>
                        @endif

                        {{-- Generate AI reply --}}
                        @if($thread->unit)
                            <button wire:click="generateReply({{ $thread->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="generateReply({{ $thread->id }})"
                                    class="text-sm {{ $thread->ai_reply ? 'bg-white border border-gray-200 text-gray-600 hover:bg-gray-50' : 'bg-indigo-600 text-white hover:bg-indigo-700' }} px-4 py-1.5 rounded-lg transition disabled:opacity-60">
                                <span wire:loading.remove wire:target="generateReply({{ $thread->id }})">
                                    {{ $thread->ai_reply ? 'Regenerate Reply' : 'Generate AI Reply' }}
                                </span>
                                <span wire:loading wire:target="generateReply({{ $thread->id }})">Generating...</span>
                            </button>
                        @endif

                        {{-- Session errors --}}
                        @if(session('reply_error_'.$thread->id))
                            <span class="text-xs text-red-600">{{ session('reply_error_'.$thread->id) }}</span>
                        @endif
                    </div>

                    {{-- AI reply panel --}}
                    @if($thread->ai_reply)
                        <div class="mt-4 bg-indigo-50 border border-indigo-100 rounded-lg p-4">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-semibold text-indigo-700 uppercase tracking-wide">AI Draft Reply</span>
                                <button onclick="
                                    const p = this.closest('.bg-indigo-50').querySelector('p');
                                    navigator.clipboard.writeText(p.innerText);
                                    this.textContent = 'Copied!';
                                    setTimeout(() => this.textContent = 'Copy', 2000);
                                " class="text-xs text-indigo-600 hover:text-indigo-800">Copy</button>
                            </div>
                            <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $thread->ai_reply }}</p>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
