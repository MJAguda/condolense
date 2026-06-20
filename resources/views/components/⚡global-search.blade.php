<?php

use App\Models\Lead;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public string $search = '';

    #[Computed]
    public function results(): array
    {
        if (! auth()->check() || strlen($this->search) < 2) {
            return [];
        }

        $leads = Lead::where('user_id', auth()->id())
            ->where('author_name', 'like', "%{$this->search}%")
            ->orderByDesc('updated_at')
            ->limit(5)
            ->get();

        return $leads->isEmpty() ? [] : [
            'Leads' => $leads->map(fn ($lead) => [
                'label' => $lead->author_name,
                'url' => '/leads',
            ])->all(),
        ];
    }
};
?>

<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false">
    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        x-on:input="open = true"
        x-on:keydown.escape="open = false"
        placeholder="Search…"
        class="rounded-full border border-gray-200 bg-white px-3 py-1 text-sm w-56 outline-none focus:ring-1 focus:ring-teal-400"
        autocomplete="off"
    />

    <div
        x-show="open"
        x-cloak
        class="absolute top-full right-0 z-50 mt-1 w-72 rounded-xl border border-gray-100 bg-white shadow-lg"
    >
        @if (count($this->results) > 0)
            @foreach ($this->results as $module => $items)
                <p class="px-3 pt-2 pb-1 text-xs font-semibold uppercase tracking-wide text-teal-700">
                    {{ $module }}
                </p>
                @foreach ($items as $item)
                    <a href="{{ $item['url'] }}" wire:navigate
                       class="block px-3 py-2 text-sm text-gray-700 hover:bg-teal-50">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            @endforeach
        @elseif (strlen($search) >= 2)
            <p class="px-3 py-2 text-sm text-gray-400">No results for "{{ $search }}"</p>
        @endif
    </div>
</div>
