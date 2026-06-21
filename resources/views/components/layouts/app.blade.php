<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ $title ?? 'CondoLense' }}</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500;600;700&family=Josefin+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-gray-50 text-gray-900 flex flex-col">

        <nav class="px-4 shrink-0" style="height:3.5rem; background:#ffffff; border-bottom:1px solid #e2e8f0; position:sticky; top:0; z-index:50;">
            <div class="h-full flex items-center justify-between">
                <a href="/" class="flex items-center gap-2">
                    <img src="/logos/condolense_logo.png" alt="CondoLense" style="height:2rem;width:auto;">
                    <span class="hidden sm:inline text-xs" style="color:#64748b;">CondoLense - "We mourn bad leads so you don't have to"</span>
                </a>

                <div class="flex items-center gap-4">
                    @auth
                    @livewire('global-search')

                    <div class="flex items-center gap-4"
                         x-data="{
                             leadsCount: 0, leadsOpen: false, leadsItems: [], leadsLoading: false,
                             messengerCount: 0, messengerOpen: false, messengerItems: [], messengerLoading: false,
                             async fetchLeads() {
                                 this.leadsLoading = true;
                                 const d = await fetch('/api/leads/unread').then(r => r.json());
                                 this.leadsItems = d.items;
                                 this.leadsCount = d.count;
                                 this.leadsLoading = false;
                             },
                             async fetchMessenger() {
                                 this.messengerLoading = true;
                                 const d = await fetch('/api/messenger/unread').then(r => r.json());
                                 this.messengerItems = d.items;
                                 this.messengerCount = d.count;
                                 this.messengerLoading = false;
                             },
                             toggleLeads() {
                                 this.messengerOpen = false;
                                 this.leadsOpen = !this.leadsOpen;
                                 if (this.leadsOpen) { this.fetchLeads(); }
                             },
                             toggleMessenger() {
                                 this.leadsOpen = false;
                                 this.messengerOpen = !this.messengerOpen;
                                 if (this.messengerOpen) { this.fetchMessenger(); }
                             },
                             markLeadRead(item) {
                                 this.leadsCount = Math.max(0, this.leadsCount - 1);
                                 this.leadsItems = this.leadsItems.filter(i => i.id !== item.id);
                                 fetch('/api/leads/' + item.id + '/read', { headers: { 'Accept': 'application/json' } });
                                 window.location.href = '/leads?lead=' + item.id;
                             },
                             markMessengerRead(item) {
                                 this.messengerCount = Math.max(0, this.messengerCount - 1);
                                 this.messengerItems = this.messengerItems.filter(i => i.id !== item.id);
                                 const token = document.querySelector('meta[name=csrf-token]').content;
                                 fetch('/api/messenger/threads/' + item.id + '/mark-read', {
                                     method: 'POST',
                                     headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }
                                 });
                                 window.location.href = '/messenger';
                             },
                             relativeTime(ts) {
                                 if (!ts) return '';
                                 const diff = Math.floor((Date.now() - new Date(ts).getTime()) / 1000);
                                 if (diff < 60) return 'just now';
                                 if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
                                 if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
                                 return Math.floor(diff / 86400) + 'd ago';
                             }
                         }"
                         x-init="
                             fetch('/api/leads/unread-count').then(r => r.json()).then(d => leadsCount = d.count);
                             fetch('/api/messenger/unread-count').then(r => r.json()).then(d => messengerCount = d.count);
                             setInterval(() => fetch('/api/leads/unread-count').then(r => r.json()).then(d => leadsCount = d.count), 30000);
                             setInterval(() => fetch('/api/messenger/unread-count').then(r => r.json()).then(d => messengerCount = d.count), 30000);
                         "
                         x-on:lead-read.window="leadsCount = $event.detail.count ?? Math.max(0, leadsCount - 1)"
                         @click.outside="leadsOpen = false; messengerOpen = false">

                        {{-- Bell icon (Leads) --}}
                        <div class="relative">
                            <button @click="toggleLeads()" title="Lead Inbox"
                                    style="color:{{ request()->routeIs('leads') ? '#0F766E' : '#6b7280' }};"
                                    class="cursor-pointer flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="22" height="22">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.715 0" />
                                </svg>
                            </button>
                            <span x-show="leadsCount > 0"
                                  x-text="leadsCount"
                                  style="display:none;background:#2563eb;"
                                  class="absolute -top-1.5 -right-1.5 text-white text-xs font-bold px-1.5 py-0.5 rounded-full min-w-[1.25rem] text-center leading-none pointer-events-none">
                            </span>

                            <div x-show="leadsOpen"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 style="display:none;position:absolute;right:0;top:calc(100% + 0.5rem);width:20rem;background:white;border:1px solid #e2e8f0;border-radius:0.75rem;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);z-index:100;">
                                <div style="padding:0.75rem 1rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                                    <span style="font-size:0.875rem;font-weight:600;color:#374151;">Unread Leads</span>
                                    <a href="/leads" style="font-size:0.75rem;color:#0F766E;text-decoration:none;">View all</a>
                                </div>
                                <div x-show="leadsLoading" style="padding:1.5rem;text-align:center;color:#9ca3af;font-size:0.875rem;">Loading…</div>
                                <div x-show="!leadsLoading && leadsItems.length === 0" style="padding:1.5rem;text-align:center;color:#9ca3af;font-size:0.875rem;">No unread leads</div>
                                <div x-show="!leadsLoading && leadsItems.length > 0">
                                    <template x-for="item in leadsItems" :key="item.id">
                                        <div @click="markLeadRead(item)"
                                             style="padding:0.75rem 1rem;cursor:pointer;border-bottom:1px solid #f8fafc;"
                                             onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.2rem;">
                                                <span style="font-size:0.8125rem;font-weight:600;color:#111827;" x-text="item.author_name"></span>
                                                <span style="font-size:0.6875rem;color:#9ca3af;flex-shrink:0;margin-left:0.5rem;" x-text="relativeTime(item.created_at)"></span>
                                            </div>
                                            <span style="font-size:0.75rem;color:#6b7280;display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;" x-text="item.snippet || 'No content'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- Message icon (Messenger) --}}
                        <div class="relative">
                            <button @click="toggleMessenger()" title="Messenger"
                                    style="color:{{ request()->routeIs('messenger') ? '#0F766E' : '#6b7280' }};"
                                    class="cursor-pointer flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="22" height="22">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                                </svg>
                            </button>
                            <span x-show="messengerCount > 0"
                                  x-text="messengerCount"
                                  style="display:none;background:#2563eb;"
                                  class="absolute -top-1.5 -right-1.5 text-white text-xs font-bold px-1.5 py-0.5 rounded-full min-w-[1.25rem] text-center leading-none pointer-events-none">
                            </span>

                            <div x-show="messengerOpen"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 style="display:none;position:absolute;right:0;top:calc(100% + 0.5rem);width:20rem;background:white;border:1px solid #e2e8f0;border-radius:0.75rem;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);z-index:100;">
                                <div style="padding:0.75rem 1rem;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
                                    <span style="font-size:0.875rem;font-weight:600;color:#374151;">Unread Messages</span>
                                    <a href="/messenger" style="font-size:0.75rem;color:#0F766E;text-decoration:none;">View all</a>
                                </div>
                                <div x-show="messengerLoading" style="padding:1.5rem;text-align:center;color:#9ca3af;font-size:0.875rem;">Loading…</div>
                                <div x-show="!messengerLoading && messengerItems.length === 0" style="padding:1.5rem;text-align:center;color:#9ca3af;font-size:0.875rem;">No unread messages</div>
                                <div x-show="!messengerLoading && messengerItems.length > 0">
                                    <template x-for="item in messengerItems" :key="item.id">
                                        <div @click="markMessengerRead(item)"
                                             style="padding:0.75rem 1rem;cursor:pointer;border-bottom:1px solid #f8fafc;"
                                             onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.2rem;">
                                                <span style="font-size:0.8125rem;font-weight:600;color:#111827;" x-text="item.sender_name"></span>
                                                <span style="font-size:0.6875rem;color:#9ca3af;flex-shrink:0;margin-left:0.5rem;" x-text="relativeTime(item.received_at)"></span>
                                            </div>
                                            <span style="font-size:0.75rem;color:#6b7280;display:block;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;" x-text="item.snippet || 'No message'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center gap-2" style="color:#374151;">
                            <div class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs uppercase" style="background:#0F766E;color:white;">
                                {{ substr(auth()->user()->name, 0, 1) }}
                            </div>
                            <span class="hidden sm:inline text-sm truncate" style="max-width:10rem;">{{ auth()->user()->name }}</span>
                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" style="opacity:0.4;flex-shrink:0;">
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
                    <a href="{{ route('login') }}" class="text-sm font-medium" style="color:#374151;">Login</a>
                    @endauth
                </div>
            </div>
        </nav>

        <div class="flex flex-1 min-h-0">

            @auth
            @php
                $sidebarBg  = '#F0FDFA';
                $activeStyle = 'display:flex;align-items:center;gap:0.75rem;padding:0.5rem 0.75rem;border-radius:0.5rem;font-size:0.875rem;font-weight:600;background:#CCFBF1;color:#0F766E;text-decoration:none;transition:background 150ms,color 150ms;';
                $defaultStyle = 'display:flex;align-items:center;gap:0.75rem;padding:0.5rem 0.75rem;border-radius:0.5rem;font-size:0.875rem;font-weight:500;color:#374151;text-decoration:none;transition:background 150ms,color 150ms;';
                $sheetsIcon = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">'
                    . '<rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.5"/>'
                    . '<path d="M7 8h10M7 12h10M7 16h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>'
                    . '</svg>';
                $navItems = [
                    ['route' => 'dashboard',  'match' => 'dashboard',  'label' => 'Overview',       'icon' => 'M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z'],
                    ['route' => 'leads',      'match' => 'leads',      'label' => 'Leads & Follow-ups', 'icon' => 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
                    ['route' => 'sales',      'match' => 'sales',      'label' => 'Sales Tracker',  'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z'],
                    ['route' => 'campaigns',  'match' => 'campaigns',  'label' => 'Ads and Campaigns', 'icon' => 'M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 1 8.835-2.535m0 0A23.74 23.74 0 0 1 18.795 3c1.167 0 2.315.103 3.432.304a1.125 1.125 0 0 1 .933 1.237c-.06.37-.147.737-.258 1.1'],
                    ['route' => 'projects',   'match' => 'projects*',  'label' => 'Projects',       'icon' => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z'],
                ];
            @endphp
            <aside class="hidden sm:flex flex-col w-56 shrink-0" style="background:{{ $sidebarBg }};border-right:1px solid #e2e8f0;">

                <nav class="flex-1 py-4 px-3 space-y-0.5">
                    @foreach($navItems as $item)
                        @php $isActive = request()->routeIs($item['match']); @endphp
                        <a href="{{ route($item['route']) }}" style="{{ $isActive ? $activeStyle : $defaultStyle }}"
                           onmouseover="if(!{{ $isActive ? 'true' : 'false' }}){this.style.color='#0F766E';this.style.background='#F0FDFA'}"
                           onmouseout="if(!{{ $isActive ? 'true' : 'false' }}){this.style.color='#374151';this.style.background='transparent'}">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="18" height="18" style="flex-shrink:0;opacity:{{ $isActive ? '1' : '0.6' }}">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="px-3 py-4" style="border-top:1px solid #e2e8f0;">
                    @if(auth()->user()->google_sheet_url)
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center gap-2 text-xs" style="color:#6b7280;">
                                <span style="color:#34A853">{!! $sheetsIcon !!}</span>
                                <span class="truncate">{{ auth()->user()->google_sheet_name ?? 'Workbook' }}</span>
                            </div>
                            <a href="{{ auth()->user()->google_sheet_url }}"
                               target="_blank"
                               class="flex items-center justify-center gap-1.5 text-xs font-medium rounded-lg px-3 py-1.5 cursor-pointer"
                               style="background:#CCFBF1;color:#0F766E;border:1px solid #99F6E4;">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" width="13" height="13">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Push to workbook
                            </a>
                        </div>
                    @else
                        <a href="{{ route('profile') }}"
                           class="flex items-center gap-2 text-xs px-1"
                           style="color:#9ca3af;">
                            {!! $sheetsIcon !!}
                            Connect Google Sheets
                        </a>
                    @endif
                </div>
            </aside>
            @endauth

            <main class="flex-1 min-w-0 px-6 py-6 animate-fade-in-up">
                {{ $slot }}
            </main>

        </div>

        @livewireScripts

        <footer class="py-4 border-t border-gray-100 text-center text-xs text-gray-400 shrink-0">
            <a href="{{ route('privacy') }}" class="hover:underline hover:text-gray-600">Privacy Policy</a>
        </footer>

    </body>
</html>
