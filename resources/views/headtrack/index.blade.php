@extends('headtrack._layout')

@section('title', 'Daily Whereabouts Check-in')

@section('content')
@php
    // Map any status title to cohesive icon, subtitle, and color tokens
    $resolveStatusMeta = function (string $title, int $index = 0): array {
        $lower = strtolower($title);

        if (str_contains($lower, 'office') || str_contains($lower, 'available') || str_contains($lower, 'on-site') || str_contains($lower, 'onsite') || str_contains($lower, 'present')) {
            return [
                'icon'       => 'apartment',
                'subtitle'   => 'On-site at HQ',
                'iconBg'     => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                'pill'       => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-500/30',
                'bar'        => 'bg-emerald-500',
                'hex'        => '#10b981',
            ];
        }

        if (str_contains($lower, 'official') || str_contains($lower, 'business') || str_contains($lower, 'field') || str_contains($lower, 'meeting') || str_contains($lower, 'travel')) {
            return [
                'icon'       => 'work_outline',
                'subtitle'   => 'Field visit or client site',
                'iconBg'     => 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
                'pill'       => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200/70 dark:border-blue-500/30',
                'bar'        => 'bg-blue-600',
                'hex'        => '#2563eb',
            ];
        }

        if (str_contains($lower, 'leave') || str_contains($lower, 'vacation') || str_contains($lower, 'sick') || str_contains($lower, 'absent') || str_contains($lower, 'off')) {
            return [
                'icon'       => 'event_busy',
                'subtitle'   => 'Vacation or sick leave',
                'iconBg'     => 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400',
                'pill'       => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300 border border-amber-200/70 dark:border-amber-500/30',
                'bar'        => 'bg-amber-500',
                'hex'        => '#f59e0b',
            ];
        }

        if (str_contains($lower, 'remote') || str_contains($lower, 'wfh') || str_contains($lower, 'home') || str_contains($lower, 'hybrid')) {
            return [
                'icon'       => 'home_work',
                'subtitle'   => 'Working off-site',
                'iconBg'     => 'bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400',
                'pill'       => 'bg-teal-50 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300 border border-teal-200/70 dark:border-teal-500/30',
                'bar'        => 'bg-teal-500',
                'hex'        => '#14b8a6',
            ];
        }

        $fallbacks = [
            [
                'icon'     => 'schedule',
                'subtitle' => 'Scheduled whereabouts',
                'iconBg'   => 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
                'pill'     => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-500/30',
                'bar'      => 'bg-indigo-500',
                'hex'      => '#6366f1',
            ],
            [
                'icon'     => 'verified_user',
                'subtitle' => 'Availability status',
                'iconBg'   => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
                'pill'     => 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300 border border-sky-200/70 dark:border-sky-500/30',
                'bar'      => 'bg-sky-500',
                'hex'      => '#0ea5e9',
            ],
            [
                'icon'     => 'assignment_ind',
                'subtitle' => 'Availability status',
                'iconBg'   => 'bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400',
                'pill'     => 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300 border border-purple-200/70 dark:border-purple-500/30',
                'bar'      => 'bg-purple-500',
                'hex'      => '#8b5cf6',
            ],
            [
                'icon'     => 'info_outline',
                'subtitle' => 'Availability status',
                'iconBg'   => 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400',
                'pill'     => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300 border border-rose-200/70 dark:border-rose-500/30',
                'bar'      => 'bg-rose-500',
                'hex'      => '#f43f5e',
            ],
        ];

        return $fallbacks[$index % count($fallbacks)];
    };

    $avatarPalette = [
        'bg-blue-700 text-white',
        'bg-amber-700 text-white',
        'bg-emerald-600 text-white',
        'bg-teal-700 text-white',
        'bg-indigo-600 text-white',
        'bg-rose-600 text-white',
    ];

    $signatoryOptions = $signatories->map(function ($s) {
        $name = $s->employee->full_name ?? $s->employee->name ?? ('Head #' . $s->id);
        $position = $s->position ?? '';
        $department = $s->department->title ?? $s->department->acronym ?? '';
        $label = $position ? ($name . ' — ' . $position) : $name;

        return [
            'id'         => (string) $s->id,
            'name'       => $name,
            'position'   => $position,
            'department' => $department,
            'label'      => $label,
            'initials'   => collect(explode(' ', trim($name)))
                ->filter()
                ->take(2)
                ->map(fn ($p) => strtoupper(substr($p, 0, 1)))
                ->implode(''),
        ];
    })->values();

    $collection = $headTracks->getCollection();
    $todayRecordCount = $collection->filter(fn ($r) => $r->date && $r->date->isToday())->count();

    $periodTitles = [
        'today'   => 'Daily Summary',
        'weekly'  => 'Weekly Summary',
        'monthly' => 'Monthly Summary',
        'custom'  => 'Date Range Summary',
    ];
    $activePeriodTitle = $periodTitles[$period] ?? 'Summary';

    $trendSeriesWithColors = collect($trendChartData['series'] ?? [])
        ->values()
        ->map(function ($series, $idx) use ($resolveStatusMeta) {
            $meta = $resolveStatusMeta($series['name'], $idx);
            return [
                'name'  => $series['name'],
                'data'  => $series['data'],
                'color' => $meta['hex'],
            ];
        })
        ->all();
@endphp

<div
    x-data="whereaboutsDashboard({
        signatories: @js($signatoryOptions),
        initialEmployeeId: @js((string) old('employee_id', '')),
        initialStatusId: @js((string) old('head_track_status_id', '')),
        initialDate: @js(old('date', date('Y-m-d'))),
        todayDate: @js(date('Y-m-d')),
        initialTimeStart: @js(old('time_start', '')),
        initialTimeEnd: @js(old('time_end', '')),
        showCustomRange: {{ $period === 'custom' ? 'true' : 'false' }},
        customStart: @js($rangeStart->toDateString()),
        customEnd: @js($rangeEnd->toDateString())
    })"
    class="space-y-6"
>
    {{-- Page Heading --}}
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                Daily whereabouts check-in
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-2xl">
                Select a head and log today's status. Switch between daily, weekly, monthly, or custom date range summaries.
            </p>
        </div>

        {{-- Summary Period Switcher --}}
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <div class="inline-flex items-center rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 p-1 shadow-sm">
                <a
                    href="{{ route('headtrack.index', ['period' => 'today']) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $period === 'today' ? 'bg-blue-700 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700' }}"
                >
                    Today
                </a>
                <a
                    href="{{ route('headtrack.index', ['period' => 'weekly']) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $period === 'weekly' ? 'bg-blue-700 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700' }}"
                >
                    Weekly
                </a>
                <a
                    href="{{ route('headtrack.index', ['period' => 'monthly']) }}"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $period === 'monthly' ? 'bg-blue-700 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700' }}"
                >
                    Monthly
                </a>
                <button
                    type="button"
                    @click="showCustomRange = !showCustomRange"
                    :class="showCustomRange || @js($period === 'custom')
                        ? 'bg-blue-700 text-white shadow-sm'
                        : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold transition"
                >
                    <i class="material-icons text-sm">date_range</i>
                    <span>Date Range</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Collapsible Custom Date Range Picker Bar --}}
    <div
        x-show="showCustomRange"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 p-4 sm:px-5 shadow-sm"
    >
        <form action="{{ route('headtrack.index') }}" method="GET" class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <input type="hidden" name="period" value="custom">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1 max-w-xl">
                <div>
                    <label for="range_start_date" class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">
                        Start Date
                    </label>
                    <input
                        type="date"
                        id="range_start_date"
                        name="start_date"
                        x-model="customStart"
                        required
                        class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-slate-50/70 dark:bg-slate-900/70 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                    >
                </div>
                <div>
                    <label for="range_end_date" class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">
                        End Date
                    </label>
                    <input
                        type="date"
                        id="range_end_date"
                        name="end_date"
                        x-model="customEnd"
                        :min="customStart || null"
                        required
                        class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-slate-50/70 dark:bg-slate-900/70 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                    >
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="applyQuickRange(7)"
                    class="px-2.5 py-2 rounded-xl border border-gray-200 dark:border-slate-600 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    Last 7 Days
                </button>
                <button type="button" @click="applyQuickRange(30)"
                    class="px-2.5 py-2 rounded-xl border border-gray-200 dark:border-slate-600 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    Last 30 Days
                </button>
                <button type="button" @click="applyLastMonth()"
                    class="px-2.5 py-2 rounded-xl border border-gray-200 dark:border-slate-600 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    Last Month
                </button>
                <button type="submit"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold shadow-sm transition">
                    <i class="material-icons text-sm">filter_alt</i>
                    <span>Apply Range</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Active Period Context Pill --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-2 text-gray-600 dark:text-gray-300 font-medium">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-semibold border border-blue-100 dark:border-blue-500/20">
                <i class="material-icons text-sm">calendar_month</i>
                <span>{{ $rangeLabel }}</span>
            </span>
            @if(!empty($scopedDepartment))
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-700/80 text-slate-700 dark:text-slate-200 font-semibold border border-slate-200/80 dark:border-slate-600">
                    <i class="material-icons text-sm text-slate-500 dark:text-slate-400">apartment</i>
                    <span>{{ $scopedDepartment->title ?? $scopedDepartment->acronym }}</span>
                </span>
            @endif
            <span class="text-gray-400 dark:text-slate-500">&bull;</span>
            <span>{{ $summaryStats['unique_heads'] }} of {{ $summaryStats['total_heads'] }} {{ $summaryStats['total_heads'] === 1 ? 'head' : 'heads' }} logged</span>
        </div>

        @if($period !== 'today')
            <a href="{{ route('headtrack.index', ['period' => 'today']) }}"
               class="inline-flex items-center gap-1 font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                <i class="material-icons text-sm">restart_alt</i>
                <span>Back to Today</span>
            </a>
        @endif
    </div>

    @if(!empty($encoderMissingDepartment))
        <div class="rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50 dark:bg-amber-950/40 px-4 py-3 text-xs font-medium text-amber-800 dark:text-amber-200 flex items-center gap-2.5">
            <i class="material-icons text-base text-amber-600 dark:text-amber-400 shrink-0">warning_amber</i>
            <span>Your account is not linked to a department in the Employee Masterlist yet, so no heads are displayed. Please contact an administrator to assign your department.</span>
        </div>
    @endif

    {{-- Top Row: Status Summary Cards --}}
    @if($statuses->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @foreach($statuses as $idx => $status)
                @php
                    $meta = $resolveStatusMeta($status->title, $idx);
                    $count = $statusCounts[$status->id] ?? 0;
                    $pct = $summaryStats['status_total'] > 0
                        ? round(($count / $summaryStats['status_total']) * 100)
                        : 0;
                @endphp
                <button
                    type="button"
                    @click="selectStatus('{{ $status->id }}')"
                    :class="selectedStatusId === '{{ $status->id }}'
                        ? 'border-blue-500 ring-2 ring-blue-500/15 dark:border-blue-400'
                        : 'border-gray-200/90 dark:border-slate-700 hover:border-gray-300 dark:hover:border-slate-600'"
                    class="w-full text-left rounded-2xl bg-white dark:bg-slate-800 border p-5 shadow-sm transition group"
                >
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300 truncate">
                            {{ $status->title }}
                        </span>
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $meta['iconBg'] }} transition-transform group-hover:scale-105">
                            <i class="material-icons text-lg">{{ $meta['icon'] }}</i>
                        </span>
                    </div>
                    <div class="mt-4 flex items-baseline justify-between gap-2">
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $count }}</span>
                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                @if($period === 'today')
                                    {{ $count === 1 ? 'head' : 'heads' }}
                                @else
                                    {{ $count === 1 ? 'head entry' : 'head entries' }}
                                @endif
                            </span>
                        </div>
                        @if($period !== 'today' && $summaryStats['status_total'] > 0)
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                {{ $pct }}%
                            </span>
                        @endif
                    </div>
                </button>
            @endforeach
        </div>
    @endif

    {{-- Daily Availability Trend Line Chart --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-5">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400">
                    <i class="material-icons text-xl">show_chart</i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white leading-tight">
                        Daily Availability Trend
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Number of heads in office versus official business, travel, leave, or remote across each day.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if(($trendChartData['totalCount'] ?? 0) === 0)
                    <span class="px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-semibold">
                        No logs in window yet
                    </span>
                @endif
                <span class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                    {{ $trendChartData['periodLabel'] ?? '' }}
                </span>
            </div>
        </div>

        @if(count($trendSeriesWithColors) > 0)
            <div id="daily-availability-trend-chart" class="w-full h-[310px] sm:h-[340px]"></div>
        @else
            <div class="py-12 text-center text-xs text-gray-500 dark:text-gray-400 rounded-xl border border-dashed border-gray-200 dark:border-slate-700">
                Configure active availability statuses to visualize the daily trend chart.
            </div>
        @endif
    </div>

    {{-- Weekly / Monthly / Custom Date Range Breakdown Summary --}}
    @if($period !== 'today')
        <div x-data="{ summarySearch: '' }" class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 shadow-sm overflow-hidden">
            {{-- Summary Header --}}
            <div class="px-6 py-5 border-b border-gray-100 dark:border-slate-700/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $activePeriodTitle }}</h2>
                        <span class="px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                            {{ $summaryStats['days_span'] }} {{ $summaryStats['days_span'] === 1 ? 'day' : 'days' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Per-head whereabouts breakdown for {{ $rangeLabel }}
                    </p>
                </div>

                {{-- Mini Stats Strip --}}
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <div class="px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-gray-200/80 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-gray-400">Heads Logged:</span>
                        <span class="font-bold text-gray-900 dark:text-white ml-1">{{ $summaryStats['unique_heads'] }} / {{ $summaryStats['total_heads'] }}</span>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-gray-200/80 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-gray-400">Daily Records:</span>
                        <span class="font-bold text-gray-900 dark:text-white ml-1">{{ $summaryStats['total_records'] }}</span>
                    </div>
                    <div class="px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-gray-200/80 dark:border-slate-700">
                        <span class="text-gray-500 dark:text-gray-400">Active Logs:</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 ml-1">{{ $summaryStats['total_active_logs'] }}</span>
                    </div>
                </div>
            </div>

            {{-- Status Distribution Stacked Bar --}}
            @if($summaryStats['status_total'] > 0 && $statuses->count() > 0)
                <div class="px-6 py-4 bg-slate-50/50 dark:bg-slate-900/30 border-b border-gray-100 dark:border-slate-700/80 space-y-2.5">
                    <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-slate-700">
                        @foreach($statuses as $idx => $status)
                            @php
                                $count = $statusCounts[$status->id] ?? 0;
                                $widthPct = $summaryStats['status_total'] > 0 ? ($count / $summaryStats['status_total']) * 100 : 0;
                                $meta = $resolveStatusMeta($status->title, $idx);
                            @endphp
                            @if($count > 0)
                                <div
                                    style="width: {{ number_format($widthPct, 2) }}%"
                                    class="{{ $meta['bar'] }} h-full transition-all"
                                    title="{{ $status->title }}: {{ $count }} ({{ round($widthPct) }}%)"
                                ></div>
                            @endif
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs">
                        @foreach($statuses as $idx => $status)
                            @php
                                $count = $statusCounts[$status->id] ?? 0;
                                $pct = $summaryStats['status_total'] > 0 ? round(($count / $summaryStats['status_total']) * 100) : 0;
                                $meta = $resolveStatusMeta($status->title, $idx);
                            @endphp
                            <div class="inline-flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                                <span class="h-2.5 w-2.5 rounded-full {{ $meta['bar'] }}"></span>
                                <span class="font-medium">{{ $status->title }}:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $count }}</span>
                                <span class="text-gray-400 dark:text-slate-500">({{ $pct }}%)</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Per-Head Matrix Table --}}
            @if($headSummaries->count() > 0)
                <div class="px-6 py-3 border-b border-gray-100 dark:border-slate-700/80 flex items-center justify-between gap-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        Breakdown by Head
                    </span>
                    <div class="relative w-56">
                        <i class="material-icons text-base text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">search</i>
                        <input
                            type="text"
                            x-model.debounce.150ms="summarySearch"
                            placeholder="Filter heads..."
                            class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-slate-50/70 dark:bg-slate-900/70 pl-9 pr-3 py-1.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 outline-none"
                        >
                    </div>
                </div>

                <div class="overflow-x-auto ht-scroll">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/80 dark:bg-slate-700/50 border-b border-gray-200/80 dark:border-slate-700 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            <tr>
                                <th class="px-6 py-3 font-semibold">Head</th>
                                @foreach($statuses as $status)
                                    <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">{{ $status->title }}</th>
                                @endforeach
                                <th class="px-4 py-3 font-semibold text-center whitespace-nowrap">Days Logged</th>
                                <th class="px-6 py-3 font-semibold text-right whitespace-nowrap">Latest</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-slate-700/70">
                            @foreach($headSummaries as $idx => $head)
                                @php
                                    $avatarClass = $avatarPalette[($head['signatory_id'] ?? $idx) % count($avatarPalette)];
                                    $headHaystack = strtolower($head['name'] . ' ' . $head['position'] . ' ' . $head['department']);
                                @endphp
                                <tr
                                    x-show="!summarySearch.trim() || @js($headHaystack).includes(summarySearch.trim().toLowerCase())"
                                    class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition-colors"
                                >
                                    <td class="px-6 py-3.5">
                                        <a href="{{ route('headtrack.show', $head['latest_record']) }}" class="flex items-center gap-3 group">
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $avatarClass }}">
                                                {{ $head['initials'] ?: 'NA' }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-gray-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition truncate">
                                                    {{ $head['name'] }}
                                                </p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs">
                                                    {{ $head['position'] }}@if($head['position'] && $head['department']) &middot; @endif{{ $head['department'] }}
                                                </p>
                                            </div>
                                        </a>
                                    </td>

                                    @foreach($statuses as $sIdx => $status)
                                        @php
                                            $sCount = $head['by_status'][$status->id] ?? 0;
                                            $sMeta = $resolveStatusMeta($status->title, $sIdx);
                                        @endphp
                                        <td class="px-4 py-3.5 text-center">
                                            @if($sCount > 0)
                                                <span class="inline-flex items-center justify-center min-w-[28px] px-2 py-0.5 rounded-lg text-xs font-bold {{ $sMeta['pill'] }}">
                                                    {{ $sCount }}
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-300 dark:text-slate-600">&mdash;</span>
                                            @endif
                                        </td>
                                    @endforeach

                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-slate-100 dark:bg-slate-700 text-gray-900 dark:text-white">
                                            {{ $head['days_logged'] }}
                                        </span>
                                    </td>

                                    <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                        @if($head['latest_status'])
                                            <p class="text-xs font-semibold text-gray-900 dark:text-white">{{ $head['latest_status'] }}</p>
                                            <p class="text-[11px] text-gray-400 dark:text-slate-500">{{ $head['latest_date'] }}</p>
                                        @else
                                            <span class="text-xs text-gray-400 italic">No active status</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-12 px-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    No whereabouts entries were logged during <strong>{{ $rangeLabel }}</strong>.
                </div>
            @endif
        </div>
    @endif

    {{-- Main 2-Column Workspace --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">

        {{-- Left Column: Log Daily Status Form --}}
        <div class="xl:col-span-7 rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 p-6 shadow-sm">
            {{-- Card Header --}}
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">Log daily status</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Choose a head and set their whereabouts for today.
                    </p>
                </div>
                <span
                    class="shrink-0 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-700 text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300"
                    x-text="date === todayDate ? 'TODAY' : date"
                >TODAY</span>
            </div>

            <div class="my-5 border-t border-gray-100 dark:border-slate-700/80"></div>

            {{-- Validation Errors --}}
            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('headtrack.quick-checkin') }}" method="POST" @submit="handleCheckinSubmit($event)">
                @csrf
                <input type="hidden" name="employee_id" :value="selectedEmployeeId">
                <input type="hidden" name="head_track_status_id" :value="selectedStatusId">

                {{-- Head Searchable Combobox --}}
                <div class="relative" @click.outside="dropdownOpen = false">
                    <label for="checkin_head_input" class="block text-xs font-semibold text-gray-800 dark:text-gray-200 mb-2">
                        Head
                    </label>

                    <div
                        @click="openDropdown()"
                        :class="dropdownOpen
                            ? 'border-blue-500 ring-2 ring-blue-500/20'
                            : 'border-gray-200 dark:border-slate-600 hover:border-gray-300 dark:hover:border-slate-500'"
                        class="flex items-center gap-2.5 rounded-xl border bg-white dark:bg-slate-900/70 px-3.5 py-2.5 transition cursor-text"
                    >
                        <i class="material-icons text-lg text-gray-400 dark:text-slate-400 shrink-0">manage_accounts</i>
                        <input
                            id="checkin_head_input"
                            type="text"
                            x-model="employeeQuery"
                            @focus="openDropdown()"
                            @input="dropdownOpen = true; if (!employeeQuery.trim()) selectedEmployeeId = ''"
                            placeholder="Select or type head name..."
                            autocomplete="off"
                            class="w-full bg-transparent border-0 p-0 text-sm font-medium text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:ring-0 outline-none"
                        >
                        <button
                            type="button"
                            x-show="employeeQuery.length > 0"
                            x-cloak
                            @click.stop="clearEmployee()"
                            aria-label="Clear head selection"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-0.5 shrink-0"
                        >
                            <i class="material-icons text-base">close</i>
                        </button>
                        <button
                            type="button"
                            @click.stop="dropdownOpen = !dropdownOpen"
                            aria-label="Toggle directory list"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-0.5 shrink-0"
                        >
                            <i class="material-icons text-lg transition-transform duration-150" :class="dropdownOpen ? 'rotate-180' : ''">expand_more</i>
                        </button>
                    </div>

                    <p class="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                        Type to filter by name or department, or pick from the directory.
                    </p>

                    {{-- Dropdown List --}}
                    <div
                        x-show="dropdownOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="absolute left-0 right-0 z-30 mt-1.5 max-h-64 overflow-y-auto ht-scroll rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 shadow-xl divide-y divide-gray-100 dark:divide-slate-700/70"
                    >
                        <template x-for="person in filteredSignatories" :key="person.id">
                            <button
                                type="button"
                                @click="chooseEmployee(person)"
                                :class="selectedEmployeeId === person.id
                                    ? 'bg-blue-50 dark:bg-blue-500/15'
                                    : 'hover:bg-gray-50 dark:hover:bg-slate-700/60'"
                                class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-left transition"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        :class="selectedEmployeeId === person.id
                                            ? 'bg-blue-600 text-white'
                                            : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300'"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                        x-text="person.initials || 'NA'"
                                    ></span>
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="person.name"></p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                            <span x-text="person.position || 'Head'"></span>
                                            <template x-if="person.department">
                                                <span x-text="' · ' + person.department"></span>
                                            </template>
                                        </p>
                                    </div>
                                </div>
                                <i x-show="selectedEmployeeId === person.id" class="material-icons text-lg text-blue-600 dark:text-blue-400 shrink-0">check_circle</i>
                            </button>
                        </template>

                        <div x-show="filteredSignatories.length === 0" class="py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                            No matching head found.
                        </div>
                    </div>
                </div>

                {{-- Status of the Day (2-Column Interactive Cards) --}}
                <div class="mt-5">
                    <label class="block text-xs font-semibold text-gray-800 dark:text-gray-200 mb-2.5">
                        Status of the day
                    </label>

                    @if($statuses->count() > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($statuses as $idx => $status)
                                @php
                                    $meta = $resolveStatusMeta($status->title, $idx);
                                @endphp
                                <button
                                    type="button"
                                    @click="selectStatus('{{ $status->id }}')"
                                    :class="selectedStatusId === '{{ $status->id }}'
                                        ? 'bg-blue-50/90 dark:bg-blue-500/15 border-blue-600 dark:border-blue-400 ring-1 ring-blue-600/20'
                                        : 'bg-slate-50/90 dark:bg-slate-900/40 border-gray-200 dark:border-slate-700 hover:bg-slate-100/80 dark:hover:bg-slate-700/40 hover:border-gray-300 dark:hover:border-slate-600'"
                                    class="flex items-center gap-3.5 rounded-xl border p-3.5 text-left transition-all"
                                >
                                    <span
                                        :class="selectedStatusId === '{{ $status->id }}'
                                            ? 'bg-blue-600 text-white shadow-sm'
                                            : '{{ $meta['iconBg'] }}'"
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl transition-colors"
                                    >
                                        <i class="material-icons text-lg">{{ $meta['icon'] }}</i>
                                    </span>
                                    <div class="min-w-0">
                                        <p
                                            :class="selectedStatusId === '{{ $status->id }}'
                                                ? 'text-blue-700 dark:text-blue-300'
                                                : 'text-gray-900 dark:text-white'"
                                            class="text-sm font-bold leading-tight truncate"
                                        >
                                            {{ $status->title }}
                                        </p>
                                        <p
                                            :class="selectedStatusId === '{{ $status->id }}'
                                                ? 'text-blue-600/90 dark:text-blue-300/80'
                                                : 'text-gray-500 dark:text-gray-400'"
                                            class="text-xs mt-0.5 leading-snug truncate"
                                        >
                                            {{ $meta['subtitle'] }}
                                        </p>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-gray-300 dark:border-slate-600 p-4 text-center text-xs text-gray-500 dark:text-gray-400">
                            No active statuses configured yet.
                        </div>
                    @endif
                </div>

                {{-- Collapsible Additional Details Accordion --}}
                <div class="mt-5">
                    <button
                        type="button"
                        @click="showDetails = !showDetails"
                        class="w-full flex items-center justify-between gap-3 rounded-xl border border-gray-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-900/40 hover:bg-slate-100/80 dark:hover:bg-slate-700/50 px-4 py-3 text-left transition"
                    >
                        <div class="flex items-center gap-2.5 min-w-0">
                            <i class="material-icons text-base text-blue-600 dark:text-blue-400 shrink-0">tune</i>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 shrink-0">Additional details</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 truncate">(date, time start, time end)</span>
                            <span
                                x-show="date !== todayDate || timeStart || timeEnd"
                                x-cloak
                                class="h-2 w-2 rounded-full bg-blue-600 shrink-0"
                                title="Custom details set"
                            ></span>
                        </div>
                        <i class="material-icons text-lg text-gray-400 transition-transform duration-200 shrink-0" :class="showDetails ? 'rotate-180' : ''">expand_more</i>
                    </button>

                    <div
                        x-show="showDetails"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="mt-3 rounded-xl border border-gray-200/90 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/30 p-4 space-y-3"
                    >
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="checkin_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Date</label>
                                    <button type="button" x-show="date !== todayDate" x-cloak @click="date = todayDate"
                                        class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Today</button>
                                </div>
                                <input
                                    type="date"
                                    id="checkin_date"
                                    name="date"
                                    x-model="date"
                                    class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="checkin_time_start" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Time Start</label>
                                    <button type="button" @click="setNow()"
                                        class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Now</button>
                                </div>
                                <input
                                    type="time"
                                    id="checkin_time_start"
                                    name="time_start"
                                    x-model="timeStart"
                                    class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="checkin_time_end" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Time End</label>
                                    <button type="button" x-show="timeStart" x-cloak @click="addOneHour()"
                                        class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">+1 hr</button>
                                </div>
                                <input
                                    type="time"
                                    id="checkin_time_end"
                                    name="time_end"
                                    x-model="timeEnd"
                                    :min="timeStart || null"
                                    class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>
                        </div>

                        <p x-show="hasTimeError" x-cloak class="text-xs font-medium text-amber-600 dark:text-amber-400 flex items-center gap-1">
                            <i class="material-icons text-sm">warning_amber</i>
                            Time End must be later than Time Start.
                        </p>
                    </div>
                </div>

                {{-- Inline Form Hint if Missing Selection --}}
                <p x-show="validationHint" x-cloak class="mt-3 text-xs font-medium text-red-600 dark:text-red-400 flex items-center gap-1.5">
                    <i class="material-icons text-sm">info</i>
                    <span x-text="validationHint"></span>
                </p>

                {{-- Action Buttons --}}
                <div class="mt-6 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3">
                    <button
                        type="button"
                        @click="clearAll()"
                        class="inline-flex items-center justify-center rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 px-5 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 transition"
                    >
                        Clear Selection
                    </button>

                    <button
                        type="submit"
                        :disabled="submitting || hasTimeError"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 hover:bg-blue-800 disabled:opacity-50 px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-700/20 transition"
                    >
                        <i class="material-icons text-lg" x-text="submitting ? 'hourglass_top' : 'check_circle_outline'">check_circle_outline</i>
                        <span x-text="submitting ? 'Recording...' : 'Record Daily Status'">Record Daily Status</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Column: Recent Check-ins --}}
        <div class="xl:col-span-5 rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 p-6 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">Recent check-ins</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ $period === 'today' ? 'Latest whereabouts logged today' : 'Latest whereabouts in selected period' }}
                    </p>
                </div>
                <span class="shrink-0 px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    {{ $periodLoggedCount }} logged
                </span>
            </div>

            @if($recentCheckins->count() > 0)
                <div class="mt-5 space-y-3 max-h-[530px] overflow-y-auto ht-scroll pr-0.5">
                    @foreach($recentCheckins as $idx => $checkin)
                        @php
                            $track   = $checkin->headTrack;
                            $sig     = $track?->employee;
                            $empName = $sig?->employee?->full_name ?? $sig?->employee?->name ?? 'N/A';
                            $empPos  = $sig?->position ?? '';
                            $empDept = $sig?->department?->title ?? $sig?->department?->acronym ?? '';
                            $initials = collect(explode(' ', trim($empName)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($p) => strtoupper(substr($p, 0, 1)))
                                ->implode('');
                            $avatarClass = $avatarPalette[($sig?->id ?? $idx) % count($avatarPalette)];
                            $statusTitle = $checkin->status->title ?? 'Updated';
                            $statusMeta  = $resolveStatusMeta($statusTitle, $checkin->head_track_status_id ?? $idx);

                            $loggedTime = $checkin->time_start
                                ? \Carbon\Carbon::parse($checkin->time_start)->format('h:i A')
                                : ($checkin->created_at ? $checkin->created_at->format('h:i A') : '—');
                            $endTime = $checkin->time_end
                                ? \Carbon\Carbon::parse($checkin->time_end)->format('h:i A')
                                : null;
                        @endphp

                        <a
                            href="{{ route('headtrack.show', $track) }}"
                            class="block rounded-xl bg-slate-50/90 dark:bg-slate-900/50 border border-gray-200/80 dark:border-slate-700/80 p-4 hover:border-blue-300 dark:hover:border-blue-500/50 hover:bg-white dark:hover:bg-slate-800/80 hover:shadow-sm transition group"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold shadow-sm {{ $avatarClass }}">
                                        {{ $initials ?: 'NA' }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-blue-700 dark:group-hover:text-blue-400 transition truncate">
                                            {{ $empName }}
                                        </p>
                                        @if($empPos)
                                            <p class="text-xs text-gray-500 dark:text-gray-400 leading-snug mt-0.5 line-clamp-2">
                                                {{ $empPos }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold shrink-0 {{ $statusMeta['pill'] }}">
                                    <i class="material-icons text-xs">{{ $statusMeta['icon'] }}</i>
                                    <span>{{ $statusTitle }}</span>
                                </span>
                            </div>

                            <div class="mt-3 pt-2.5 border-t border-gray-200/70 dark:border-slate-700/70 flex items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <span class="truncate">
                                    @if($empDept && $endTime)
                                        {{ $empDept }} &middot; Until {{ $endTime }}
                                    @elseif($empDept)
                                        {{ $empDept }}
                                    @elseif($endTime)
                                        Until {{ $endTime }}
                                    @else
                                        Record #{{ $track->id }}
                                    @endif
                                </span>
                                <span class="font-mono text-[11px] font-semibold text-gray-500 dark:text-gray-400 shrink-0">
                                    @if($period !== 'today' && $track?->date)
                                        {{ $track->date->format('M d') }} &middot; {{ $loggedTime }}
                                    @else
                                        {{ $loggedTime }}
                                    @endif
                                </span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="mt-5 rounded-xl border border-dashed border-gray-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/30 py-12 px-4 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400 mb-3">
                        <i class="material-icons text-2xl">how_to_reg</i>
                    </div>
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                        {{ $period === 'today' ? 'No check-ins logged today' : 'No check-ins in this period' }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Use the form on the left to record a head's whereabouts update.
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- All Availability Records History Table --}}
    <div x-data="recordsHistoryFilter()" class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/80 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">
                        {{ $period === 'today' ? 'All availability records' : 'Availability records in period' }}
                    </h2>
                    @if($period !== 'today')
                        <a href="{{ route('headtrack.index', ['period' => 'today']) }}"
                           class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                            Show all dates
                        </a>
                    @endif
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Browse check-ins, edit entries, or inspect full daily timelines ({{ number_format($headTracks->total()) }} total)
                </p>
            </div>

            @if($headTracks->count() > 0)
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                    <div class="relative min-w-[230px]">
                        <i class="material-icons text-base text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">search</i>
                        <input
                            type="text"
                            x-model.debounce.150ms="search"
                            placeholder="Search records..."
                            class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-slate-50/70 dark:bg-slate-900/70 pl-9 pr-8 py-1.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                        <button
                            type="button"
                            x-show="search.length > 0"
                            x-cloak
                            @click="search = ''"
                            class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                        >
                            <i class="material-icons text-sm">close</i>
                        </button>
                    </div>

                    <div class="inline-flex items-center rounded-xl bg-slate-100 dark:bg-slate-900/70 p-1 text-xs font-semibold">
                        <button type="button" @click="filterMode = 'all'"
                            :class="filterMode === 'all' ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                            class="px-2.5 py-1 rounded-lg transition">All</button>
                        <button type="button" @click="filterMode = 'today'"
                            :class="filterMode === 'today' ? 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                            class="px-2.5 py-1 rounded-lg transition">Today ({{ $todayRecordCount }})</button>
                        <button type="button" @click="filterMode = 'with_logs'"
                            :class="filterMode === 'with_logs' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                            class="px-2.5 py-1 rounded-lg transition">Logged</button>
                    </div>
                </div>
            @endif
        </div>

        @if($headTracks->count() > 0)
            <div class="overflow-x-auto ht-scroll">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50/80 dark:bg-slate-700/50 border-b border-gray-200/80 dark:border-slate-700 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Date</th>
                            <th class="px-6 py-3 font-semibold">Head</th>
                            <th class="px-6 py-3 font-semibold">Latest Status</th>
                            <th class="px-6 py-3 font-semibold">Entries</th>
                            <th class="px-6 py-3 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/70">
                        @foreach($headTracks as $idx => $record)
                            @php
                                $empName = $record->employee->employee->full_name ?? $record->employee->employee->name ?? 'N/A';
                                $empPos  = $record->employee->position ?? '';
                                $empDept = $record->employee->department->title ?? $record->employee->department->acronym ?? '';
                                $empInitials = collect(explode(' ', trim($empName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($p) => strtoupper(substr($p, 0, 1)))
                                    ->implode('');
                                $avatarClass = $avatarPalette[($record->employee?->id ?? $idx) % count($avatarPalette)];
                                $activeLogs = $record->logs->where('is_cancel', false);
                                $cancelledCount = $record->logs->where('is_cancel', true)->count();
                                $latestLog = $activeLogs->sortByDesc('id')->first();
                                $latestStatusTitle = $latestLog?->status?->title ?? '';
                                $latestMeta = $latestStatusTitle ? $resolveStatusMeta($latestStatusTitle, $latestLog->head_track_status_id ?? 0) : null;
                                $isToday = $record->date && $record->date->isToday();
                                $searchIndex = strtolower(implode(' ', [
                                    $record->id,
                                    $record->date ? $record->date->format('M d, Y F Y-m-d l') : '',
                                    $empName,
                                    $empPos,
                                    $empDept,
                                    $latestStatusTitle,
                                ]));
                            @endphp
                            <tr
                                x-show="matchesRow(@js($searchIndex), {{ $isToday ? 'true' : 'false' }}, {{ $activeLogs->count() > 0 ? 'true' : 'false' }})"
                                class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition-colors"
                            >
                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <span class="font-semibold text-gray-900 dark:text-white">{{ $record->date->format('M d, Y') }}</span>
                                        @if($isToday)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">Today</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-gray-400 dark:text-slate-500">{{ $record->date->format('l') }} &middot; #{{ $record->id }}</p>
                                </td>

                                <td class="px-6 py-3.5">
                                    <a href="{{ route('headtrack.show', $record) }}" class="flex items-center gap-3 group/link">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $avatarClass }}">
                                            {{ $empInitials ?: 'NA' }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-gray-900 dark:text-white group-hover/link:text-blue-600 dark:group-hover/link:text-blue-400 transition truncate">
                                                {{ $empName }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs">
                                                {{ $empPos }}@if($empPos && $empDept) &middot; @endif{{ $empDept }}
                                            </p>
                                        </div>
                                    </a>
                                </td>

                                <td class="px-6 py-3.5">
                                    @if($latestLog && $latestMeta)
                                        <div class="flex flex-col items-start gap-1">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-xs font-semibold {{ $latestMeta['pill'] }}">
                                                <i class="material-icons text-xs">{{ $latestMeta['icon'] }}</i>
                                                <span>{{ $latestStatusTitle }}</span>
                                            </span>
                                            @if($latestLog->time_start || $latestLog->time_end)
                                                <span class="font-mono text-[11px] text-gray-400 dark:text-slate-500">
                                                    {{ $latestLog->time_start ? \Carbon\Carbon::parse($latestLog->time_start)->format('h:i A') : '—' }}
                                                    @if($latestLog->time_end)
                                                        &ndash; {{ \Carbon\Carbon::parse($latestLog->time_end)->format('h:i A') }}
                                                    @endif
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-slate-500 italic">No active logs</span>
                                    @endif
                                </td>

                                <td class="px-6 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200">
                                            {{ $activeLogs->count() }} active
                                        </span>
                                        @if($cancelledCount > 0)
                                            <span class="text-[11px] text-gray-400 dark:text-slate-500">({{ $cancelledCount }} cancelled)</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-6 py-3.5 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <a href="{{ route('headtrack.show', $record) }}"
                                           title="View timeline"
                                           class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-500/15 transition">
                                            <i class="material-icons text-lg">visibility</i>
                                        </a>
                                        <a href="{{ route('headtrack.edit', $record) }}"
                                           title="Edit record"
                                           class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-500/15 transition">
                                            <i class="material-icons text-lg">edit</i>
                                        </a>
                                        <form
                                            action="{{ route('headtrack.destroy', $record) }}"
                                            method="POST"
                                            class="inline"
                                            @submit.prevent="$dispatch('open-confirm', {
                                                form: $el,
                                                title: 'Delete Head Track Record?',
                                                message: @js('Are you sure you want to delete record #' . $record->id . ' for ' . $empName . ' (' . $record->date->format('M d, Y') . ') and all its log entries? This action cannot be undone.'),
                                                confirmText: 'Delete Record',
                                                variant: 'danger'
                                            })"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="Delete record"
                                                    class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/15 transition">
                                                <i class="material-icons text-lg">delete_outline</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($headTracks->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/80 bg-slate-50/40 dark:bg-slate-800/60">
                    {{ $headTracks->links() }}
                </div>
            @endif
        @else
            <div class="py-12 px-6 text-center text-sm text-gray-500 dark:text-gray-400">
                No availability records found for this view. Record a daily status above to add an entry.
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/highcharts@11.4.3/highcharts.min.js"></script>
<script>
    (function () {
        const trendPayload = {
            categories: @js($trendChartData['categories'] ?? []),
            series: @js($trendSeriesWithColors),
        };

        let trendChartInstance = null;

        function hexToRgba(hex, alpha) {
            const clean = hex.replace('#', '');
            const r = parseInt(clean.substring(0, 2), 16);
            const g = parseInt(clean.substring(2, 4), 16);
            const b = parseInt(clean.substring(4, 6), 16);
            return `rgba(${r}, ${g}, ${b}, ${alpha})`;
        }

        function renderDailyTrendChart() {
            const container = document.getElementById('daily-availability-trend-chart');
            if (!container || typeof Highcharts === 'undefined' || !trendPayload.series.length) {
                return;
            }

            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#94a3b8' : '#64748b';
            const legendColor = isDark ? '#e2e8f0' : '#334155';
            const gridColor = isDark ? 'rgba(148, 163, 184, 0.14)' : '#e2e8f0';
            const tooltipBg = isDark ? '#0f172a' : '#ffffff';
            const tooltipBorder = isDark ? '#334155' : '#e2e8f0';
            const tooltipText = isDark ? '#f8fafc' : '#0f172a';

            const styledSeries = trendPayload.series.map((s) => ({
                name: s.name,
                data: s.data,
                color: s.color,
                fillColor: {
                    linearGradient: { x1: 0, y1: 0, x2: 0, y2: 1 },
                    stops: [
                        [0, hexToRgba(s.color, isDark ? 0.22 : 0.16)],
                        [1, hexToRgba(s.color, 0.0)],
                    ],
                },
                marker: {
                    enabled: trendPayload.categories.length <= 16,
                    radius: 4,
                    symbol: 'circle',
                    fillColor: isDark ? '#1e293b' : '#ffffff',
                    lineWidth: 2.2,
                    lineColor: s.color,
                    states: {
                        hover: {
                            enabled: true,
                            radius: 6,
                        },
                    },
                },
            }));

            if (trendChartInstance) {
                trendChartInstance.destroy();
            }

            trendChartInstance = Highcharts.chart(container, {
                chart: {
                    type: 'areaspline',
                    backgroundColor: 'transparent',
                    spacingTop: 12,
                    spacingRight: 12,
                    spacingBottom: 8,
                    spacingLeft: 4,
                    style: {
                        fontFamily: 'Figtree, ui-sans-serif, system-ui, sans-serif',
                    },
                },
                title: { text: null },
                credits: { enabled: false },
                xAxis: {
                    categories: trendPayload.categories,
                    tickLength: 0,
                    lineColor: gridColor,
                    labels: {
                        style: {
                            color: textColor,
                            fontSize: '11px',
                            fontWeight: '500',
                        },
                    },
                    crosshair: {
                        width: 1,
                        dashStyle: 'ShortDash',
                        color: isDark ? 'rgba(148, 163, 184, 0.35)' : '#94a3b8',
                    },
                },
                yAxis: {
                    title: {
                        text: 'Number of Heads',
                        style: {
                            color: textColor,
                            fontSize: '11px',
                            fontWeight: '600',
                        },
                    },
                    min: 0,
                    minRange: 3,
                    allowDecimals: false,
                    gridLineColor: gridColor,
                    gridLineDashStyle: 'Dash',
                    labels: {
                        style: {
                            color: textColor,
                            fontSize: '11px',
                        },
                    },
                },
                legend: {
                    align: 'left',
                    verticalAlign: 'top',
                    layout: 'horizontal',
                    itemMarginBottom: 10,
                    itemStyle: {
                        color: legendColor,
                        fontSize: '12px',
                        fontWeight: '600',
                    },
                    itemHoverStyle: {
                        color: isDark ? '#ffffff' : '#0f172a',
                    },
                    itemHiddenStyle: {
                        color: isDark ? '#475569' : '#cbd5e1',
                    },
                },
                tooltip: {
                    shared: true,
                    useHTML: true,
                    backgroundColor: tooltipBg,
                    borderColor: tooltipBorder,
                    borderRadius: 12,
                    borderWidth: 1,
                    shadow: true,
                    padding: 12,
                    style: {
                        color: tooltipText,
                        fontSize: '12px',
                    },
                    headerFormat: '<div style="font-weight:700;margin-bottom:6px;font-size:12px;">{point.key}</div><table style="border-collapse:collapse;min-width:170px;">',
                    pointFormat: '<tr><td style="padding:2px 12px 2px 0;white-space:nowrap;"><span style="display:inline-block;width:8px;height:8px;border-radius:9999px;background:{series.color};margin-right:6px;"></span>{series.name}</td><td style="text-align:right;font-weight:700;padding:2px 0;">{point.y}</td></tr>',
                    footerFormat: '</table>',
                },
                plotOptions: {
                    areaspline: {
                        lineWidth: 2.5,
                        states: {
                            hover: {
                                lineWidth: 3.2,
                            },
                        },
                    },
                },
                series: styledSeries,
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            renderDailyTrendChart();

            // Re-theme chart automatically when dark mode is toggled
            let lastDark = document.documentElement.classList.contains('dark');
            const observer = new MutationObserver(function () {
                const nowDark = document.documentElement.classList.contains('dark');
                if (nowDark !== lastDark) {
                    lastDark = nowDark;
                    renderDailyTrendChart();
                }
            });
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['class'],
            });
        });
    })();

    function whereaboutsDashboard({
        signatories,
        initialEmployeeId,
        initialStatusId,
        initialDate,
        todayDate,
        initialTimeStart,
        initialTimeEnd,
        showCustomRange,
        customStart,
        customEnd
    }) {
        const preselected = signatories.find((s) => s.id === initialEmployeeId) || null;

        const formatLocalDate = (d) => {
            const yyyy = d.getFullYear();
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        };

        return {
            signatories,
            selectedEmployeeId: initialEmployeeId,
            employeeQuery: preselected ? preselected.label : '',
            dropdownOpen: false,
            selectedStatusId: initialStatusId,
            showDetails: Boolean(initialTimeStart || initialTimeEnd || (initialDate && initialDate !== todayDate)),
            date: initialDate || todayDate,
            todayDate,
            timeStart: initialTimeStart || '',
            timeEnd: initialTimeEnd || '',
            submitting: false,
            validationHint: '',
            showCustomRange: Boolean(showCustomRange),
            customStart: customStart || todayDate,
            customEnd: customEnd || todayDate,

            get filteredSignatories() {
                const q = this.employeeQuery.trim().toLowerCase();
                if (!q) return this.signatories;
                const current = this.signatories.find((s) => s.id === this.selectedEmployeeId);
                if (current && current.label.toLowerCase() === q) {
                    return this.signatories;
                }
                return this.signatories.filter((s) =>
                    s.name.toLowerCase().includes(q) ||
                    s.position.toLowerCase().includes(q) ||
                    s.department.toLowerCase().includes(q)
                );
            },

            get hasTimeError() {
                return Boolean(this.timeStart && this.timeEnd && this.timeEnd <= this.timeStart);
            },

            applyQuickRange(days) {
                const end = new Date();
                const start = new Date();
                start.setDate(end.getDate() - (days - 1));
                this.customStart = formatLocalDate(start);
                this.customEnd = formatLocalDate(end);
            },

            applyLastMonth() {
                const now = new Date();
                const start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                const end = new Date(now.getFullYear(), now.getMonth(), 0);
                this.customStart = formatLocalDate(start);
                this.customEnd = formatLocalDate(end);
            },

            openDropdown() {
                this.dropdownOpen = true;
            },

            chooseEmployee(person) {
                this.selectedEmployeeId = person.id;
                this.employeeQuery = person.label;
                this.dropdownOpen = false;
                this.validationHint = '';
            },

            clearEmployee() {
                this.selectedEmployeeId = '';
                this.employeeQuery = '';
                this.dropdownOpen = true;
            },

            selectStatus(id) {
                this.selectedStatusId = id;
                this.validationHint = '';
            },

            setNow() {
                const now = new Date();
                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                this.timeStart = `${hh}:${mm}`;
            },

            addOneHour() {
                if (!this.timeStart) return;
                const [h, m] = this.timeStart.split(':').map(Number);
                const nextH = (h + 1) % 24;
                if (nextH <= h) return;
                this.timeEnd = `${String(nextH).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
            },

            clearAll() {
                this.selectedEmployeeId = '';
                this.employeeQuery = '';
                this.selectedStatusId = '';
                this.date = this.todayDate;
                this.timeStart = '';
                this.timeEnd = '';
                this.showDetails = false;
                this.dropdownOpen = false;
                this.validationHint = '';
            },

            handleCheckinSubmit(event) {
                if (!this.selectedEmployeeId) {
                    event.preventDefault();
                    this.validationHint = 'Please select a head first.';
                    this.dropdownOpen = true;
                    return;
                }
                if (!this.selectedStatusId) {
                    event.preventDefault();
                    this.validationHint = 'Please choose a status of the day.';
                    return;
                }
                if (this.hasTimeError) {
                    event.preventDefault();
                    this.showDetails = true;
                    return;
                }
                this.validationHint = '';
                this.submitting = true;
            },
        };
    }

    function recordsHistoryFilter() {
        return {
            search: '',
            filterMode: 'all',
            matchesRow(haystack, isToday, hasActiveLogs) {
                if (this.filterMode === 'today' && !isToday) return false;
                if (this.filterMode === 'with_logs' && !hasActiveLogs) return false;
                const q = this.search.trim().toLowerCase();
                if (!q) return true;
                return haystack.includes(q);
            },
        };
    }
</script>
@endpush
