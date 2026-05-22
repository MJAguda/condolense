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

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedMinScore(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function posts()
    {
        $query = Post::query()
            ->when($this->filter !== 'all', fn ($q) => $q->where('ai_signal', $this->filter))
            ->where('ai_score', '>=', (int) $this->minScore);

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

        <div class="flex items-center gap-2 text-sm">
            <label class="text-gray-500 text-sm">Min score:</label>
            <select wire:model.live="minScore" class="border border-gray-200 rounded-lg px-2 py-2 text-sm">
                <option value="0">Any</option>
                <option value="40">40+</option>
                <option value="60">60+</option>
                <option value="80">80+</option>
            </select>
        </div>

        <div class="flex items-center gap-2 text-sm ml-auto">
            <label class="text-gray-500 text-sm">Sort:</label>
            <select wire:model.live="sortBy" class="border border-gray-200 rounded-lg px-2 py-2 text-sm">
                <option value="score">By Score</option>
                <option value="recent">Most Recent</option>
            </select>
        </div>
    </div>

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
