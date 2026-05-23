<x-layouts.app>
    <x-slot:title>{{ $project->name }} — CondoLense</x-slot>

    <div class="mb-4">
        <a href="{{ route('projects') }}" class="text-sm text-indigo-600 hover:text-indigo-800">← My Projects</a>
    </div>

    <livewire:project-detail :project="$project" />
</x-layouts.app>
