@extends('headtrack._layout')

@section('title', 'Daily Check-in')

@section('content')
@php
    // Map any status title to cohesive icon, left-border accent, and color tokens
    $resolveStatusMeta = function (?string $title, int $index = 0): array {
        if ($title === null || trim($title) === '') {
            return [
                'icon'       => 'schedule',
                'iconBg'     => 'bg-gray-200/80 dark:bg-slate-700 text-gray-500 dark:text-slate-400',
                'pill'       => 'bg-gray-100 text-gray-600 dark:bg-slate-700 dark:text-slate-300 border border-gray-300/80 dark:border-slate-600',
                'bar'        => 'bg-gray-400',
                'dot'        => 'bg-gray-400 dark:bg-slate-500',
                'leftBorder' => 'border-l-gray-400 dark:border-l-slate-500',
                'hex'        => '#9ca3af',
            ];
        }

        $lower = strtolower($title);

        if (str_starts_with($lower, 'at ') || str_contains($lower, 'office') || str_contains($lower, 'available') || str_contains($lower, 'on-site') || str_contains($lower, 'onsite') || str_contains($lower, 'present') || str_contains($lower, 'place of assignment') || str_contains($lower, 'assignment')) {
            return [
                'icon'       => 'apartment',
                'iconBg'     => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                'pill'       => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-500/30',
                'bar'        => 'bg-emerald-500',
                'dot'        => 'bg-emerald-500',
                'leftBorder' => 'border-l-emerald-500',
                'hex'        => '#10b981',
            ];
        }

        if (str_contains($lower, 'leave')) {
            return [
                'icon'       => 'event_busy',
                'iconBg'     => 'bg-red-50 dark:bg-red-500/15 text-red-600 dark:text-red-400',
                'pill'       => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300 border border-red-200/70 dark:border-red-500/30',
                'bar'        => 'bg-red-500',
                'dot'        => 'bg-red-500',
                'leftBorder' => 'border-l-red-500',
                'hex'        => '#ef4444',
            ];
        }

        if (str_contains($lower, 'foreign') || str_contains($lower, 'travel')) {
            return [
                'icon'       => 'flight_takeoff',
                'iconBg'     => 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
                'pill'       => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200/70 dark:border-blue-500/30',
                'bar'        => 'bg-blue-600',
                'dot'        => 'bg-blue-500',
                'leftBorder' => 'border-l-blue-500',
                'hex'        => '#2563eb',
            ];
        }

        if (str_contains($lower, 'official') || str_contains($lower, 'business')) {
            return [
                'icon'       => 'work_outline',
                'iconBg'     => 'bg-orange-50 dark:bg-orange-500/15 text-orange-600 dark:text-orange-400',
                'pill'       => 'bg-orange-50 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300 border border-orange-200/70 dark:border-orange-500/30',
                'bar'        => 'bg-orange-500',
                'dot'        => 'bg-orange-500',
                'leftBorder' => 'border-l-orange-500',
                'hex'        => '#f97316',
            ];
        }

        if (str_contains($lower, 'field') || str_contains($lower, 'meeting')) {
            return [
                'icon'       => 'work_outline',
                'iconBg'     => 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
                'pill'       => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200/70 dark:border-blue-500/30',
                'bar'        => 'bg-blue-600',
                'dot'        => 'bg-blue-500',
                'leftBorder' => 'border-l-blue-500',
                'hex'        => '#2563eb',
            ];
        }

        if (str_contains($lower, 'remote') || str_contains($lower, 'wfh') || str_contains($lower, 'home') || str_contains($lower, 'hybrid')) {
            return [
                'icon'       => 'home_work',
                'iconBg'     => 'bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400',
                'pill'       => 'bg-teal-50 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300 border border-teal-200/70 dark:border-teal-500/30',
                'bar'        => 'bg-teal-500',
                'dot'        => 'bg-teal-500',
                'leftBorder' => 'border-l-teal-500',
                'hex'        => '#14b8a6',
            ];
        }

        $fallbacks = [
            [
                'icon'       => 'schedule',
                'iconBg'     => 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
                'pill'       => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-500/30',
                'bar'        => 'bg-indigo-500',
                'dot'        => 'bg-indigo-500',
                'leftBorder' => 'border-l-indigo-500',
                'hex'        => '#6366f1',
            ],
            [
                'icon'       => 'verified_user',
                'iconBg'     => 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400',
                'pill'       => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300 border border-amber-200/70 dark:border-amber-500/30',
                'bar'        => 'bg-amber-500',
                'dot'        => 'bg-amber-500',
                'leftBorder' => 'border-l-amber-500',
                'hex'        => '#f59e0b',
            ],
            [
                'icon'       => 'assignment_ind',
                'iconBg'     => 'bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400',
                'pill'       => 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300 border border-purple-200/70 dark:border-purple-500/30',
                'bar'        => 'bg-purple-500',
                'dot'        => 'bg-purple-500',
                'leftBorder' => 'border-l-purple-500',
                'hex'        => '#8b5cf6',
            ],
            [
                'icon'       => 'info_outline',
                'iconBg'     => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
                'pill'       => 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300 border border-sky-200/70 dark:border-sky-500/30',
                'bar'        => 'bg-sky-500',
                'dot'        => 'bg-sky-500',
                'leftBorder' => 'border-l-sky-500',
                'hex'        => '#0ea5e9',
            ],
        ];

        $hashIdx = $index > 0 ? $index : abs(crc32($lower));
        return $fallbacks[$hashIdx % count($fallbacks)];
    };

    $isHeadTrackAdmin = auth()->user()?->authAssignments()->where('item_name', 'head_track_admin')->exists() ?? false;
    $avatarPalette = [
        'bg-blue-700 text-white',
        'bg-amber-700 text-white',
        'bg-emerald-600 text-white',
        'bg-teal-700 text-white',
        'bg-indigo-600 text-white',
        'bg-rose-600 text-white',
    ];

    $headOptions = $heads->map(function ($h) {
        $name = $h->display_name;
        $position = $h->position ?? '';
        $department = $h->department?->acronym ?: ($h->department?->title ?? '');
        $departmentFull = $h->department?->title ?? $department;
        $division = $h->division?->acronym ?: ($h->division?->title ?? '');
        $divisionFull = $h->division?->title ?? $division;
        $place = $h->place_of_assignment ?? '';
        $status = $h->status ?? \App\Models\HeadList::STATUS_ACTIVE;
        $scope = $division ? ($department . ' / ' . $division) : $department;
        $label = $position ? ($name . ' — ' . $position . ($scope ? ' (' . $scope . ')' : '')) : $name;

        return [
            'id'              => (string) $h->id,
            'employee_number' => (string) $h->employee_number,
            'name'            => $name,
            'position'        => $position,
            'department'      => $departmentFull,
            'departmentShort' => $department,
            'division'        => $divisionFull,
            'divisionShort'   => $division,
            'place'           => $place,
            'status'          => $status,
            'isOic'           => $h->isOic(),
            'label'           => $label,
            'initials'        => collect(explode(' ', trim($name)))
                ->filter()
                ->take(2)
                ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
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
    $leaveStatusIds = $statuses
        ->filter(fn ($s) => str_contains(strtolower($s->title), 'leave') || str_contains(strtolower($s->title), 'foreign'))
        ->pluck('id')
        ->map(fn ($id) => (string) $id)
        ->values();

    $officialBusinessStatusIds = $statuses
        ->filter(fn ($s) => !str_contains(strtolower($s->title), 'leave') && !str_contains(strtolower($s->title), 'foreign') && str_contains(strtolower($s->title), 'official'))
        ->pluck('id')
        ->map(fn ($id) => (string) $id)
        ->values();
    $initialEmployeeIds = collect(old('employee_ids', old('employee_id') ? [old('employee_id')] : []))
        ->map(fn ($id) => (string) $id)
        ->unique()
        ->values();
@endphp

<div
    x-data="whereaboutsDashboard({
        heads: @js($headOptions),
        leaveStatusIds: @js($leaveStatusIds),
        officialBusinessStatusIds: @js($officialBusinessStatusIds),
        initialEmployeeIds: @js($initialEmployeeIds),
        initialStatusId: @js((string) old('head_track_status_id', '')),
        initialDate: @js(old('date', date('Y-m-d'))),
        initialStartDate: @js(old('start_date', '')),
        initialEndDate: @js(old('end_date', '')),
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
                Daily check-in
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
            @if(isset($scopedDepartments) && $scopedDepartments->count() > 0)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-700/80 text-slate-700 dark:text-slate-200 font-semibold border border-slate-200/80 dark:border-slate-600">
                    <i class="material-icons text-sm text-slate-500 dark:text-slate-400">apartment</i>
                    <span>
                        {{ $scopedDepartments->count() === 1
                            ? ($scopedDepartments->first()->title ?? $scopedDepartments->first()->acronym)
                            : $scopedDepartments->map(fn ($d) => $d->acronym ?: $d->title)->implode(' & ') }}
                    </span>
                </span>
            @elseif(!empty($scopedDepartment))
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

    {{-- Department Scorecards (Left Border Color-Coded by Head Status — Live Date & Time Aware) --}}
    @php
        $scorecardJsPayload = $departmentScorecards->map(function ($card, $idx) {
            $primary = $card['primary_head'];
            $primaryId = $primary['id'] ?? null;

            $memberMap = [];
            foreach (array_filter([
                $card['department_head'] ?? null,
                ...($card['oics'] ?? []),
                ...($card['division_heads'] ?? []),
                $primary,
            ]) as $m) {
                if (isset($m['id']) && !isset($memberMap[$m['id']])) {
                    $memberMap[$m['id']] = [
                        'id'                => (int) $m['id'],
                        'position'          => (string) ($m['position'] ?? ''),
                        'schedule'          => $m['schedule'] ?? [],
                        'fallback_on_leave' => (bool) ($m['fallback_on_leave'] ?? false),
                    ];
                }
            }

            $searchParts = [
                $card['acronym'] ?? '',
                $card['title'] ?? '',
                $primary['name'] ?? '',
            ];
            foreach ($card['oics'] ?? [] as $o) {
                if (($o['id'] ?? null) !== $primaryId) {
                    $searchParts[] = ($o['name'] ?? '') . ' oic officer in charge';
                }
            }
            foreach ($card['division_heads'] ?? [] as $d) {
                if (($d['id'] ?? null) !== $primaryId) {
                    $roleTag = !empty($d['is_oic']) ? 'oic officer in charge' : 'division head';
                    $searchParts[] = ($d['name'] ?? '') . ' ' . ($d['division'] ?? '') . ' ' . ($d['division_full'] ?? '') . ' ' . $roleTag;
                }
            }

            return [
                'idx'               => $idx,
                'department_id'     => $card['department_id'],
                'schedule'          => $primary['schedule'] ?? [],
                'fallback_on_leave' => (bool) ($primary['fallback_on_leave'] ?? false),
                'initial_status'    => $card['primary_status'],
                'members'           => array_values($memberMap),
                'haystack'          => strtolower(implode(' ', $searchParts)),
            ];
        })->values();
    @endphp
    <div
        x-data="departmentScorecardsWidget({
            isLive: {{ !empty($isLiveWindow) ? 'true' : 'false' }},
            refDateStr: @js($scorecardRefDateStr),
            refMs: {{ !empty($isLiveWindow) ? 'Date.now()' : \Carbon\Carbon::parse($scorecardRefDateStr . ' 23:59:59')->getTimestampMs() }},
            cards: @js($scorecardJsPayload)
        })"
        x-init="startClock()"
        class="space-y-4"
    >
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white flex flex-wrap items-center gap-2">
                    <i class="material-icons text-xl text-blue-600 dark:text-blue-400" aria-hidden="true">corporate_fare</i>
                    <span>Department Status</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                        {{ $departmentScorecards->count() }}
                    </span>
                    @if(!empty($isLiveWindow))
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-500/30">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
                            <span>Live &middot; <span x-text="clockLabel">{{ now()->format('h:i A') }}</span></span>
                        </span>
                    @endif
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Filter by role and status across Department Heads, Division Heads, and OICs (green = Place of Assignment, red = On Leave, orange = Official Business, grey = No Log).
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                {{-- Role Filter Segmented Switcher --}}
                <div class="inline-flex items-center rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 p-1 text-[11px] font-semibold shadow-sm">
                    <button
                        type="button"
                        @click="roleFilter = 'all'"
                        :class="roleFilter === 'all' ? 'bg-gray-900 dark:bg-blue-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition"
                    >
                        <span>All</span>
                        <span class="text-[10px] opacity-80" x-text="totalRoleCounts().total"></span>
                    </button>
                    <button
                        type="button"
                        @click="roleFilter = 'Department Head'"
                        :class="roleFilter === 'Department Head' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition"
                    >
                        <span>Dept</span>
                        <span class="text-[10px] opacity-80" x-text="totalRoleCounts().dept"></span>
                    </button>
                    <button
                        type="button"
                        @click="roleFilter = 'Division Head'"
                        :class="roleFilter === 'Division Head' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition"
                    >
                        <span>Div</span>
                        <span class="text-[10px] opacity-80" x-text="totalRoleCounts().div"></span>
                    </button>
                    <button
                        type="button"
                        @click="roleFilter = 'Officer in Charge'"
                        :class="roleFilter === 'Officer in Charge' ? 'bg-purple-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-slate-100 dark:hover:bg-slate-700'"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg transition"
                    >
                        <span>OIC</span>
                        <span class="text-[10px] opacity-80" x-text="totalRoleCounts().oic"></span>
                    </button>
                </div>

                <div class="relative w-full sm:w-60 shrink-0">
                    <i class="material-icons text-base text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</i>
                    <input
                        type="search"
                        x-model.debounce.150ms="deptSearch"
                        placeholder="Filter department, division, or head..."
                        aria-label="Filter department scorecards"
                        class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 pl-9 pr-3 py-2 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none shadow-sm transition"
                    >
                </div>
            </div>
        </div>

        {{-- Interactive Status Filter Pills & Color Legend (Live Counts across Dept Heads, Division Heads & OICs) --}}
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="statusFilter = 'all'"
                :class="statusFilter === 'all'
                    ? 'bg-gray-900 dark:bg-blue-600 text-white border-transparent shadow-sm'
                    : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-700'"
                :title="formatRoleTooltip(roleBreakdownByStatus('all'))"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition"
            >
                <span>All Departments</span>
                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-black/10 dark:bg-white/15">
                    {{ $departmentScorecards->count() }}
                </span>
                <span
                    x-show="roleBreakdownByStatus('all').total > 0"
                    class="hidden sm:inline-flex items-center gap-1 pl-1 ml-0.5 border-l text-[10px] font-medium"
                    :class="statusFilter === 'all' ? 'border-white/25 text-white/85' : 'border-gray-200 dark:border-slate-700 text-gray-500 dark:text-gray-400'"
                    x-text="formatRoleCompact(roleBreakdownByStatus('all'))"
                ></span>
            </button>

            @foreach($statuses as $idx => $status)
                @php
                    $meta = $resolveStatusMeta($status->title, $idx);
                    $statusKey = strtolower($status->title);
                @endphp
                <button
                    type="button"
                    @click="statusFilter = statusFilter === @js($statusKey) ? 'all' : @js($statusKey)"
                    :class="statusFilter === @js($statusKey)
                        ? 'ring-2 ring-blue-500/30 border-blue-500 dark:border-blue-400 bg-white dark:bg-slate-800 text-gray-900 dark:text-white shadow-sm'
                        : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-700'"
                    :title="formatRoleTooltip(roleBreakdownByStatus(@js($statusKey)))"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition"
                >
                    <span class="h-2.5 w-2.5 rounded-full shrink-0 {{ $meta['dot'] }}" aria-hidden="true"></span>
                    <span>{{ $status->title }}</span>
                    <span
                        class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200"
                        x-text="roleBreakdownByStatus(@js($statusKey)).total"
                    >0</span>
                    <template x-if="roleBreakdownByStatus(@js($statusKey)).total > 0">
                        <span class="inline-flex items-center gap-1 pl-1.5 ml-0.5 border-l border-gray-200 dark:border-slate-700 text-[10px] font-semibold">
                            <span
                                x-show="roleBreakdownByStatus(@js($statusKey)).dept > 0"
                                class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300"
                                x-text="roleBreakdownByStatus(@js($statusKey)).dept + ' Dept'"
                            ></span>
                            <span
                                x-show="roleBreakdownByStatus(@js($statusKey)).div > 0"
                                class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300"
                                x-text="roleBreakdownByStatus(@js($statusKey)).div + ' Div'"
                            ></span>
                            <span
                                x-show="roleBreakdownByStatus(@js($statusKey)).oic > 0"
                                class="px-1.5 py-0.5 rounded bg-purple-50 dark:bg-purple-500/15 text-purple-700 dark:text-purple-300"
                                x-text="roleBreakdownByStatus(@js($statusKey)).oic + ' OIC'"
                            ></span>
                        </span>
                    </template>
                </button>
            @endforeach

            <button
                type="button"
                x-show="roleBreakdownByStatus('__unlogged__').total > 0"
                @click="statusFilter = statusFilter === '__unlogged__' ? 'all' : '__unlogged__'"
                :class="statusFilter === '__unlogged__'
                    ? 'ring-2 ring-blue-500/30 border-blue-500 dark:border-blue-400 bg-white dark:bg-slate-800 text-gray-900 dark:text-white shadow-sm'
                    : 'bg-white dark:bg-slate-800 text-gray-600 dark:text-gray-400 border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-700'"
                :title="formatRoleTooltip(roleBreakdownByStatus('__unlogged__'))"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-semibold transition"
            >
                <span class="h-2.5 w-2.5 rounded-full shrink-0 bg-gray-400 dark:bg-slate-500" aria-hidden="true"></span>
                <span>No Log</span>
                <span
                    class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-slate-300"
                    x-text="roleBreakdownByStatus('__unlogged__').total"
                >0</span>
                <template x-if="roleBreakdownByStatus('__unlogged__').total > 0">
                    <span class="inline-flex items-center gap-1 pl-1.5 ml-0.5 border-l border-gray-200 dark:border-slate-700 text-[10px] font-semibold">
                        <span
                            x-show="roleBreakdownByStatus('__unlogged__').dept > 0"
                            class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300"
                            x-text="roleBreakdownByStatus('__unlogged__').dept + ' Dept'"
                        ></span>
                        <span
                            x-show="roleBreakdownByStatus('__unlogged__').div > 0"
                            class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300"
                            x-text="roleBreakdownByStatus('__unlogged__').div + ' Div'"
                        ></span>
                        <span
                            x-show="roleBreakdownByStatus('__unlogged__').oic > 0"
                            class="px-1.5 py-0.5 rounded bg-purple-50 dark:bg-purple-500/15 text-purple-700 dark:text-purple-300"
                            x-text="roleBreakdownByStatus('__unlogged__').oic + ' OIC'"
                        ></span>
                    </span>
                </template>
            </button>
        </div>

        {{-- Active Filter Summary Bar --}}
        <div
            x-show="hasActiveFilters"
            x-cloak
            class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-blue-50/70 dark:bg-blue-500/10 border border-blue-200/70 dark:border-blue-500/25 px-3.5 py-2 text-xs text-blue-900 dark:text-blue-200"
        >
            <div class="flex flex-wrap items-center gap-1.5">
                <i class="material-icons text-sm text-blue-600 dark:text-blue-400" aria-hidden="true">filter_list</i>
                <span>
                    Showing <strong x-text="visibleDepartmentCount()"></strong>
                    <span x-text="visibleDepartmentCount() === 1 ? 'department' : 'departments'"></span>
                </span>
                <span x-show="roleFilter !== 'all'">
                    &middot; Role: <strong x-text="roleFilter"></strong>
                </span>
                <span x-show="statusFilter !== 'all'">
                    &middot; Status: <strong x-text="statusFilter === '__unlogged__' ? 'No Log' : statusFilter" class="capitalize"></strong>
                    (<span x-text="formatRoleTooltip(roleBreakdownByStatus(statusFilter))"></span>)
                </span>
            </div>
            <button
                type="button"
                @click="resetFilters()"
                class="inline-flex items-center gap-1 font-semibold text-blue-700 dark:text-blue-300 hover:underline"
            >
                <i class="material-icons text-sm" aria-hidden="true">close</i>
                <span>Reset filters</span>
            </button>
        </div>

        {{-- Per-Department Scorecard Grid --}}
        @if($departmentScorecards->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                @foreach($departmentScorecards as $cardIdx => $card)
                    @php
                        $primaryHead = $card['primary_head'];
                        $primaryStatus = $card['primary_status'];
                        $isUnlogged = $primaryStatus === null;
                        $cardMeta = $resolveStatusMeta($primaryStatus, $cardIdx);

                        $primaryHeadId = $primaryHead['id'] ?? null;
                        $oics = array_values(array_filter(
                            $card['oics'] ?? [],
                            fn ($o) => ($o['id'] ?? null) !== $primaryHeadId
                        ));
                        $divHeads = array_values(array_filter(
                            $card['division_heads'] ?? [],
                            fn ($d) => ($d['id'] ?? null) !== $primaryHeadId
                        ));
                    @endphp

                    <div
                        x-data="{ showAllDivs: false }"
                        x-show="cardVisible({{ $cardIdx }})"
                        :class="[
                            liveCard({{ $cardIdx }}).isUnlogged
                                ? 'bg-gray-50/90 dark:bg-slate-800/60 border-gray-200 dark:border-slate-700/80'
                                : 'bg-white dark:bg-slate-800 border-gray-200/90 dark:border-slate-700',
                            liveCard({{ $cardIdx }}).meta.leftBorder
                        ]"
                        class="flex flex-col justify-between rounded-2xl border border-l-[5px] p-4 shadow-sm hover:shadow-md transition-colors duration-300"
                    >
                        <div class="space-y-3">
                            {{-- Top: Department Acronym/Title + Live Status Pill --}}
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3
                                        :class="liveCard({{ $cardIdx }}).isUnlogged ? 'text-gray-700 dark:text-slate-200' : 'text-gray-900 dark:text-white'"
                                        class="text-sm font-extrabold tracking-tight truncate"
                                        title="{{ $card['title'] }}"
                                    >
                                        {{ $card['acronym'] }}
                                    </h3>
                                    @if($card['title'] && $card['title'] !== $card['acronym'])
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate" title="{{ $card['title'] }}">
                                            {{ $card['title'] }}
                                        </p>
                                    @endif
                                </div>

                                <span
                                    :class="liveCard({{ $cardIdx }}).meta.pill"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold shrink-0 transition-colors"
                                >
                                    <span
                                        :class="liveCard({{ $cardIdx }}).meta.dot"
                                        class="h-1.5 w-1.5 rounded-full"
                                        aria-hidden="true"
                                    ></span>
                                    <span x-text="liveCard({{ $cardIdx }}).statusTitle">{{ $primaryStatus ?? 'No Log' }}</span>
                                </span>
                            </div>

                            {{-- Primary Department Head Info --}}
                            @if($primaryHead)
                                <div class="flex items-center gap-2.5 pt-2 border-t border-gray-200/70 dark:border-slate-700/70">
                                    <div
                                        :class="liveCard({{ $cardIdx }}).meta.iconBg"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-colors"
                                    >
                                        {{ $primaryHead['initials'] }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        @if($primaryHead['record'] && !empty($card['can_manage']))
                                            <a href="{{ route('headtrack.show', $primaryHead['record']) }}"
                                               class="block text-xs font-bold text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 truncate transition">
                                                {{ $primaryHead['name'] }}
                                            </a>
                                        @else
                                            <p
                                                :class="liveCard({{ $cardIdx }}).isUnlogged ? 'text-gray-700 dark:text-slate-200' : 'text-gray-900 dark:text-white'"
                                                class="text-xs font-bold truncate"
                                            >
                                                {{ $primaryHead['name'] }}
                                            </p>
                                        @endif
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                                            <span>{{ $primaryHead['position'] }}</span>
                                            <span
                                                x-show="liveCard({{ $cardIdx }}).detailText"
                                                x-text="' · ' + liveCard({{ $cardIdx }}).detailText"
                                            >@if($primaryHead['detail_text']) &middot; {{ $primaryHead['detail_text'] }}@endif</span>
                                            <span x-show="!liveCard({{ $cardIdx }}).detailText && liveCard({{ $cardIdx }}).isUnlogged"> &middot; No log yet</span>
                                        </p>
                                    </div>
                                </div>

                                {{-- Upcoming Scheduled Status Notice (e.g. "Next: On Official Business · 11:00 AM") --}}
                                <div
                                    x-show="liveCard({{ $cardIdx }}).upcomingTitle"
                                    x-cloak
                                    class="flex items-center justify-between gap-2 rounded-lg bg-slate-100/80 dark:bg-slate-900/50 border border-gray-200/70 dark:border-slate-700 px-2.5 py-1.5 text-[11px]"
                                >
                                    <span class="inline-flex items-center gap-1.5 min-w-0 text-gray-600 dark:text-gray-300">
                                        <i class="material-icons text-xs text-blue-500 shrink-0" aria-hidden="true">schedule</i>
                                        <span class="truncate">
                                            Next: <strong class="text-gray-800 dark:text-white" x-text="liveCard({{ $cardIdx }}).upcomingTitle"></strong>
                                        </span>
                                    </span>
                                    <span class="font-mono text-[10px] font-semibold text-gray-500 dark:text-gray-400 shrink-0" x-text="liveCard({{ $cardIdx }}).upcomingTime"></span>
                                </div>
                            @else
                                <div class="flex items-center gap-2.5 pt-2 border-t border-gray-200/70 dark:border-slate-700/70">
                                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-200/80 dark:bg-slate-700 text-gray-400 dark:text-slate-500">
                                        <i class="material-icons text-base" aria-hidden="true">person_off</i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs font-semibold text-gray-500 dark:text-slate-400 italic truncate">
                                            No head assigned
                                        </p>
                                        <p class="text-[11px] text-gray-400 dark:text-slate-500 truncate">
                                            No logs recorded
                                        </p>
                                    </div>
                                </div>
                            @endif

                            {{-- Covering OIC(s) --}}
                            @if(count($oics) > 0)
                                <div class="space-y-1">
                                    @foreach($oics as $oic)
                                        @php $oicMeta = $resolveStatusMeta($oic['status_title']); @endphp
                                        <div
                                            x-data="{ sched: @js($oic['schedule'] ?? []), fbLeave: {{ !empty($oic['fallback_on_leave']) ? 'true' : 'false' }} }"
                                            :class="memberMatchesActiveFilter(sched, fbLeave, 'Officer in Charge')
                                                ? 'ring-2 ring-purple-500/40 bg-purple-100/80 dark:bg-purple-500/25 border-purple-400 dark:border-purple-400'
                                                : 'bg-purple-50/70 dark:bg-purple-500/10 border-purple-200/60 dark:border-purple-500/20'"
                                            class="flex items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 text-[11px] transition"
                                        >
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <i class="material-icons text-xs text-purple-600 dark:text-purple-400 shrink-0" aria-hidden="true">supervisor_account</i>
                                                <span class="font-semibold text-purple-800 dark:text-purple-200 truncate" title="OIC: {{ $oic['name'] }}">
                                                    OIC: {{ $oic['name'] }}
                                                </span>
                                            </div>
                                            <span
                                                x-show="evalSchedule(sched, fbLeave).status"
                                                class="inline-flex items-center gap-1 shrink-0 font-semibold text-purple-700 dark:text-purple-300"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full" :class="evalSchedule(sched, fbLeave).meta.dot"></span>
                                                <span x-text="evalSchedule(sched, fbLeave).status">{{ $oic['status_title'] }}</span>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Division Heads & Division OICs under this Department --}}
                            @if(count($divHeads) > 0)
                                <div class="pt-2 border-t border-gray-100 dark:border-slate-700/70 space-y-1.5">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-slate-500">
                                        Divisions ({{ count($divHeads) }})
                                    </p>
                                    @foreach($divHeads as $dIdx => $divHead)
                                        @php
                                            $divMeta = $resolveStatusMeta($divHead['status_title'], $dIdx);
                                            $isDivOic = !empty($divHead['is_oic']);
                                            $divPos = $divHead['position'] ?? 'Division Head';
                                            $matchRowClass = $isDivOic
                                                ? 'rounded-lg bg-purple-50/90 dark:bg-purple-500/20 ring-1 ring-purple-400/50 px-2 py-1 -mx-2'
                                                : 'rounded-lg bg-blue-50/90 dark:bg-blue-500/15 ring-1 ring-blue-400/50 px-2 py-1 -mx-2';
                                        @endphp
                                        <div
                                            x-data="{ sched: @js($divHead['schedule'] ?? []), fbLeave: {{ !empty($divHead['fallback_on_leave']) ? 'true' : 'false' }} }"
                                            @if($dIdx >= 2) x-show="showAllDivs || statusFilter !== 'all' || roleFilter === 'Division Head' || roleFilter === 'Officer in Charge'" x-cloak @endif
                                            :class="memberMatchesActiveFilter(sched, fbLeave, @js($divPos)) ? @js($matchRowClass) : ''"
                                            class="flex items-center justify-between gap-2 text-[11px] transition"
                                        >
                                            <div class="flex items-center gap-1.5 min-w-0">
                                                <span class="h-2 w-2 rounded-full shrink-0" :class="evalSchedule(sched, fbLeave).meta.dot" aria-hidden="true"></span>
                                                <span class="font-semibold text-gray-700 dark:text-gray-200 shrink-0">{{ $divHead['division'] ?: 'DIV' }}</span>
                                                @if($isDivOic)
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-wide bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300 shrink-0" title="Division Officer in Charge">
                                                        OIC
                                                    </span>
                                                @endif
                                                <span class="text-gray-500 dark:text-gray-400 truncate" title="{{ $isDivOic ? 'OIC: ' : '' }}{{ $divHead['name'] }}">
                                                    {{ $divHead['name'] }}
                                                </span>
                                            </div>
                                            <span class="text-[10px] font-semibold text-gray-500 dark:text-gray-400 shrink-0" x-text="evalSchedule(sched, fbLeave).status || '—'">
                                                {{ $divHead['status_title'] ?? '—' }}
                                            </span>
                                        </div>
                                    @endforeach
                                    @if(count($divHeads) > 2)
                                        <button
                                            type="button"
                                            x-show="statusFilter === 'all' && roleFilter !== 'Division Head' && roleFilter !== 'Officer in Charge'"
                                            @click="showAllDivs = !showAllDivs"
                                            class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                                        >
                                            <span x-text="showAllDivs ? 'Show fewer divisions' : '+{{ count($divHeads) - 2 }} more division(s)'"></span>
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Card Footer --}}
                        <div class="mt-3 pt-2.5 border-t border-gray-200/70 dark:border-slate-700/70 flex items-center justify-between gap-2 text-[11px]">
                            <span class="text-gray-500 dark:text-gray-400 font-medium">
                                @if($card['total_heads'] > 0)
                                    {{ $card['logged_count'] }}/{{ $card['total_heads'] }} {{ $card['total_heads'] === 1 ? 'head' : 'heads' }} logged
                                @else
                                    0 heads assigned
                                @endif
                            </span>
                            @if($primaryHead && !empty($card['can_manage']))
                                <button
                                    type="button"
                                    @click="quickSelectHead(@js((string) $primaryHead['id']))"
                                    class="inline-flex items-center gap-1 font-semibold text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 transition"
                                >
                                    <i class="material-icons text-xs" aria-hidden="true">edit_calendar</i>
                                    <span>Log status</span>
                                </button>
                            @elseif(!$primaryHead && $isHeadTrackAdmin)
                                <a
                                    href="{{ route('headtrack.heads.index', ['type' => 'department']) }}"
                                    class="inline-flex items-center gap-1 font-semibold text-gray-500 dark:text-slate-400 hover:text-blue-600 dark:hover:text-blue-400 transition"
                                >
                                    <i class="material-icons text-xs" aria-hidden="true">person_add</i>
                                    <span>Assign head</span>
                                </a>
                            @elseif(!empty($scopedDepartment) && empty($card['can_manage']))
                                <span class="text-[10px] font-medium text-gray-400 dark:text-slate-500">View only</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Empty state when filters match zero departments --}}
            <div
                x-show="visibleDepartmentCount() === 0"
                x-cloak
                class="rounded-2xl bg-white dark:bg-slate-800 border border-dashed border-gray-300 dark:border-slate-700 p-8 text-center space-y-2"
            >
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">No departments match the current filters.</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">Try clearing the status, role, or search filter.</p>
                <button
                    type="button"
                    @click="resetFilters()"
                    class="mt-1 inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition"
                >
                    <i class="material-icons text-sm" aria-hidden="true">restart_alt</i>
                    <span>Reset filters</span>
                </button>
            </div>
        @else
            <div class="rounded-2xl bg-white dark:bg-slate-800 border border-dashed border-gray-300 dark:border-slate-700 p-8 text-center text-sm text-gray-500 dark:text-gray-400">
                No department heads configured in the Head List yet.
            </div>
        @endif
    </div>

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
                                    $avatarClass = $avatarPalette[($head['head_list_id'] ?? $idx) % count($avatarPalette)];
                                    $headHaystack = strtolower($head['name'] . ' ' . $head['position'] . ' ' . $head['department'] . ' ' . ($head['division'] ?? ''));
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
                                                    {{ $head['position'] }}@if($head['position'] && $head['department']) &middot; @endif{{ $head['department'] }}@if(!empty($head['division'])) / {{ $head['division'] }}@endif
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
        <div id="log-daily-status-card" class="xl:col-span-7 rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 p-6 shadow-sm scroll-mt-6">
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
                <template x-for="id in selectedEmployeeIds" :key="id">
                    <input type="hidden" name="employee_ids[]" :value="id">
                </template>
                <input type="hidden" name="head_track_status_id" :value="selectedStatusId">

                {{-- Head Multi-Select Searchable Combobox --}}
                <div class="relative" @click.outside="dropdownOpen = false" @keydown.escape.stop="dropdownOpen = false">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2">
                            <label for="checkin_head_input" class="block text-xs font-semibold text-gray-800 dark:text-gray-200">
                                Head / Officer in Charge
                            </label>
                            <span
                                x-show="selectedEmployeeIds.length > 0"
                                x-cloak
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300"
                                x-text="selectedEmployeeIds.length + ' selected'"
                            ></span>
                        </div>
                        <div class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-900/70 p-0.5 text-[11px] font-semibold">
                            <button type="button" @click="positionFilter = 'all'; dropdownOpen = true"
                                :class="positionFilter === 'all' ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                                class="px-2 py-0.5 rounded-md transition">All</button>
                            <button type="button" @click="positionFilter = 'Department Head'; dropdownOpen = true"
                                :class="positionFilter === 'Department Head' ? 'bg-white dark:bg-slate-700 text-blue-700 dark:text-blue-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                                class="px-2 py-0.5 rounded-md transition">Dept</button>
                            <button type="button" @click="positionFilter = 'Division Head'; dropdownOpen = true"
                                :class="positionFilter === 'Division Head' ? 'bg-white dark:bg-slate-700 text-indigo-700 dark:text-indigo-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                                class="px-2 py-0.5 rounded-md transition">Div</button>
                            <button type="button" @click="positionFilter = 'Officer in Charge'; dropdownOpen = true"
                                :class="positionFilter === 'Officer in Charge' ? 'bg-white dark:bg-slate-700 text-purple-700 dark:text-purple-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                                class="px-2 py-0.5 rounded-md transition">OIC</button>
                        </div>
                    </div>

                    {{-- Selected Heads Chips --}}
                    <div
                        x-show="selectedHeads.length > 0"
                        x-cloak
                        class="mb-2 flex flex-wrap items-center gap-1.5"
                    >
                        <template x-for="person in selectedHeads" :key="person.id">
                            <span
                                :class="person.isOic
                                    ? 'bg-purple-50 text-purple-800 border-purple-200 dark:bg-purple-500/15 dark:text-purple-200 dark:border-purple-500/30'
                                    : 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-500/15 dark:text-blue-200 dark:border-blue-500/30'"
                                class="inline-flex items-center gap-1.5 pl-2 pr-1.5 py-1 rounded-lg border text-xs font-semibold max-w-full"
                            >
                                <span class="truncate max-w-[200px]" x-text="person.name"></span>
                                <span
                                    x-show="person.departmentShort"
                                    class="text-[10px] opacity-75 shrink-0"
                                    x-text="'(' + (person.divisionShort ? person.departmentShort + '/' + person.divisionShort : person.departmentShort) + ')'"
                                ></span>
                                <button
                                    type="button"
                                    @click.stop="removeEmployee(person.id)"
                                    aria-label="Remove selected head"
                                    class="rounded hover:bg-black/10 dark:hover:bg-white/10 p-0.5 inline-flex items-center justify-center shrink-0"
                                >
                                    <i class="material-icons text-xs">close</i>
                                </button>
                            </span>
                        </template>
                        <button
                            type="button"
                            @click="clearEmployees()"
                            class="text-[11px] font-semibold text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400 px-1.5 py-0.5 transition"
                        >
                            Clear all
                        </button>
                    </div>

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
                            @input="dropdownOpen = true"
                            :placeholder="selectedEmployeeIds.length > 0 ? 'Add another head or filter...' : 'Select one or more heads / officers in charge...'"
                            autocomplete="off"
                            class="w-full bg-transparent border-0 p-0 text-sm font-medium text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:ring-0 outline-none"
                        >
                        <button
                            type="button"
                            x-show="employeeQuery.length > 0"
                            x-cloak
                            @click.stop="employeeQuery = ''"
                            aria-label="Clear search text"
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
                        Click multiple heads to log the same daily status in one step. Filter by name, emp #, department, or division.
                    </p>

                    {{-- Multi-Select Dropdown List --}}
                    <div
                        x-show="dropdownOpen"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="absolute left-0 right-0 z-30 mt-1.5 rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 shadow-xl overflow-hidden"
                    >
                        {{-- Sticky Multi-Select Actions Bar --}}
                        <div class="flex items-center justify-between gap-2 px-3.5 py-2 bg-slate-50 dark:bg-slate-900/70 border-b border-gray-100 dark:border-slate-700 text-[11px]">
                            <span class="font-medium text-gray-500 dark:text-gray-400" x-text="filteredHeads.length + ' shown'"></span>
                            <div class="flex items-center gap-3">
                                <button
                                    type="button"
                                    @click.stop="selectAllFiltered()"
                                    x-show="filteredHeads.length > 0"
                                    class="font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                                >
                                    Select all shown
                                </button>
                                <button
                                    type="button"
                                    @click.stop="clearEmployees()"
                                    x-show="selectedEmployeeIds.length > 0"
                                    class="font-semibold text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400 hover:underline"
                                >
                                    Clear
                                </button>
                                <button
                                    type="button"
                                    @click.stop="dropdownOpen = false"
                                    class="font-semibold text-gray-700 dark:text-gray-200 hover:underline"
                                >
                                    Done
                                </button>
                            </div>
                        </div>

                        <div class="max-h-64 overflow-y-auto ht-scroll divide-y divide-gray-100 dark:divide-slate-700/70">
                            <template x-for="person in filteredHeads" :key="person.id">
                                <button
                                    type="button"
                                    @click="toggleEmployee(person)"
                                    :class="isSelected(person.id)
                                        ? 'bg-blue-50/90 dark:bg-blue-500/15'
                                        : 'hover:bg-gray-50 dark:hover:bg-slate-700/60'"
                                    class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-left transition"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <i
                                            class="material-icons text-lg shrink-0"
                                            :class="isSelected(person.id) ? 'text-blue-600 dark:text-blue-400' : 'text-gray-300 dark:text-slate-600'"
                                            x-text="isSelected(person.id) ? 'check_box' : 'check_box_outline_blank'"
                                        ></i>
                                        <span
                                            :class="isSelected(person.id)
                                                ? 'bg-blue-600 text-white'
                                                : (person.isOic ? 'bg-purple-100 dark:bg-purple-500/20 text-purple-700 dark:text-purple-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300')"
                                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                            x-text="person.initials || 'NA'"
                                        ></span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="person.name"></p>
                                                <span
                                                    x-show="person.status === 'On Leave'"
                                                    class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300"
                                                >On Leave</span>
                                            </div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                                <span class="font-medium" x-text="person.position || 'Head'"></span>
                                                <template x-if="person.departmentShort">
                                                    <span x-text="' · ' + person.departmentShort"></span>
                                                </template>
                                                <template x-if="person.divisionShort">
                                                    <span x-text="' / ' + person.divisionShort"></span>
                                                </template>
                                                <template x-if="person.place">
                                                    <span x-text="' · ' + person.place"></span>
                                                </template>
                                            </p>
                                        </div>
                                    </div>
                                </button>
                            </template>

                            <div x-show="filteredHeads.length === 0" class="py-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                No matching head found.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Status of the Day (2-Column Interactive Cards) --}}
                <div class="mt-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                        <label class="block text-xs font-semibold text-gray-800 dark:text-gray-200">
                            Status of the day
                        </label>
                        <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">
                            Optional — defaults to <strong class="text-emerald-600 dark:text-emerald-400" x-text="defaultStatusLabel">Place of Assignment</strong>
                        </span>
                    </div>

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
                                        @if(filled($status->subtitle))
                                            <p
                                                :class="selectedStatusId === '{{ $status->id }}'
                                                    ? 'text-blue-600/90 dark:text-blue-300/80'
                                                    : 'text-gray-500 dark:text-gray-400'"
                                                class="text-xs mt-0.5 leading-snug truncate"
                                            >
                                                {{ $status->subtitle }}
                                            </p>
                                        @endif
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
                        @click="if (!requiresDetails) showDetails = !showDetails"
                        :class="isOnLeave
                            ? 'border-amber-300 dark:border-amber-500/50 bg-amber-50/70 dark:bg-amber-950/30'
                            : (isOfficialBusiness
                                ? 'border-blue-300 dark:border-blue-500/50 bg-blue-50/70 dark:bg-blue-950/30'
                                : 'border-gray-200 dark:border-slate-700 bg-slate-50/90 dark:bg-slate-900/40 hover:bg-slate-100/80 dark:hover:bg-slate-700/50')"
                        class="w-full flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-left transition"
                    >
                        <div class="flex items-center gap-2.5 min-w-0 flex-wrap">
                            <i class="material-icons text-base shrink-0" :class="isOnLeave ? 'text-amber-600 dark:text-amber-400' : 'text-blue-600 dark:text-blue-400'">tune</i>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200 shrink-0">Additional details</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 truncate" x-text="isOfficialBusiness ? '(date, time start, time end)' : '(date, start & end date, time)'"></span>
                            <span
                                x-show="isOnLeave"
                                x-cloak
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300"
                            >Date Range Required</span>
                            <span
                                x-show="isOfficialBusiness"
                                x-cloak
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300"
                            >Official Business</span>
                            <span
                                x-show="!requiresDetails && (date !== todayDate || startDate || endDate || timeStart || timeEnd)"
                                x-cloak
                                class="h-2 w-2 rounded-full bg-blue-600 shrink-0"
                                title="Custom details set"
                            ></span>
                        </div>
                        <i class="material-icons text-lg text-gray-400 transition-transform duration-200 shrink-0" :class="showDetails || requiresDetails ? 'rotate-180' : ''">expand_more</i>
                    </button>

                    <div
                        x-show="showDetails || requiresDetails"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        :class="isOnLeave
                            ? 'border-amber-200/90 dark:border-amber-500/30 bg-amber-50/40 dark:bg-amber-950/15'
                            : (isOfficialBusiness
                                ? 'border-blue-200/90 dark:border-blue-500/30 bg-blue-50/40 dark:bg-blue-950/15'
                                : 'border-gray-200/90 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/30')"
                        class="mt-3 rounded-xl border p-4 space-y-3.5"
                    >
                        {{-- Start Date & End Date (hidden for Official Business) --}}
                        <div x-show="!isOfficialBusiness" class="space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label for="checkin_start_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                            Start Date <span x-show="isOnLeave" x-cloak class="text-red-500">*</span>
                                        </label>
                                        <button type="button" x-show="startDate !== todayDate" x-cloak @click="startDate = todayDate; if (!date) date = todayDate"
                                            class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Today</button>
                                    </div>
                                    <input
                                        type="date"
                                        id="checkin_start_date"
                                        name="start_date"
                                        x-model="startDate"
                                        :required="isOnLeave"
                                        :disabled="isOfficialBusiness"
                                        class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                    >
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label for="checkin_end_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                            End Date <span x-show="isOnLeave" x-cloak class="text-red-500">*</span>
                                        </label>
                                        <button type="button" x-show="startDate" x-cloak @click="endDate = startDate"
                                            class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Same day</button>
                                    </div>
                                    <input
                                        type="date"
                                        id="checkin_end_date"
                                        name="end_date"
                                        x-model="endDate"
                                        :min="startDate || null"
                                        :required="isOnLeave"
                                        :disabled="isOfficialBusiness"
                                        class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                    >
                                </div>
                            </div>

                            <p x-show="hasDateRangeError" x-cloak class="text-xs font-medium text-red-600 dark:text-red-400 flex items-center gap-1">
                                <i class="material-icons text-sm">warning_amber</i>
                                End Date must be on or after Start Date.
                            </p>
                        </div>

                        <div
                            :class="isOfficialBusiness ? '' : 'pt-1 border-t border-gray-200/70 dark:border-slate-700/70'"
                            class="grid grid-cols-1 sm:grid-cols-3 gap-3"
                        >
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="checkin_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                        Date <span x-show="requiresDetails" x-cloak class="text-red-500">*</span>
                                    </label>
                                    <button type="button" x-show="date !== todayDate" x-cloak @click="date = todayDate"
                                        class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Today</button>
                                </div>
                                <input
                                    type="date"
                                    id="checkin_date"
                                    name="date"
                                    x-model="date"
                                    :required="requiresDetails"
                                    class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="checkin_time_start" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                        Time Start <span x-show="isOfficialBusiness" x-cloak class="text-red-500">*</span>
                                    </label>
                                    <button type="button" @click="setNow()"
                                        class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Now</button>
                                </div>
                                <input
                                    type="time"
                                    id="checkin_time_start"
                                    name="time_start"
                                    x-model="timeStart"
                                    :required="isOfficialBusiness"
                                    class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="checkin_time_end" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                        Time End <span x-show="isOfficialBusiness" x-cloak class="font-normal normal-case text-gray-400">(Optional)</span>
                                    </label>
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
                        :disabled="submitting || hasTimeError || hasDateRangeError"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 hover:bg-blue-800 disabled:opacity-50 px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-700/20 transition"
                    >
                        <i class="material-icons text-lg" x-text="submitting ? 'hourglass_top' : 'check_circle_outline'">check_circle_outline</i>
                        <span x-text="submitting ? 'Recording...' : (selectedEmployeeIds.length > 1 ? 'Record for ' + selectedEmployeeIds.length + ' Heads' : 'Record Daily Status')">Record Daily Status</span>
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
                            $headItem = $track?->employee;
                            $empName = $headItem?->display_name ?? 'N/A';
                            $empPos  = $headItem?->position ?? '';
                            $deptStr = $headItem?->department?->acronym ?: ($headItem?->department?->title ?? '');
                            $divStr  = $headItem?->division?->acronym ?: ($headItem?->division?->title ?? '');
                            $empDept = $divStr ? ($deptStr . ' / ' . $divStr) : $deptStr;
                            $initials = collect(explode(' ', trim($empName)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
                                ->implode('');
                            $avatarClass = $avatarPalette[($headItem?->id ?? $idx) % count($avatarPalette)];
                            $statusTitle = $checkin->status->title ?? 'Updated';
                            $statusMeta  = $resolveStatusMeta($statusTitle, $checkin->head_track_status_id ?? $idx);

                            $loggedTime = $checkin->time_start
                                ? \Carbon\Carbon::parse($checkin->time_start)->format('h:i A')
                                : ($checkin->created_at ? $checkin->created_at->format('h:i A') : '—');
                            $endTime = $checkin->time_end
                                ? \Carbon\Carbon::parse($checkin->time_end)->format('h:i A')
                                : null;
                            $dateSpan = ($checkin->start_date && $checkin->end_date)
                                ? ($checkin->start_date->isSameDay($checkin->end_date)
                                    ? $checkin->start_date->format('M d, Y')
                                    : $checkin->start_date->format('M d') . ' – ' . $checkin->end_date->format('M d, Y'))
                                : ($checkin->start_date ? $checkin->start_date->format('M d, Y') : null);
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
                                <span class="inline-flex items-center gap-1.5 min-w-0 truncate">
                                    @if($dateSpan)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-semibold shrink-0">
                                            <i class="material-icons text-xs" aria-hidden="true">date_range</i>
                                            <span>{{ $dateSpan }}</span>
                                        </span>
                                        @if($empDept)
                                            <span class="truncate">&middot; {{ $empDept }}</span>
                                        @endif
                                    @elseif($empDept && $endTime)
                                        <span class="truncate">{{ $empDept }} &middot; Until {{ $endTime }}</span>
                                    @elseif($empDept)
                                        <span class="truncate">{{ $empDept }}</span>
                                    @elseif($endTime)
                                        <span class="truncate">Until {{ $endTime }}</span>
                                    @else
                                        <span class="truncate">Record #{{ $track->id }}</span>
                                    @endif
                                </span>
                                <span class="font-mono text-[11px] font-semibold text-gray-500 dark:text-gray-400 shrink-0">
                                    @if(($period !== 'today' || ($track?->date && !$track->date->isToday())) && $track?->date)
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
                                $headItem = $record->employee;
                                $empName = $headItem?->display_name ?? 'N/A';
                                $empPos  = $headItem?->position ?? '';
                                $deptStr = $headItem?->department?->acronym ?: ($headItem?->department?->title ?? '');
                                $divStr  = $headItem?->division?->acronym ?: ($headItem?->division?->title ?? '');
                                $empDept = $divStr ? ($deptStr . ' / ' . $divStr) : $deptStr;
                                $empInitials = collect(explode(' ', trim($empName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
                                    ->implode('');
                                $avatarClass = $avatarPalette[($headItem?->id ?? $idx) % count($avatarPalette)];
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
                                            @if($latestLog->start_date || $latestLog->end_date)
                                                <span class="text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                                    {{ $latestLog->start_date?->format('M d') ?? '—' }}
                                                    @if($latestLog->end_date && (!$latestLog->start_date || !$latestLog->start_date->isSameDay($latestLog->end_date)))
                                                        &ndash; {{ $latestLog->end_date->format('M d, Y') }}
                                                    @elseif($latestLog->start_date)
                                                        , {{ $latestLog->start_date->format('Y') }}
                                                    @endif
                                                </span>
                                            @endif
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

    function departmentScorecardsWidget({ isLive, refDateStr, refMs, cards }) {
        const resolveMetaJs = (title) => {
            if (!title) {
                return {
                    iconBg: 'bg-gray-200/80 dark:bg-slate-700 text-gray-500 dark:text-slate-400',
                    pill: 'bg-gray-100 text-gray-600 dark:bg-slate-700 dark:text-slate-300 border border-gray-300/80 dark:border-slate-600',
                    dot: 'bg-gray-400 dark:bg-slate-500',
                    leftBorder: 'border-l-gray-400 dark:border-l-slate-500',
                };
            }

            const lower = String(title).toLowerCase();

            if (lower.startsWith('at ') || lower.includes('office') || lower.includes('available') || lower.includes('on-site') || lower.includes('onsite') || lower.includes('present') || lower.includes('place of assignment') || lower.includes('assignment')) {
                return {
                    iconBg: 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                    pill: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-500/30',
                    dot: 'bg-emerald-500',
                    leftBorder: 'border-l-emerald-500',
                };
            }

            if (lower.includes('leave')) {
                return {
                    iconBg: 'bg-red-50 dark:bg-red-500/15 text-red-600 dark:text-red-400',
                    pill: 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300 border border-red-200/70 dark:border-red-500/30',
                    dot: 'bg-red-500',
                    leftBorder: 'border-l-red-500',
                };
            }

            if (lower.includes('foreign') || lower.includes('travel')) {
                return {
                    iconBg: 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
                    pill: 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200/70 dark:border-blue-500/30',
                    dot: 'bg-blue-500',
                    leftBorder: 'border-l-blue-500',
                };
            }

            if (lower.includes('official') || lower.includes('business')) {
                return {
                    iconBg: 'bg-orange-50 dark:bg-orange-500/15 text-orange-600 dark:text-orange-400',
                    pill: 'bg-orange-50 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300 border border-orange-200/70 dark:border-orange-500/30',
                    dot: 'bg-orange-500',
                    leftBorder: 'border-l-orange-500',
                };
            }

            if (lower.includes('field') || lower.includes('meeting')) {
                return {
                    iconBg: 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
                    pill: 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 border border-blue-200/70 dark:border-blue-500/30',
                    dot: 'bg-blue-500',
                    leftBorder: 'border-l-blue-500',
                };
            }

            if (lower.includes('remote') || lower.includes('wfh') || lower.includes('home') || lower.includes('hybrid')) {
                return {
                    iconBg: 'bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400',
                    pill: 'bg-teal-50 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300 border border-teal-200/70 dark:border-teal-500/30',
                    dot: 'bg-teal-500',
                    leftBorder: 'border-l-teal-500',
                };
            }

            const fallbacks = [
                {
                    iconBg: 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
                    pill: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-500/30',
                    dot: 'bg-indigo-500',
                    leftBorder: 'border-l-indigo-500',
                },
                {
                    iconBg: 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400',
                    pill: 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300 border border-amber-200/70 dark:border-amber-500/30',
                    dot: 'bg-amber-500',
                    leftBorder: 'border-l-amber-500',
                },
                {
                    iconBg: 'bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400',
                    pill: 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300 border border-purple-200/70 dark:border-purple-500/30',
                    dot: 'bg-purple-500',
                    leftBorder: 'border-l-purple-500',
                },
                {
                    iconBg: 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
                    pill: 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300 border border-sky-200/70 dark:border-sky-500/30',
                    dot: 'bg-sky-500',
                    leftBorder: 'border-l-sky-500',
                },
            ];

            let hash = 0;
            for (let i = 0; i < lower.length; i++) {
                hash = ((hash << 5) - hash) + lower.charCodeAt(i);
                hash |= 0;
            }
            return fallbacks[Math.abs(hash) % fallbacks.length];
        };

        const isOfficialBusinessStatus = (title) => {
            if (!title) return false;
            const lower = String(title).toLowerCase();
            return !lower.includes('leave') && !lower.includes('foreign') && (lower.includes('official') || lower.includes('business'));
        };

        const resolveAtTime = (schedule, nowMs, activeDateStr, fallbackOnLeave) => {
            const list = Array.isArray(schedule) ? schedule : [];

            // 1. Active intervals containing nowMs (start <= now <= end)
            const active = list
                .filter((item) => item.start_ms <= nowMs && item.end_ms >= nowMs)
                .sort((a, b) => (b.start_ms - a.start_ms) || (Number(b.has_end) - Number(a.has_end)) || (b.id - a.id));

            let effective = active[0] || null;

            // 2. Fallback: latest already-started log on activeDateStr
            if (!effective) {
                const startedSameDay = list
                    .filter((item) => item.date_str === activeDateStr && item.start_ms <= nowMs)
                    .sort((a, b) => (b.start_ms - a.start_ms) || (b.id - a.id));
                effective = startedSameDay[0] || null;
            }

            // 3. Earliest upcoming log later today
            const upcomingList = list
                .filter((item) => item.date_str === activeDateStr && item.start_ms > nowMs)
                .sort((a, b) => (a.start_ms - b.start_ms) || (a.id - b.id));
            const upcoming = upcomingList[0] || null;

            let status = effective ? effective.status_title : null;
            let detail = '';
            if (effective && effective.detail_text) {
                // Only display time details when the status is On Official Business (keep date ranges for Leave/Foreign Travel)
                if (effective.is_range || isOfficialBusinessStatus(status)) {
                    detail = effective.detail_text;
                }
            }

            if (!status && fallbackOnLeave) {
                status = 'On Leave';
                detail = 'Marked On Leave';
            }

            const upcomingTitle = upcoming ? upcoming.status_title : '';
            const upcomingTime = (upcoming && (upcoming.is_range || isOfficialBusinessStatus(upcomingTitle)))
                ? (upcoming.start_label || '')
                : '';

            return {
                status,
                detail,
                upcomingTitle,
                upcomingTime,
                meta: resolveMetaJs(status),
            };
        };

        return {
            isLive: Boolean(isLive),
            refDateStr,
            nowMs: isLive ? Date.now() : refMs,
            cards: Array.isArray(cards) ? cards : [],
            deptSearch: '',
            statusFilter: 'all',
            roleFilter: 'all',
            timerId: null,

            startClock() {
                if (!this.isLive) return;
                this.nowMs = Date.now();
                this.timerId = setInterval(() => {
                    this.nowMs = Date.now();
                }, 15000);
            },

            get clockLabel() {
                const d = new Date(this.nowMs);
                return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            },

            get activeDateStr() {
                if (!this.isLive) return this.refDateStr;
                const d = new Date(this.nowMs);
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                return `${yyyy}-${mm}-${dd}`;
            },

            get hasActiveFilters() {
                return this.statusFilter !== 'all' || this.roleFilter !== 'all' || this.deptSearch.trim() !== '';
            },

            resetFilters() {
                this.statusFilter = 'all';
                this.roleFilter = 'all';
                this.deptSearch = '';
            },

            evalSchedule(schedule, fallbackOnLeave = false) {
                return resolveAtTime(schedule, this.nowMs, this.activeDateStr, fallbackOnLeave);
            },

            memberStatusKey(member) {
                const res = resolveAtTime(member.schedule, this.nowMs, this.activeDateStr, member.fallback_on_leave);
                return res.status ? res.status.toLowerCase() : '__unlogged__';
            },

            scopedMembers(card) {
                const list = Array.isArray(card?.members) ? card.members : [];
                if (this.roleFilter === 'all') return list;
                return list.filter((m) => m.position === this.roleFilter);
            },

            liveCard(idx) {
                const card = this.cards[idx];
                if (!card) {
                    const emptyMeta = resolveMetaJs(null);
                    return {
                        isUnlogged: true,
                        statusKey: '__unlogged__',
                        statusLower: 'no log',
                        statusTitle: 'No Log',
                        detailText: '',
                        upcomingTitle: '',
                        upcomingTime: '',
                        meta: emptyMeta,
                    };
                }

                const res = resolveAtTime(card.schedule, this.nowMs, this.activeDateStr, card.fallback_on_leave);
                const isUnlogged = !res.status;
                return {
                    isUnlogged,
                    statusKey: isUnlogged ? '__unlogged__' : res.status.toLowerCase(),
                    statusLower: isUnlogged ? 'no log not logged' : res.status.toLowerCase(),
                    statusTitle: res.status || 'No Log',
                    detailText: res.detail,
                    upcomingTitle: res.upcomingTitle,
                    upcomingTime: res.upcomingTime,
                    meta: res.meta,
                };
            },

            totalRoleCounts() {
                const counts = { total: 0, dept: 0, div: 0, oic: 0 };
                for (let i = 0; i < this.cards.length; i++) {
                    const members = Array.isArray(this.cards[i].members) ? this.cards[i].members : [];
                    for (let j = 0; j < members.length; j++) {
                        const pos = members[j].position;
                        counts.total++;
                        if (pos === 'Department Head') counts.dept++;
                        else if (pos === 'Division Head') counts.div++;
                        else if (pos === 'Officer in Charge') counts.oic++;
                    }
                }
                return counts;
            },

            roleBreakdownByStatus(key) {
                const counts = { total: 0, dept: 0, div: 0, oic: 0, other: 0 };
                for (let i = 0; i < this.cards.length; i++) {
                    const members = this.scopedMembers(this.cards[i]);
                    for (let j = 0; j < members.length; j++) {
                        const m = members[j];
                        if (key === 'all' || this.memberStatusKey(m) === key) {
                            counts.total++;
                            if (m.position === 'Department Head') counts.dept++;
                            else if (m.position === 'Division Head') counts.div++;
                            else if (m.position === 'Officer in Charge') counts.oic++;
                            else counts.other++;
                        }
                    }
                }
                return counts;
            },

            formatRoleCompact(counts) {
                const parts = [];
                if (counts.dept > 0) parts.push(`${counts.dept} Dept`);
                if (counts.div > 0) parts.push(`${counts.div} Div`);
                if (counts.oic > 0) parts.push(`${counts.oic} OIC`);
                return parts.join(' · ');
            },

            formatRoleTooltip(counts) {
                const parts = [];
                if (counts.dept > 0) parts.push(`${counts.dept} Dept ${counts.dept === 1 ? 'Head' : 'Heads'}`);
                if (counts.div > 0) parts.push(`${counts.div} Division ${counts.div === 1 ? 'Head' : 'Heads'}`);
                if (counts.oic > 0) parts.push(`${counts.oic} ${counts.oic === 1 ? 'OIC' : 'OICs'}`);
                return parts.length > 0 ? parts.join(', ') : '0 heads';
            },

            memberMatchesActiveFilter(schedule, fallbackOnLeave, position) {
                if (this.statusFilter === 'all') return false;
                if (this.roleFilter !== 'all' && this.roleFilter !== position) return false;
                const res = resolveAtTime(schedule, this.nowMs, this.activeDateStr, fallbackOnLeave);
                const key = res.status ? res.status.toLowerCase() : '__unlogged__';
                return key === this.statusFilter;
            },

            cardVisible(idx) {
                const card = this.cards[idx];
                if (!card) return false;

                const members = this.scopedMembers(card);
                if (this.roleFilter !== 'all' && members.length === 0) {
                    return false;
                }

                if (this.statusFilter !== 'all') {
                    const hasMatchingMember = members.some((m) => this.memberStatusKey(m) === this.statusFilter);
                    if (!hasMatchingMember) return false;
                }

                const q = this.deptSearch.trim().toLowerCase();
                if (!q) return true;

                const liveStatuses = (Array.isArray(card.members) ? card.members : [])
                    .map((m) => {
                        const res = resolveAtTime(m.schedule, this.nowMs, this.activeDateStr, m.fallback_on_leave);
                        return res.status ? res.status.toLowerCase() : 'no log not logged';
                    })
                    .join(' ');

                return `${card.haystack || ''} ${liveStatuses}`.includes(q);
            },

            visibleDepartmentCount() {
                let total = 0;
                for (let i = 0; i < this.cards.length; i++) {
                    if (this.cardVisible(i)) total++;
                }
                return total;
            },

            countByStatus(key) {
                return this.roleBreakdownByStatus(key).total;
            },
        };
    }

    function whereaboutsDashboard({
        heads,
        leaveStatusIds,
        officialBusinessStatusIds,
        initialEmployeeIds,
        initialStatusId,
        initialDate,
        initialStartDate,
        initialEndDate,
        todayDate,
        initialTimeStart,
        initialTimeEnd,
        showCustomRange,
        customStart,
        customEnd
    }) {
        const initiallyLeave = leaveStatusIds.includes(initialStatusId);
        const initiallyOB = officialBusinessStatusIds.includes(initialStatusId);

        const formatLocalDate = (d) => {
            const yyyy = d.getFullYear();
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        };

        return {
            heads,
            leaveStatusIds,
            officialBusinessStatusIds,
            positionFilter: 'all',
            selectedEmployeeIds: Array.isArray(initialEmployeeIds) ? [...initialEmployeeIds] : [],
            employeeQuery: '',
            dropdownOpen: false,
            selectedStatusId: initialStatusId,
            showDetails: Boolean(initiallyLeave || initiallyOB || initialStartDate || initialEndDate || initialTimeStart || initialTimeEnd || (initialDate && initialDate !== todayDate)),
            date: initialDate || todayDate,
            startDate: initiallyOB ? '' : (initialStartDate || ''),
            endDate: initiallyOB ? '' : (initialEndDate || ''),
            todayDate,
            timeStart: initialTimeStart || '',
            timeEnd: initialTimeEnd || '',
            submitting: false,
            validationHint: '',
            showCustomRange: Boolean(showCustomRange),
            customStart: customStart || todayDate,
            customEnd: customEnd || todayDate,

            get isOnLeave() {
                return this.leaveStatusIds.includes(this.selectedStatusId);
            },

            get isOfficialBusiness() {
                return this.officialBusinessStatusIds.includes(this.selectedStatusId);
            },

            get requiresDetails() {
                return this.isOnLeave || this.isOfficialBusiness;
            },

            get hasDateRangeError() {
                return !this.isOfficialBusiness && Boolean(this.startDate && this.endDate && this.endDate < this.startDate);
            },

            get selectedHeads() {
                return this.heads.filter((h) => this.selectedEmployeeIds.includes(h.id));
            },

            get defaultStatusLabel() {
                const selected = this.selectedHeads;
                if (selected.length === 0) return 'At [Place of Assignment]';
                const labels = Array.from(new Set(selected.map((h) => {
                    const place = (h.place || '').trim();
                    if (!place) return 'Present';
                    return /^at\s+/i.test(place) ? place : `At ${place}`;
                })));
                if (labels.length === 1) return labels[0];
                return `each head's Place of Assignment (e.g. ${labels[0]})`;
            },

            get filteredHeads() {
                const scoped = this.positionFilter === 'all'
                    ? this.heads
                    : this.heads.filter((h) => h.position === this.positionFilter);

                const q = this.employeeQuery.trim().toLowerCase();
                if (!q) return scoped;
                return scoped.filter((h) =>
                    h.name.toLowerCase().includes(q) ||
                    h.employee_number.toLowerCase().includes(q) ||
                    h.position.toLowerCase().includes(q) ||
                    h.department.toLowerCase().includes(q) ||
                    h.departmentShort.toLowerCase().includes(q) ||
                    h.division.toLowerCase().includes(q) ||
                    h.divisionShort.toLowerCase().includes(q) ||
                    h.place.toLowerCase().includes(q)
                );
            },

            get hasTimeError() {
                return Boolean(this.timeStart && this.timeEnd && this.timeEnd <= this.timeStart);
            },

            isSelected(id) {
                return this.selectedEmployeeIds.includes(String(id));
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

            toggleEmployee(person) {
                const id = String(person.id);
                if (this.selectedEmployeeIds.includes(id)) {
                    this.selectedEmployeeIds = this.selectedEmployeeIds.filter((item) => item !== id);
                } else {
                    this.selectedEmployeeIds = [...this.selectedEmployeeIds, id];
                }
                this.validationHint = '';
            },

            removeEmployee(id) {
                const target = String(id);
                this.selectedEmployeeIds = this.selectedEmployeeIds.filter((item) => item !== target);
            },

            selectAllFiltered() {
                const merged = new Set(this.selectedEmployeeIds);
                this.filteredHeads.forEach((h) => merged.add(String(h.id)));
                this.selectedEmployeeIds = Array.from(merged);
                this.validationHint = '';
            },

            clearEmployees() {
                this.selectedEmployeeIds = [];
                this.employeeQuery = '';
            },

            quickSelectHead(headId) {
                const id = String(headId);
                if (this.heads.some((h) => h.id === id) && !this.selectedEmployeeIds.includes(id)) {
                    this.selectedEmployeeIds = [...this.selectedEmployeeIds, id];
                }
                this.validationHint = '';
                const formCard = document.getElementById('log-daily-status-card');
                if (formCard) {
                    formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            },

            selectStatus(id) {
                if (this.selectedStatusId === id) {
                    this.selectedStatusId = '';
                    this.validationHint = '';
                    return;
                }
                this.selectedStatusId = id;
                this.validationHint = '';
                if (this.leaveStatusIds.includes(id)) {
                    this.showDetails = true;
                    if (!this.startDate) {
                        this.startDate = this.date || this.todayDate;
                    }
                } else if (this.officialBusinessStatusIds.includes(id)) {
                    this.showDetails = true;
                    this.startDate = '';
                    this.endDate = '';
                    if (!this.date) {
                        this.date = this.todayDate;
                    }
                }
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
                this.positionFilter = 'all';
                this.selectedEmployeeIds = [];
                this.employeeQuery = '';
                this.selectedStatusId = '';
                this.date = this.todayDate;
                this.startDate = '';
                this.endDate = '';
                this.timeStart = '';
                this.timeEnd = '';
                this.showDetails = false;
                this.dropdownOpen = false;
                this.validationHint = '';
            },

            handleCheckinSubmit(event) {
                if (this.selectedEmployeeIds.length === 0) {
                    event.preventDefault();
                    this.validationHint = 'Please select at least one head or officer in charge first.';
                    this.dropdownOpen = true;
                    return;
                }
                if (this.isOnLeave && (!this.date || !this.startDate || !this.endDate)) {
                    event.preventDefault();
                    this.showDetails = true;
                    this.validationHint = 'Date, Start Date, and End Date are required for the selected status.';
                    return;
                }
                if (this.isOfficialBusiness && (!this.date || !this.timeStart)) {
                    event.preventDefault();
                    this.showDetails = true;
                    this.validationHint = 'Date and Time Start are required when logging On Official Business.';
                    return;
                }
                if (this.hasDateRangeError) {
                    event.preventDefault();
                    this.showDetails = true;
                    this.validationHint = 'End Date must be on or after Start Date.';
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
