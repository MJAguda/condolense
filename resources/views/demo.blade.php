<x-layouts.app>
    <x-slot:title>Lead Inbox — CondoLense</x-slot>

    <div class="mb-6 flex flex-col sm:flex-row sm:items-end gap-4 justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Lead Inbox</h1>
            <p class="text-gray-500 mt-1 text-sm">
                AI-classified buyer signals from Metro Manila.
                <span class="text-indigo-600 font-medium">Demo mode</span> — 40 synthetic posts pre-classified by Claude.
            </p>
        </div>
        <a href="/submit"
           class="self-start sm:self-auto text-sm bg-white border border-gray-200 hover:border-indigo-300 hover:text-indigo-600 text-gray-600 px-4 py-2 rounded-lg transition">
            + Submit a Post
        </a>
    </div>

    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-6 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <livewire:lead-inbox />
</x-layouts.app>
