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
                    <div class="relative inline-block"
                         x-data="{ count: 0 }"
                         x-init="
                             fetch('/api/leads/unread-count').then(r => r.json()).then(d => count = d.count);
                             setInterval(() => fetch('/api/leads/unread-count').then(r => r.json()).then(d => count = d.count), 30000);
                         "
                         x-on:lead-read.window="count = $event.detail.count">
                        <a href="/leads" class="text-gray-600 hover:text-indigo-600" title="Lead Inbox">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.715 0" />
                            </svg>
                        </a>
                        <span x-show="count > 0"
                              x-text="count"
                              style="display:none"
                              class="absolute -top-1.5 -right-1.5 bg-indigo-600 text-white text-xs font-bold px-1.5 py-0.5 rounded-full min-w-[1.25rem] text-center leading-none pointer-events-none">
                        </span>
                    </div>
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
