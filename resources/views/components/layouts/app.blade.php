<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? 'CondoLense' }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-gray-50 text-gray-900">
        <nav class="bg-white border-b border-gray-200 px-4 py-3">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <a href="/" class="flex items-center gap-2">
                    <span class="text-xl font-bold text-indigo-700">CondoLense</span>
                    <span class="text-xs text-gray-400 hidden sm:inline">AI Lead Finder for Metro Manila</span>
                </a>
                <div class="flex items-center gap-4 text-sm">
                    <a href="/leads" class="text-gray-600 hover:text-indigo-600 font-medium">Lead Inbox</a>
                    <a href="/submit" class="text-gray-600 hover:text-indigo-600 font-medium">Submit a Post</a>
                </div>
            </div>
        </nav>

        <main class="max-w-7xl mx-auto px-4 py-6">
            {{ $slot }}
        </main>

        @livewireScripts
    </body>
</html>
