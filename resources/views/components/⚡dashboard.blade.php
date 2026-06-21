<?php

use App\Models\Lead;
use App\Models\Post;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function postStats(): array
    {
        $userId = auth()->id();

        return Cache::remember("dashboard:post:{$userId}", 300, function () use ($userId) {
            $sevenDaysAgo = now()->subDays(7)->toDateTimeString();

            $signalRows = Post::where('user_id', $userId)
                ->selectRaw('ai_signal, count(*) as total, sum(case when created_at >= ? then 1 else 0 end) as last_7d', [$sevenDaysAgo])
                ->groupBy('ai_signal')
                ->get()
                ->keyBy('ai_signal');

            $sourceRows = Post::where('user_id', $userId)
                ->selectRaw('source, count(*) as total, max(created_at) as last_at')
                ->groupBy('source')
                ->get();

            return [
                'total_buyer' => (int) ($signalRows->get('buyer')?->total ?? 0),
                'buyer_last_7d' => (int) ($signalRows->get('buyer')?->last_7d ?? 0),
                'by_signal' => $signalRows->pluck('total', 'ai_signal'),
                'by_source' => $sourceRows->pluck('total', 'source'),
                'last_pull_per_source' => $sourceRows->pluck('last_at', 'source'),
            ];
        });
    }

    #[Computed]
    public function leadStats(): array
    {
        $userId = auth()->id();
        $sevenDaysAgo = now()->subDays(7)->toDateTimeString();
        $startOfDay = now()->startOfDay()->toDateTimeString();

        $rows = Lead::where('user_id', $userId)
            ->selectRaw('
                status,
                count(*) as count,
                sum(case when drafted_at >= ? then 1 else 0 end) as drafts,
                sum(case when follow_up_at is not null and follow_up_at < ? then 1 else 0 end) as overdue
            ', [$sevenDaysAgo, $startOfDay])
            ->groupBy('status')
            ->get();

        return [
            'total' => $rows->sum('count'),
            'converted' => (int) ($rows->firstWhere('status', 'converted')?->count ?? 0),
            'drafts_last_7d' => $rows->sum('drafts'),
            'overdue_followups' => $rows->sum('overdue'),
            'by_status' => $rows->pluck('count', 'status'),
        ];
    }

    #[Computed]
    public function unitStats(): array
    {
        $userId = auth()->id();

        return Cache::remember("dashboard:units:{$userId}", 300, function () use ($userId) {
            $base = Unit::join('projects', 'projects.id', '=', 'units.project_id')
                ->where('projects.user_id', $userId);

            $byStatus = (clone $base)
                ->selectRaw('units.status, count(*) as count')
                ->groupBy('units.status')
                ->pluck('count', 'status');

            $byType = (clone $base)
                ->selectRaw('units.unit_type, count(*) as count')
                ->groupBy('units.unit_type')
                ->pluck('count', 'unit_type');

            return [
                'total' => $byStatus->sum(),
                'by_status' => $byStatus,
                'by_type' => $byType,
            ];
        });
    }

    #[Computed]
    public function salesStats(): array
    {
        $userId = auth()->id();

        return Cache::remember("dashboard:sales:{$userId}", 300, function () use ($userId) {
            $base = Unit::join('projects', 'projects.id', '=', 'units.project_id')
                ->where('projects.user_id', $userId)
                ->where('units.status', 'sold');

            $driver = DB::connection()->getDriverName();
            $dateFn = $driver === 'sqlite'
                ? "strftime('%Y-%m', units.updated_at)"
                : "DATE_FORMAT(units.updated_at, '%Y-%m')";

            $monthlySales = (clone $base)
                ->selectRaw("{$dateFn} as month, SUM(units.total_contract_price) as total")
                ->groupByRaw($dateFn)
                ->orderBy('month')
                ->get()->pluck('total', 'month')->toArray();

            $byProject = (clone $base)
                ->selectRaw('projects.name as project_name, SUM(units.total_contract_price) as total')
                ->groupBy('projects.name')
                ->orderByDesc('total')
                ->get()->pluck('total', 'project_name')->toArray();

            return [
                'total_sales' => array_sum($byProject),
                'monthly_sales' => $monthlySales,
                'by_project' => $byProject,
            ];
        });
    }

    #[Computed]
    public function byPage(): array
    {
        $userId = auth()->id();

        return Cache::remember("dashboard:bypage:{$userId}", 300, fn () => Post::where('user_id', $userId)
            ->where('source', 'facebook')
            ->whereNotNull('page_name')
            ->selectRaw('page_name, count(*) as count')
            ->groupBy('page_name')
            ->orderByDesc('count')
            ->pluck('count', 'page_name')
            ->toArray());
    }

    #[Computed]
    public function followUpPriorities(): Collection
    {
        return Lead::where('user_id', auth()->id())
            ->whereNotNull('follow_up_at')
            ->where('follow_up_at', '<=', now()->endOfDay())
            ->orderBy('follow_up_at')
            ->limit(5)
            ->get();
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

    {{-- 5-card KPI strip --}}
    <div style="display:grid; grid-template-columns:repeat(5,1fr); gap:1rem;" class="mb-6">

        {{-- Total Leads --}}
        <div style="background:linear-gradient(135deg,#0D3D39 0%,#0F766E 100%); border-radius:0.75rem; padding:1.25rem; color:white; animation:fadeInUp 0.35s ease-out both; animation-delay:0ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(15,118,110,0.3)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.7; margin-bottom:0.25rem;">Total Leads</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1;">{{ $this->leadStats['total'] }}</p>
                    <p style="font-size:0.75rem; opacity:0.6; margin-top:0.25rem;">{{ $this->leadStats['converted'] }} converted</p>
                </div>
                <div style="background:rgba(255,255,255,0.12); border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Overdue Follow-ups --}}
        @php $hasOverdue = $this->leadStats['overdue_followups'] > 0; @endphp
        <div style="background:{{ $hasOverdue ? 'linear-gradient(135deg,#7f1d1d 0%,#dc2626 100%)' : '#ffffff' }}; border-radius:0.75rem; padding:1.25rem; color:{{ $hasOverdue ? 'white' : '#64748b' }}; border:1px solid {{ $hasOverdue ? 'transparent' : '#e2e8f0' }}; animation:fadeInUp 0.35s ease-out both; animation-delay:75ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,0.1)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.7; margin-bottom:0.25rem;">Overdue Follow-ups</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1; color:{{ $hasOverdue ? 'white' : '#152236' }};">{{ $this->leadStats['overdue_followups'] }}</p>
                    <p style="font-size:0.75rem; opacity:0.6; margin-top:0.25rem;">past due date</p>
                </div>
                <div style="background:{{ $hasOverdue ? 'rgba(255,255,255,0.12)' : '#eef2f7' }}; border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="{{ $hasOverdue ? 'white' : '#94a3b8' }}" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Total Sales --}}
        <div style="background:linear-gradient(135deg,#14532d 0%,#16a34a 100%); border-radius:0.75rem; padding:1.25rem; color:white; animation:fadeInUp 0.35s ease-out both; animation-delay:150ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(22,163,74,0.3)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.7; margin-bottom:0.25rem;">Total Sales</p>
                    <p style="font-size:1.5rem; font-weight:800; line-height:1;">₱{{ number_format($this->salesStats['total_sales'] / 1_000_000, 1) }}M</p>
                    <p style="font-size:0.75rem; opacity:0.6; margin-top:0.25rem;">from sold units</p>
                </div>
                <div style="background:rgba(255,255,255,0.12); border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Total Earnings (placeholder) --}}
        <div style="background:#ffffff; border-radius:0.75rem; padding:1.25rem; border:1px solid #e2e8f0; animation:fadeInUp 0.35s ease-out both; animation-delay:225ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,0.08)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.5; margin-bottom:0.25rem; color:#374151;">Total Earnings</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1; color:#152236;">₱0</p>
                    <p style="font-size:0.7rem; color:#94a3b8; margin-top:0.25rem;">Sales module pending</p>
                </div>
                <div style="background:#f1f5f9; border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#94a3b8" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </div>
            </div>
        </div>

        {{-- Ad Spend (placeholder) --}}
        <div style="background:#ffffff; border-radius:0.75rem; padding:1.25rem; border:1px solid #e2e8f0; animation:fadeInUp 0.35s ease-out both; animation-delay:300ms; transition:transform 150ms,box-shadow 150ms;"
             onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,0.08)'"
             onmouseout="this.style.transform='';this.style.boxShadow=''">
            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div>
                    <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.05em; text-transform:uppercase; opacity:0.5; margin-bottom:0.25rem; color:#374151;">Ad Spend</p>
                    <p style="font-size:2.25rem; font-weight:800; line-height:1; color:#152236;">₱0</p>
                    <p style="font-size:0.7rem; color:#94a3b8; margin-top:0.25rem;">Campaigns module pending</p>
                </div>
                <div style="background:#f1f5f9; border-radius:0.625rem; padding:0.5rem;">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="#94a3b8" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 1 8.835-2.535m0 0A23.74 23.74 0 0 1 18.795 3c1.167 0 2.315.103 3.432.304a1.125 1.125 0 0 1 .933 1.237c-.06.37-.147.737-.258 1.1" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    {{-- Performance Snapshot Hero --}}
    @php
        $conversionRate = $this->leadStats['total'] > 0
            ? round($this->leadStats['converted'] / $this->leadStats['total'] * 100, 1)
            : null;
    @endphp
    <div class="mb-6" style="background:linear-gradient(135deg,#0D3D39 0%,#134E4A 50%,#0F766E 100%); border-radius:0.75rem; padding:1.5rem; color:white; animation:fadeInUp 0.35s ease-out both; animation-delay:325ms;">
        <div style="display:flex; align-items:center; justify-content:space-between;">
            <div>
                <p style="font-size:0.7rem; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; opacity:0.65; margin-bottom:0.5rem;">Performance Snapshot</p>
                <div style="display:flex; align-items:baseline; gap:0.75rem;">
                    <p style="font-size:3.5rem; font-weight:900; line-height:1; letter-spacing:-0.02em;">
                        {{ $conversionRate !== null ? $conversionRate.'%' : '—' }}
                    </p>
                    <div>
                        <p style="font-size:0.875rem; font-weight:600; opacity:0.9;">Conversion Rate</p>
                        <p style="font-size:0.75rem; opacity:0.55;">
                            {{ $this->leadStats['converted'] }} converted out of {{ $this->leadStats['total'] }} total leads
                        </p>
                    </div>
                </div>
            </div>
            <div style="opacity:0.12;">
                <svg width="80" height="80" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Charts row: Monthly Sales Line + Lead Sources Donut --}}
    @php
        $lineLabels = array_keys($this->salesStats['monthly_sales']);
        $lineValues = array_values($this->salesStats['monthly_sales']);
        // Split Facebook by page name; keep other sources (reddit, telegram, etc.) as-is
        $combinedSources = $this->postStats['by_source']->except(['facebook'])->toArray();
        foreach ($this->byPage as $pageName => $count) {
            $combinedSources[$pageName] = $count;
        }
        // Legacy Facebook posts with no page_name yet
        $facebookTotal = $this->postStats['by_source']['facebook'] ?? 0;
        $namedTotal = array_sum($this->byPage);
        if ($facebookTotal > $namedTotal) {
            $combinedSources['Facebook'] = $facebookTotal - $namedTotal;
        }
        $sourceLabels = array_keys($combinedSources);
        $sourceValues = array_values($combinedSources);
        $sourceColors = ['#0F766E', '#3b82f6', '#f59e0b', '#8b5cf6', '#f87171', '#a78bfa', '#fb7185'];
    @endphp
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;" class="mb-4">

        {{-- Monthly Sales Line Chart --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:375ms;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-800">Monthly Sales (TCP)</h2>
                <a href="{{ route('sales') }}" class="text-xs hover:underline" style="color:#0F766E;">View Sales →</a>
            </div>
            @if(empty($lineLabels))
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="#cbd5e1" stroke-width="1.5" class="mb-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />
                    </svg>
                    <p class="text-sm text-gray-400">No sold units yet.</p>
                </div>
            @else
                <div x-data="{
                    init() {
                        new Chart(this.$refs.canvas, {
                            type: 'line',
                            data: {
                                labels: @js($lineLabels),
                                datasets: [{
                                    label: 'TCP (₱)',
                                    data: @js($lineValues),
                                    borderColor: '#0F766E',
                                    backgroundColor: 'rgba(15,118,110,0.08)',
                                    fill: true,
                                    tension: 0.4,
                                    pointRadius: 4,
                                    pointBackgroundColor: '#0F766E'
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: { legend: { display: false } },
                                scales: {
                                    y: {
                                        beginAtZero: true,
                                        ticks: { callback: v => '₱' + (v/1e6).toFixed(1) + 'M' }
                                    }
                                }
                            }
                        });
                    }
                }" x-init="init()">
                    <canvas x-ref="canvas" height="180"></canvas>
                </div>
            @endif
        </div>

        {{-- Lead Sources Donut Chart --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:400ms;">
            <h2 class="text-sm font-semibold text-gray-800 mb-4">Lead Sources</h2>
            @if(empty($sourceLabels))
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="#cbd5e1" stroke-width="1.5" class="mb-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 1 8.835-2.535m0 0A23.74 23.74 0 0 1 18.795 3c1.167 0 2.315.103 3.432.304a1.125 1.125 0 0 1 .933 1.237c-.06.37-.147.737-.258 1.1" />
                    </svg>
                    <p class="text-sm text-gray-400">No posts pulled yet.</p>
                </div>
            @else
                <div x-data="{
                    init() {
                        new Chart(this.$refs.canvas, {
                            type: 'doughnut',
                            data: {
                                labels: @js($sourceLabels),
                                datasets: [{
                                    data: @js($sourceValues),
                                    backgroundColor: @js($sourceColors),
                                    borderWidth: 2,
                                    borderColor: '#ffffff'
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { position: 'bottom', labels: { padding: 12, font: { size: 12 } } }
                                }
                            }
                        });
                    }
                }" x-init="init()">
                    <div style="height:400px; position:relative;">
                        <canvas x-ref="canvas"></canvas>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Follow-up Priorities + Sales by Project --}}
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;" class="mb-4">

        {{-- Follow-up Priorities --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:425ms;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-800">Follow-up Priorities</h2>
                <a href="{{ route('leads') }}" class="text-xs hover:underline" style="color:#0F766E;">View all →</a>
            </div>
            @if($this->followUpPriorities->isEmpty())
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="#cbd5e1" stroke-width="1.5" class="mb-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <p class="text-sm text-gray-400">No overdue or due-today follow-ups.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($this->followUpPriorities as $lead)
                        @php $isOverdue = $lead->follow_up_at->lt(now()->startOfDay()); @endphp
                        <div style="display:flex; align-items:center; gap:0.75rem; padding:0.625rem 0.75rem; border-radius:0.5rem; background:{{ $isOverdue ? '#fef2f2' : '#fffbeb' }};">
                            <span style="font-size:0.6rem; font-weight:700; letter-spacing:0.05em; padding:0.2rem 0.5rem; border-radius:999px; flex-shrink:0; {{ $isOverdue ? 'background:#fecaca; color:#991b1b;' : 'background:#fde68a; color:#92400e;' }}">
                                {{ $isOverdue ? 'OVERDUE' : 'TODAY' }}
                            </span>
                            <div style="flex:1; min-width:0;">
                                <p style="font-size:0.8rem; font-weight:600; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $lead->author_name ?? 'Unknown' }}</p>
                                <p style="font-size:0.7rem; color:#94a3b8;">{{ ucfirst($lead->source ?? 'unknown') }} · {{ $lead->follow_up_at->format('M j') }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Sales by Project --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:450ms;">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-800">Sales by Project</h2>
                <a href="{{ route('projects') }}" class="text-xs hover:underline" style="color:#0F766E;">View projects →</a>
            </div>
            @php
                $byProject = $this->salesStats['by_project'];
                $maxTcp = $byProject ? max(array_values($byProject)) : 0;
            @endphp
            @if(empty($byProject))
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <svg width="32" height="32" fill="none" viewBox="0 0 24 24" stroke="#cbd5e1" stroke-width="1.5" class="mb-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Zm0 3h.008v.008h-.008v-.008Z" />
                    </svg>
                    <p class="text-sm text-gray-400">No sold units yet.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($byProject as $projectName => $tcp)
                        <div style="display:flex; align-items:center; gap:0.75rem;">
                            <span style="font-size:0.75rem; color:#374151; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; width:7rem; flex-shrink:0;" title="{{ $projectName }}">{{ $projectName }}</span>
                            <div style="flex:1; background:#f1f5f9; border-radius:999px; height:8px; overflow:hidden;">
                                <div style="width:{{ round($tcp / max($maxTcp, 1) * 100) }}%; background:#0F766E; height:8px; border-radius:999px; animation:growBar 0.6s ease-out both; animation-delay:500ms;"></div>
                            </div>
                            <span style="font-size:0.8rem; font-weight:700; color:#1e293b; width:5.5rem; text-align:right; flex-shrink:0;">₱{{ number_format($tcp / 1_000_000, 1) }}M</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Existing middle row: Leads by status + Post classification --}}
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem;" class="mb-4">

        {{-- Leads by status --}}
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:475ms;">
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
        <div class="bg-white rounded-xl border border-gray-200 p-5" style="animation:fadeInUp 0.35s ease-out both; animation-delay:500ms;">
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

                {{-- By Page breakdown --}}
                @if(!empty($this->byPage))
                    <div class="border-t border-gray-100 pt-4">
                        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3">By Page</p>
                        <div class="space-y-2">
                            @foreach($this->byPage as $pageName => $count)
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <img src="/logos/facebook.png" width="14" height="14" alt="">
                                        <span class="text-sm text-gray-600">{{ $pageName }}</span>
                                    </div>
                                    <span class="text-sm font-bold text-gray-800">{{ $count }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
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

@assets
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endassets
