<?php

use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $developer = '';

    public string $location = '';

    public string $address = '';

    public string $description = '';

    public bool $saved = false;

    #[Computed]
    public function projects(): Collection
    {
        return auth()->user()->projects()->withCount('units')->latest()->get();
    }

    public function openAdd(): void
    {
        $this->resetForm();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function openEdit(Project $project): void
    {
        $this->name = $project->name;
        $this->developer = $project->developer;
        $this->location = $project->location;
        $this->address = $project->address ?? '';
        $this->description = $project->description ?? '';
        $this->editingId = $project->id;
        $this->showForm = true;
        $this->saved = false;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'developer' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->editingId) {
            $project = Project::findOrFail($this->editingId);
            abort_if($project->user_id !== auth()->id(), 403);
            $project->update($data);
        } else {
            auth()->user()->projects()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
        $this->saved = true;
    }

    public function delete(Project $project): void
    {
        abort_if($project->user_id !== auth()->id(), 403);
        $project->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->name = '';
        $this->developer = '';
        $this->location = '';
        $this->address = '';
        $this->description = '';
        $this->editingId = null;
        $this->saved = false;
    }
};
?>

<div>
    <div class="flex items-center justify-between mb-6">
        <div>
            @if($saved)
                <span class="text-green-600 text-sm">Project saved.</span>
            @endif
        </div>
        <button wire:click="openAdd"
                class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            + Add Project
        </button>
    </div>

    {{-- Add / Edit Form --}}
    @if($showForm)
        <div class="bg-white rounded-xl border border-indigo-200 p-6 mb-6 shadow-sm">
            <h2 class="text-base font-semibold text-gray-900 mb-4">
                {{ $editingId ? 'Edit Project' : 'New Project' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Project Name <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="name" placeholder="e.g. One Eastwood Avenue"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('name') border-red-400 @enderror">
                    @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Developer <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="developer" placeholder="e.g. Megaworld"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('developer') border-red-400 @enderror">
                    @error('developer') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="location" placeholder="e.g. BGC, Taguig"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('location') border-red-400 @enderror">
                    @error('location') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Address <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" wire:model="address" placeholder="Full street address"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description <span class="text-gray-400 font-normal">(optional)</span></label>
                    <textarea wire:model="description" rows="2" placeholder="Brief notes about this project"
                              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"></textarea>
                </div>
            </div>

            <div class="flex items-center gap-3 mt-4">
                <button wire:click="save" wire:loading.attr="disabled"
                        class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save Changes' : 'Create Project' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
                <button wire:click="cancel" class="text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Projects Grid --}}
    @php $projects = $this->projects; @endphp

    @if($projects->isEmpty())
        <div class="text-center py-16 bg-white rounded-xl border border-gray-200">
            <p class="text-gray-400 text-sm">No projects yet. Add your first condo project to get started.</p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($projects as $project)
                <div class="bg-white rounded-xl border border-gray-200 p-5 hover:border-indigo-300 transition group">
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div class="min-w-0">
                            <a href="{{ route('projects.show', $project) }}"
                               class="font-semibold text-gray-900 hover:text-indigo-700 text-sm leading-snug block">
                                {{ $project->name }}
                            </a>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $project->developer }}</p>
                        </div>
                        <div class="flex gap-1 flex-shrink-0">
                            <button wire:click="openEdit({{ $project->id }})"
                                    class="text-gray-300 hover:text-indigo-500 p-1 transition" title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                </svg>
                            </button>
                            <button wire:click="delete({{ $project->id }})"
                                    wire:confirm="Delete this project and all its units?"
                                    class="text-gray-300 hover:text-red-500 p-1 transition" title="Delete">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 text-xs text-gray-400 mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" style="flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                        </svg>
                        {{ $project->location }}
                    </div>

                    @if($project->description)
                        <p class="text-xs text-gray-500 mb-3 line-clamp-2">{{ $project->description }}</p>
                    @endif

                    <div class="flex items-center justify-between">
                        <span class="text-xs text-indigo-600 font-medium">
                            {{ $project->units_count }} {{ Str::plural('unit', $project->units_count) }}
                        </span>
                        <a href="{{ route('projects.show', $project) }}"
                           class="text-xs text-indigo-600 hover:text-indigo-800 font-medium">
                            View →
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
