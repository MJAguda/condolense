<?php

use App\Models\Post;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $filter = 'buyer';
    public string $minScore = '0';
    public string $sortBy = 'score';
    public string $location = '';
    public string $unitType = '';
    public string $urgency = '';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedMinScore(): void
    {
        $this->resetPage();
    }

    public function updatedLocation(): void
    {
        $this->resetPage();
    }

    public function updatedUnitType(): void
    {
        $this->resetPage();
    }

    public function updatedUrgency(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function availableLocations(): array
    {
        return Post::whereNotNull('ai_locations')
            ->pluck('ai_locations')
            ->flatten()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    #[Computed]
    public function posts()
    {
        $query = Post::query()
            ->when($this->filter !== 'all', fn ($q) => $q->where('ai_signal', $this->filter))
            ->where('ai_score', '>=', (int) $this->minScore)
            ->when($this->location, fn ($q) => $q->whereJsonContains('ai_locations', $this->location))
            ->when($this->unitType, fn ($q) => $q->where('ai_unit_type', $this->unitType))
            ->when($this->urgency, fn ($q) => $q->where('ai_urgency', $this->urgency));

        return $this->sortBy === 'score'
            ? $query->orderByDesc('ai_score')->paginate(10)
            : $query->orderByDesc('posted_at')->paginate(10);
    }
};
?>

<div>
    {{-- Filters --}}
    <div class="flex flex-wrap gap-3 mb-6 items-center">
        <div class="flex rounded-lg border border-gray-200 overflow-hidden text-sm">
            @foreach(['all' => 'All', 'buyer' => 'Buyers', 'seller' => 'Sellers', 'noise' => 'Noise'] as $value => $label)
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

    {{-- Post list --}}
    <div class="space-y-4">
        @forelse($this->posts as $post)
            <livewire:lead-card :post="$post" :key="$post->id" />
        @empty
            <div class="text-center py-12 text-gray-400">
                <p class="text-lg font-medium">No posts match your filters.</p>
                <p class="text-sm mt-1">Try adjusting the signal type or minimum score.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($this->posts->hasPages())
        <div class="mt-6">
            {{ $this->posts->links() }}
        </div>
    @endif
</div>
