<x-layouts.app>
    <x-slot:title>Submit a Post — CondoLense</x-slot>

    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Submit a Post</h1>
            <p class="text-gray-500 mt-1">Paste a social media post and Claude AI will classify it as a buyer lead.</p>
        </div>

        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg px-4 py-3 mb-6 text-sm">
                {{ session('success') }}
            </div>
        @endif

        <form action="{{ route('submit.store') }}" method="POST" class="bg-white rounded-xl border border-gray-200 p-6">
            @csrf

            <div class="mb-5">
                <label for="author_name" class="block text-sm font-medium text-gray-700 mb-1">Author Name</label>
                <input type="text" id="author_name" name="author_name"
                       value="{{ old('author_name') }}"
                       placeholder="e.g. Juan dela Cruz"
                       class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('author_name') border-red-400 @enderror">
                @error('author_name')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="mb-6">
                <label for="content" class="block text-sm font-medium text-gray-700 mb-1">Post Content</label>
                <textarea id="content" name="content" rows="6"
                          placeholder="Paste the buyer's social media post here... (Filipino/Taglish/English all work)"
                          class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('content') border-red-400 @enderror">{{ old('content') }}</textarea>
                @error('content')
                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex gap-3">
                <button type="submit"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-5 py-2 rounded-lg text-sm transition">
                    Classify with AI
                </button>
                <a href="/demo" class="text-gray-500 hover:text-gray-700 text-sm px-5 py-2">
                    Back to leads
                </a>
            </div>
        </form>

        <p class="text-xs text-gray-400 mt-4">
            Requires an Anthropic API key in .env. Classification runs synchronously on submission.
        </p>
    </div>
</x-layouts.app>
