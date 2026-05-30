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
                    <img src="/logos/condolense_logo.png" alt="CondoLense" style="height: 2.25rem; width: auto;">
                    <span class="text-xs text-gray-400 hidden sm:inline">AI Lead Finder for Metro Manila & Cebu</span>
                </a>
                <div class="flex items-center gap-4 text-sm">
                    @auth
                    <a href="{{ route('projects') }}"
                       class="hidden sm:inline text-gray-600 hover:text-indigo-600 font-medium {{ request()->routeIs('projects*') ? 'text-indigo-600' : '' }}">
                        Projects
                    </a>
                    <a href="{{ route('messenger') }}"
                       class="text-gray-600 hover:text-indigo-600 {{ request()->routeIs('messenger') ? 'text-indigo-600' : '' }}"
                       title="Messenger">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                    </a>
                    <div class="relative inline-block"
                         x-data="{ count: 0 }"
                         x-init="
                             fetch('/api/leads/unread-count').then(r => r.json()).then(d => count = d.count);
                             setInterval(() => fetch('/api/leads/unread-count').then(r => r.json()).then(d => count = d.count), 30000);
                         "
                         x-on:lead-read.window="count = $event.detail.count">
                        <a href="{{ route('leads') }}" class="text-gray-600 hover:text-indigo-600" title="Lead Inbox">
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

                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center gap-2 text-gray-600 hover:text-indigo-600">
                            <div class="w-7 h-7 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-xs uppercase">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </div>
                            <span class="hidden sm:inline truncate" style="max-width: 10rem">{{ auth()->user()->name }}</span>
                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" class="text-gray-400 flex-shrink-0">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open"
                             @click.outside="open = false"
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             class="absolute right-0 mt-2 w-44 bg-white rounded-xl border border-gray-200 shadow-lg py-1 z-50"
                             style="display:none">
                            <a href="{{ route('profile') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                My Profile
                            </a>
                            <div class="border-t border-gray-100 my-1"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                    @else
                    <a href="{{ route('login') }}" class="text-gray-600 hover:text-indigo-600 font-medium">Login</a>
                    @endauth
                </div>
            </div>
        </nav>

        <main class="max-w-7xl mx-auto px-4 py-6">
            {{ $slot }}
        </main>

        @livewireScripts

        <footer class="mt-8 py-4 border-t border-gray-100 text-center text-xs text-gray-400">
            <a href="{{ route('privacy') }}" class="hover:underline hover:text-gray-600">Privacy Policy</a>
        </footer>
    </body>
</html>
