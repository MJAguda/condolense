<?php

use App\Models\Lead;
use App\Models\Post;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url]
    public ?int $lead = null;

    #[Url]
    public string $tab = 'all';

    public string $signal = 'buyer';

    public string $filter = 'all';

    public string $minScore = '0';

    public string $sortBy = 'score';

    public string $location = '';

    public string $unitType = '';

    public string $urgency = '';

    public function updatedTab(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    public function updatedSignal(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    public function updatedMinScore(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    public function updatedLocation(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    public function updatedUnitType(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    public function updatedUrgency(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    public function clearLeadFocus(): void
    {
        $this->lead = null;
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        $row = Lead::where('user_id', auth()->id())
            ->selectRaw('
                count(*) as total,
                sum(case when temperature = ? then 1 else 0 end) as hot,
                sum(case when follow_up_at is not null and follow_up_at < ? then 1 else 0 end) as overdue
            ', ['hot', now()->startOfDay()->toDateTimeString()])
            ->first();

        return [
            'total' => (int) ($row?->total ?? 0),
            'hot' => (int) ($row?->hot ?? 0),
            'overdue' => (int) ($row?->overdue ?? 0),
        ];
    }

    #[Computed]
    public function availableLocations(): array
    {
        return Post::where('user_id', auth()->id())
            ->whereNotNull('ai_locations')
            ->pluck('ai_locations')
            ->flatten()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    #[Computed]
    public function leads()
    {
        $query = Lead::where('user_id', auth()->id())
            ->with(['latestPost', 'posts' => fn ($q) => $q->orderBy('posted_at')]);

        if ($this->lead) {
            return $query->where('id', $this->lead)->paginate(10);
        }

        match ($this->tab) {
            'hot' => $query->where('temperature', 'hot'),
            'due_today' => $query->whereNotNull('follow_up_at')
                ->whereBetween('follow_up_at', [now()->startOfDay(), now()->endOfDay()]),
            'overdue' => $query->whereNotNull('follow_up_at')
                ->where('follow_up_at', '<', now()->startOfDay()),
            default => null,
        };

        $query->whereHas('posts', function ($q) {
            $q->when($this->signal !== 'all', fn ($q2) => $q2->where('ai_signal', $this->signal))
                ->where('ai_score', '>=', (int) $this->minScore)
                ->when($this->location, fn ($q2) => $q2->whereJsonContains('ai_locations', $this->location))
                ->when($this->unitType, fn ($q2) => $q2->where('ai_unit_type', $this->unitType))
                ->when($this->urgency, fn ($q2) => $q2->where('ai_urgency', $this->urgency));
        })
            ->when($this->filter !== 'all', fn ($q) => $q->where('status', $this->filter));

        return $this->sortBy === 'score'
            ? $query->orderByDesc(
                Post::select('ai_score')
                    ->whereColumn('lead_id', 'leads.id')
                    ->orderByDesc('ai_score')
                    ->limit(1)
            )->paginate(10)
            : $query->orderByDesc('updated_at')->paginate(10);
    }
};
?>

<div>
    {{-- Single-lead focus banner --}}
    @if($lead)
        <div class="flex items-center justify-between mb-4 px-4 py-2.5 rounded-lg text-sm" style="background:#FEF3C7;border:1px solid #FCD34D;color:#92400E;">
            <span>Showing lead from notification.</span>
            <button wire:click="clearLeadFocus" class="font-medium underline hover:no-underline" style="color:#92400E;">Show all leads</button>
        </div>
    @endif

    {{-- Stat chips --}}
    <div class="flex gap-3 mb-4">
        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-full bg-gray-100 text-gray-600">
            Total <strong>{{ $this->stats['total'] }}</strong>
        </span>
        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-full" style="background:#fee2e2;color:#991b1b;">
            🔴 Hot <strong>{{ $this->stats['hot'] }}</strong>
        </span>
        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-full" style="background:#fef3c4;color:#92400e;">
            Overdue <strong>{{ $this->stats['overdue'] }}</strong>
        </span>
    </div>

    {{-- Triage tabs --}}
    <div class="flex rounded-lg border border-gray-200 overflow-hidden text-sm mb-4 w-fit">
        @foreach(['all' => 'All', 'hot' => '🔴 Hot', 'due_today' => 'Due Today', 'overdue' => 'Overdue'] as $value => $label)
            <button wire:click="$set('tab', '{{ $value }}')"
                    class="px-4 py-2 transition {{ $tab === $value ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="flex flex-wrap gap-3 mb-4 items-center">
        <div class="flex rounded-lg border border-gray-200 overflow-hidden text-sm">
            @foreach(['buyer' => 'Buyers', 'seller' => 'Sellers', 'noise' => 'Noise', 'all' => 'All'] as $value => $label)
                <button wire:click="$set('signal', '{{ $value }}')"
                        class="px-4 py-2 transition {{ $signal === $value ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="flex flex-wrap gap-3 mb-6 items-center">
        <div class="flex rounded-lg border border-gray-200 overflow-hidden text-sm">
            @foreach(['all' => 'All', 'new' => 'New', 'contacted' => 'Contacted', 'replied' => 'Replied', 'qualified' => 'Qualified', 'converted' => 'Converted', 'dismissed' => 'Dismissed'] as $value => $label)
                <button wire:click="$set('filter', '{{ $value }}')"
                        class="px-4 py-2 transition {{ $filter === $value ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <select wire:model.live="minScore" class="border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-600">
            <option value="0">Any score</option>
            <option value="40">Score 40+</option>
            <option value="60">Score 60+</option>
            <option value="80">Score 80+</option>
        </select>

        <select wire:model.live="location" class="border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-600">
            <option value="">All locations</option>
            @foreach($this->availableLocations as $loc)
                <option value="{{ $loc }}">{{ $loc }}</option>
            @endforeach
        </select>

        <select wire:model.live="unitType" class="border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-600">
            <option value="">All unit types</option>
            <option value="studio">Studio</option>
            <option value="1br">1BR</option>
            <option value="2br">2BR</option>
            <option value="3br">3BR</option>
            <option value="other">Other</option>
        </select>

        <select wire:model.live="urgency" class="border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-600">
            <option value="">Any urgency</option>
            <option value="high">High urgency</option>
            <option value="medium">Medium urgency</option>
            <option value="low">Low urgency</option>
        </select>

        <select wire:model.live="sortBy" class="border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-600 ml-auto">
            <option value="score">By Score</option>
            <option value="recent">Most Recent</option>
        </select>
    </div>

    {{-- Active filter chips --}}
    @if($location || $unitType || $urgency)
        <div class="flex flex-wrap gap-2 mb-4">
            @if($location)
                <span class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 text-xs px-2.5 py-1 rounded-full">
                    {{ $location }}
                    <button wire:click="$set('location', '')" class="hover:text-indigo-900 ml-0.5">&times;</button>
                </span>
            @endif
            @if($unitType)
                <span class="inline-flex items-center gap-1 bg-purple-50 text-purple-700 text-xs px-2.5 py-1 rounded-full">
                    {{ strtoupper($unitType) }}
                    <button wire:click="$set('unitType', '')" class="hover:text-purple-900 ml-0.5">&times;</button>
                </span>
            @endif
            @if($urgency)
                <span class="inline-flex items-center gap-1 bg-yellow-50 text-yellow-700 text-xs px-2.5 py-1 rounded-full">
                    {{ ucfirst($urgency) }} urgency
                    <button wire:click="$set('urgency', '')" class="hover:text-yellow-900 ml-0.5">&times;</button>
                </span>
            @endif
        </div>
    @endif

    {{-- Lead list --}}
    <div class="space-y-4">
        @forelse($this->leads as $lead)
            <livewire:lead-card :lead="$lead" :key="$lead->id" />
        @empty
            <div class="text-center py-12 text-gray-400">
                <p class="text-lg font-medium">No leads match your filters.</p>
                <p class="text-sm mt-1">Try adjusting the status or minimum score.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($this->leads->hasPages())
        <div class="mt-6">
            {{ $this->leads->links() }}
        </div>
    @endif
</div>
