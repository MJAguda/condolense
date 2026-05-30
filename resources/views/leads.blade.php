<x-layouts.app>
    <x-slot:title>Lead Inbox — CondoLense</x-slot>

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Lead Inbox</h1>
        <p class="text-gray-500 mt-1 text-sm">
            Real buyer signals from Reddit and Telegram, classified by AI.
        </p>
    </div>

    <style>@keyframes spin { to { transform: rotate(360deg); } }</style>
    <livewire:lead-inbox />
</x-layouts.app>
