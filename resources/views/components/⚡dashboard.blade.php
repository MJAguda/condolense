<?php

use App\Models\Lead;
use App\Models\Post;
use App\Models\Unit;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function postStats(): array
    {
        $userId = auth()->id();
        $sevenDaysAgo = now()->subDays(7);

        return [
            'total_buyer' => Post::where('user_id', $userId)->where('ai_signal', 'buyer')->count(),
            'buyer_last_7d' => Post::where('user_id', $userId)->where('ai_signal', 'buyer')->where('created_at', '>=', $sevenDaysAgo)->count(),
            'unread_buyer' => Lead::where('user_id', $userId)->whereNull('read_at')->count(),
            'by_signal' => Post::where('user_id', $userId)->selectRaw('ai_signal, count(*) as count')->groupBy('ai_signal')->pluck('count', 'ai_signal'),
            'by_source' => Post::where('user_id', $userId)->selectRaw('source, count(*) as count')->groupBy('source')->pluck('count', 'source'),
            'last_pull_per_source' => Post::where('user_id', $userId)->selectRaw('source, max(created_at) as last_at')->groupBy('source')->pluck('last_at', 'source'),
        ];
    }

    #[Computed]
    public function leadStats(): array
    {
        $userId = auth()->id();

        return [
            'by_status' => Lead::where('user_id', $userId)->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status'),
            'drafts_last_7d' => Lead::where('user_id', $userId)->whereNotNull('drafted_at')->where('drafted_at', '>=', now()->subDays(7))->count(),
        ];
    }

    #[Computed]
    public function unitStats(): array
    {
        $userId = auth()->id();

        $base = Unit::join('projects', 'projects.id', '=', 'units.project_id')
            ->where('projects.user_id', $userId);

        return [
            'total' => (clone $base)->count(),
            'by_status' => (clone $base)->selectRaw('units.status, count(*) as count')->groupBy('units.status')->pluck('count', 'status'),
            'by_type' => (clone $base)->selectRaw('units.unit_type, count(*) as count')->groupBy('units.unit_type')->pluck('count', 'unit_type'),
        ];
    }
};
?>

<div>
    {{-- Page header --}}
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
            <p class="text-gray-500 mt-0.5 text-sm">Your pipeline health and inventory at a glance.</p>
        </div>
        <a href="{{ route('leads') }}"
           class="inline-flex items-center gap-2 text-white text-sm font-medium px-4 py-2 rounded-lg cursor-pointer"
           style="background:#0F766E;transition:background 200ms;"
           onmouseover="this.style.background='#0D5F59'" onmouseout="this.style.background='#0F766E'">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.715 0" />
            </svg>
            Lead Inbox
        </a>
    </div>

    {{-- Summary cards — inline grid to avoid Tailwind compile lag on new file --}}
    <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:1rem;" class="mb-6">

        {{-- Buyer Leads --}}
        <div style="background:linear-gradient(135deg,#0D3D39 0%,#0F766E 100%); border-radius:0.75rem; padding:1.25rem; color:white; animation:fadeInUp 0.35s ease-out both; animation-delay:0ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(15,118,110,0.3)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.7; margin-bottom:0.25rem;">Buyer Leads</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1;">{{ $this->postStats['total_buyer'] }}</p>
                    <p style="font-size:0.75rem; opacity:0.6; margin-top:0.25rem;">{{ $this->postStats['buyer_last_7d'] }} this week</p>
                </div>
                <div style="background:rgba(255,255,255,0.12); border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Unread --}}
        @php $hasUnread = $this->postStats['unread_buyer'] > 0; @endphp
        <div style="background:{{ $hasUnread ? 'linear-gradient(135deg,#1e3a5f 0%,#2563eb 100%)' : '#ffffff' }}; border-radius:0.75rem; padding:1.25rem; color:{{ $hasUnread ? 'white' : '#64748b' }}; border:1px solid {{ $hasUnread ? 'transparent' : '#e2e8f0' }}; animation:fadeInUp 0.35s ease-out both; animation-delay:75ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,0.1)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:{{ $hasUnread ? '0.7' : '0.7' }}; margin-bottom:0.25rem;">Unread</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1; color:{{ $hasUnread ? 'white' : '#152236' }};">{{ $this->postStats['unread_buyer'] }}</p>
                    <p style="font-size:0.75rem; opacity:0.6; margin-top:0.25rem;">unread leads</p>
                </div>
                <div style="background:{{ $hasUnread ? 'rgba(255,255,255,0.12)' : '#eef2f7' }}; border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="{{ $hasUnread ? 'white' : '#94a3b8' }}" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 9v.906a2.25 2.25 0 0 1-1.183 1.981l-6.478 3.488M2.25 9v.906a2.25 2.25 0 0 0 1.183 1.981l6.478 3.488m8.839 2.51-4.66-2.51m0 0-1.023-.55a2.25 2.25 0 0 0-2.134 0l-1.022.55m0 0-4.661 2.51m16.5 1.615a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V8.844a2.25 2.25 0 0 1 1.183-1.981l7.5-4.04a2.25 2.25 0 0 1 2.134 0l7.5 4.04a2.25 2.25 0 0 1 1.183 1.98V19.5Z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Outreach Drafts --}}
        <div style="background:linear-gradient(135deg,#0369A1 0%,#0EA5E9 100%); border-radius:0.75rem; padding:1.25rem; color:white; animation:fadeInUp 0.35s ease-out both; animation-delay:150ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(3,105,161,0.3)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.7; margin-bottom:0.25rem;">Outreach Drafts</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1;">{{ $this->leadStats['drafts_last_7d'] }}</p>
                    <p style="font-size:0.75rem; opacity:0.6; margin-top:0.25rem;">last 7 days</p>
                </div>
                <div style="background:rgba(255,255,255,0.12); border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Units --}}
        <div style="background:linear-gradient(135deg,#134E4A 0%,#14B8A6 100%); border-radius:0.75rem; padding:1.25rem; color:white; animation:fadeInUp 0.35s ease-out both; animation-delay:225ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(20,184,166,0.3)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.7; margin-bottom:0.25rem;">Units</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1;">{{ $this->unitStats['total'] }}</p>
                    <p style="font-size:0.75rem; opacity:0.6; margin-top:0.25rem;">{{ $this->unitStats['by_status']['available'] ?? 0 }} available</p>
                </div>
                <div style="background:rgba(255,255,255,0.12); border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Middle row: Leads by status + Post classification --}}
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;" class="mb-4">

        {{-- Leads by status --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:300ms;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-800">Leads by Status</h2>
                <a href="{{ route('leads') }}" class="text-xs hover:underline" style="color:#0F766E;">View all →</a>
            </div>
            @php
                $statusConfig = [
                    'new'       => ['label' => 'New',       'bar' => '#94a3b8', 'badge' => 'background:#f1f5f9; color:#475569'],
                    'contacted' => ['label' => 'Contacted', 'bar' => '#3b82f6', 'badge' => 'background:#eff6ff; color:#1d4ed8'],
                    'replied'   => ['label' => 'Replied',   'bar' => '#0ea5e9', 'badge' => 'background:#f0f9ff; color:#0369a1'],
                    'qualified' => ['label' => 'Qualified', 'bar' => '#f59e0b', 'badge' => 'background:#fffbeb; color:#92400e'],
                    'converted' => ['label' => 'Converted', 'bar' => '#10b981', 'badge' => 'background:#ecfdf5; color:#065f46'],
                    'dismissed' => ['label' => 'Dismissed', 'bar' => '#f87171', 'badge' => 'background:#fef2f2; color:#991b1b'],
                ];
                $totalLeads = $this->leadStats['by_status']->sum();
            @endphp
            @if($totalLeads === 0)
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="#cbd5e1" stroke-width="1.5" class="mb-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                    <p class="text-sm text-gray-400">No leads yet.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($statusConfig as $key => $cfg)
                        @php $count = $this->leadStats['by_status'][$key] ?? 0; @endphp
                        @if($count > 0)
                            <div class="flex items-center gap-3">
                                <span style="font-size:0.7rem; font-weight:600; padding:0.2rem 0.6rem; border-radius:999px; width:5.5rem; text-align:center; flex-shrink:0; {{ $cfg['badge'] }}">{{ $cfg['label'] }}</span>
                                <div style="flex:1; background:#f1f5f9; border-radius:999px; height:6px; overflow:hidden;">
                                    <div style="width:{{ round($count / $totalLeads * 100) }}%; background:{{ $cfg['bar'] }}; height:6px; border-radius:999px; animation:growBar 0.6s ease-out both; animation-delay:400ms;"></div>
                                </div>
                                <span class="text-sm font-bold text-gray-700" style="width:1.5rem; text-align:right;">{{ $count }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Post classification + platform --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:375ms;">
            <h2 class="text-sm font-semibold text-gray-800 mb-4">Post Classification</h2>
            @php
                $signalConfig = [
                    'buyer'        => ['label' => 'Buyer',        'bar' => '#4f46e5', 'badge' => 'background:#eef2ff; color:#3730a3'],
                    'seller'       => ['label' => 'Seller',       'bar' => '#3b82f6', 'badge' => 'background:#eff6ff; color:#1d4ed8'],
                    'noise'        => ['label' => 'Noise',        'bar' => '#94a3b8', 'badge' => 'background:#f8fafc; color:#64748b'],
                    'unclassified' => ['label' => 'Unclassified', 'bar' => '#fbbf24', 'badge' => 'background:#fffbeb; color:#92400e'],
                ];
                $totalPosts = $this->postStats['by_signal']->sum();
            @endphp
            @if($totalPosts === 0)
                <p class="text-sm text-gray-400 py-4 text-center">No posts pulled yet.</p>
            @else
                <div class="space-y-3 mb-5">
                    @foreach($signalConfig as $key => $cfg)
                        @php $count = $this->postStats['by_signal'][$key] ?? 0; @endphp
                        @if($count > 0)
                            <div class="flex items-center gap-3">
                                <span style="font-size:0.7rem; font-weight:600; padding:0.2rem 0.6rem; border-radius:999px; width:5.5rem; text-align:center; flex-shrink:0; {{ $cfg['badge'] }}">{{ $cfg['label'] }}</span>
                                <div style="flex:1; background:#f1f5f9; border-radius:999px; height:6px; overflow:hidden;">
                                    <div style="width:{{ round($count / $totalPosts * 100) }}%; background:{{ $cfg['bar'] }}; height:6px; border-radius:999px; animation:growBar 0.6s ease-out both; animation-delay:450ms;"></div>
                                </div>
                                <span class="text-sm font-bold text-gray-700" style="width:1.5rem; text-align:right;">{{ $count }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

                {{-- Platform breakdown --}}
                <div class="border-t border-gray-100 pt-4">
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">By Platform</p>
                    @php
                        $platformMeta = [
                            'facebook' => ['label' => 'Facebook', 'logo' => '/logos/facebook.png'],
                            'form'     => ['label' => 'Form',     'logo' => null],
                        ];
                    @endphp
                    <div class="space-y-2">
                        @foreach($platformMeta as $key => $meta)
                            @php
                                $count = $this->postStats['by_source'][$key] ?? 0;
                                $lastAt = $this->postStats['last_pull_per_source'][$key] ?? null;
                            @endphp
                            @if($count > 0)
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        @if($meta['logo'])
                                            <img src="{{ $meta['logo'] }}" width="14" height="14" alt="">
                                        @endif
                                        <span class="text-sm text-gray-600">{{ $meta['label'] }}</span>
                                        @if($lastAt)
                                            <span class="text-xs text-gray-400">· {{ \Carbon\Carbon::parse($lastAt)->diffForHumans() }}</span>
                                        @endif
                                    </div>
                                    <span class="text-sm font-bold text-gray-800">{{ $count }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Bottom row: Unit inventory --}}
    <div class="bg-white rounded-xl border border-gray-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-gray-800">Unit Inventory</h2>
            <a href="{{ route('projects') }}" class="text-xs hover:underline" style="color:#0F766E;">Manage projects →</a>
        </div>

        @if($this->unitStats['total'] === 0)
            <div class="flex flex-col items-center justify-center py-8 text-center">
                <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="#cbd5e1" stroke-width="1.5" class="mb-2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                </svg>
                <p class="text-sm text-gray-400">No units yet. <a href="{{ route('projects') }}" class="hover:underline" style="color:#0F766E;">Add a project.</a></p>
            </div>
        @else
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">
                {{-- Status breakdown --}}
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">By Status</p>
                    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:0.75rem;">
                        @php
                            $unitStatusConfig = [
                                'available' => ['label' => 'Available', 'bg' => 'background:#ecfdf5;', 'num' => 'color:#065f46;', 'lbl' => 'color:#059669;'],
                                'reserved'  => ['label' => 'Reserved',  'bg' => 'background:#fffbeb;', 'num' => 'color:#92400e;', 'lbl' => 'color:#d97706;'],
                                'sold'      => ['label' => 'Sold',      'bg' => 'background:#f8fafc;', 'num' => 'color:#334155;', 'lbl' => 'color:#94a3b8;'],
                            ];
                        @endphp
                        @foreach($unitStatusConfig as $key => $cfg)
                            @php $count = $this->unitStats['by_status'][$key] ?? 0; @endphp
                            <div style="{{ $cfg['bg'] }} border-radius:0.625rem; padding:0.875rem; text-align:center;">
                                <p style="font-size:1.875rem; font-weight:800; line-height:1; {{ $cfg['num'] }}">{{ $count }}</p>
                                <p style="font-size:0.7rem; font-weight:600; margin-top:0.25rem; {{ $cfg['lbl'] }}">{{ $cfg['label'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Type breakdown --}}
                <div>
                    <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">By Type</p>
                    @php
                        $typeLabels = ['studio' => 'Studio', '1br' => '1BR', '2br' => '2BR', '3br' => '3BR', 'other' => 'Other'];
                        $totalUnits = $this->unitStats['by_type']->sum();
                    @endphp
                    <div class="space-y-2">
                        @foreach($typeLabels as $key => $label)
                            @php $count = $this->unitStats['by_type'][$key] ?? 0; @endphp
                            @if($count > 0)
                                <div class="flex items-center gap-3">
                                    <span style="font-size:0.7rem; font-weight:700; background:#f3e8ff; color:#7e22ce; padding:0.2rem 0.6rem; border-radius:999px; width:4rem; text-align:center; flex-shrink:0;">{{ $label }}</span>
                                    <div style="flex:1; background:#f1f5f9; border-radius:999px; height:6px; overflow:hidden;">
                                        <div style="width:{{ round($count / max($totalUnits, 1) * 100) }}%; background:#8b5cf6; height:6px; border-radius:999px;"></div>
                                    </div>
                                    <span class="text-sm font-bold text-gray-700" style="width:1.5rem; text-align:right;">{{ $count }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
