@extends('headtrack._layout')

@section('title', 'Log Daily Status')

@section('content')
@php
    $resolveStatusMeta = function (string $title, int $index = 0): array {
        $lower = strtolower($title);

        if (str_starts_with($lower, 'at ') || str_contains($lower, 'office') || str_contains($lower, 'available') || str_contains($lower, 'on-site') || str_contains($lower, 'onsite') || str_contains($lower, 'present') || str_contains($lower, 'place of assignment') || str_contains($lower, 'assignment')) {
            return [
                'icon'   => 'apartment',
                'iconBg' => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
            ];
        }

        if (str_contains($lower, 'leave')) {
            return [
                'icon'   => 'event_busy',
                'iconBg' => 'bg-red-50 dark:bg-red-500/15 text-red-600 dark:text-red-400',
            ];
        }

        if (str_contains($lower, 'foreign') || str_contains($lower, 'travel')) {
            return [
                'icon'   => 'flight_takeoff',
                'iconBg' => 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
            ];
        }

        if (str_contains($lower, 'official') || str_contains($lower, 'business')) {
            return [
                'icon'   => 'work_outline',
                'iconBg' => 'bg-orange-50 dark:bg-orange-500/15 text-orange-600 dark:text-orange-400',
            ];
        }

        if (str_contains($lower, 'field') || str_contains($lower, 'meeting')) {
            return [
                'icon'   => 'work_outline',
                'iconBg' => 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
            ];
        }

        if (str_contains($lower, 'remote') || str_contains($lower, 'wfh') || str_contains($lower, 'home') || str_contains($lower, 'hybrid')) {
            return [
                'icon'   => 'home_work',
                'iconBg' => 'bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400',
            ];
        }

        $fallbacks = [
            [
                'icon'   => 'schedule',
                'iconBg' => 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
            ],
            [
                'icon'   => 'verified_user',
                'iconBg' => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
            ],
            [
                'icon'   => 'assignment_ind',
                'iconBg' => 'bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400',
            ],
            [
                'icon'   => 'info_outline',
                'iconBg' => 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400',
            ],
        ];

        return $fallbacks[$index % count($fallbacks)];
    };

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
    x-data="createDailyStatusForm({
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
        initialTimeEnd: @js(old('time_end', ''))
    })"
    class="max-w-3xl mx-auto space-y-6"
>
    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <div class="flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">
                <a href="{{ route('headtrack.index') }}" class="inline-flex items-center gap-1 hover:text-blue-600 dark:hover:text-blue-400 transition">
                    <i class="material-icons text-sm">arrow_back</i>
                    <span>Dashboard</span>
                </a>
                <i class="material-icons text-sm">chevron_right</i>
                <span class="text-gray-800 dark:text-gray-200 font-semibold">Log Daily Status</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                Daily check-in
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Select a head and record their status. Updates sync immediately to the dashboard.
            </p>
        </div>

        <div class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 text-xs font-semibold text-gray-600 dark:text-gray-300 shadow-sm shrink-0">
            <i class="material-icons text-base text-blue-600 dark:text-blue-400">calendar_today</i>
            <span>{{ now()->format('l, M d, Y') }}</span>
        </div>
    </div>

    {{-- Log Daily Status Card (copied from dashboard) --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/90 dark:border-slate-700 p-6 sm:p-7 shadow-sm">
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

        <form action="{{ route('headtrack.store') }}" method="POST" @submit="handleSubmit($event)">
            @csrf
            <template x-for="id in selectedEmployeeIds" :key="id">
                <input type="hidden" name="employee_ids[]" :value="id">
            </template>
            <input type="hidden" name="head_track_status_id" :value="selectedStatusId">

            {{-- Head Multi-Select Searchable Combobox --}}
            <div class="relative" @click.outside="dropdownOpen = false" @keydown.escape.stop="dropdownOpen = false">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <div class="flex items-center gap-2">
                        <label for="create_head_input" class="block text-xs font-semibold text-gray-800 dark:text-gray-200">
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
                        id="create_head_input"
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
                    {{-- Leave / Status Date Range (hidden for Official Business) --}}
                    <div x-show="!isOfficialBusiness" class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="create_start_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                        Start Date <span x-show="isOnLeave" x-cloak class="text-red-500">*</span>
                                    </label>
                                    <button type="button" x-show="startDate !== todayDate" x-cloak @click="startDate = todayDate; if (!date) date = todayDate"
                                        class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Today</button>
                                </div>
                                <input
                                    type="date"
                                    id="create_start_date"
                                    name="start_date"
                                    x-model="startDate"
                                    :required="isOnLeave"
                                    :disabled="isOfficialBusiness"
                                    class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                                >
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="create_end_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                        End Date <span x-show="isOnLeave" x-cloak class="text-red-500">*</span>
                                    </label>
                                    <button type="button" x-show="startDate" x-cloak @click="endDate = startDate"
                                        class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Same day</button>
                                </div>
                                <input
                                    type="date"
                                    id="create_end_date"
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
                                <label for="create_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                    Date <span x-show="requiresDetails" x-cloak class="text-red-500">*</span>
                                </label>
                                <button type="button" x-show="date !== todayDate" x-cloak @click="date = todayDate"
                                    class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Today</button>
                            </div>
                            <input
                                type="date"
                                id="create_date"
                                name="date"
                                x-model="date"
                                :required="requiresDetails"
                                class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            >
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="create_time_start" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                    Time Start <span x-show="isOfficialBusiness" x-cloak class="text-red-500">*</span>
                                </label>
                                <button type="button" @click="setNow()"
                                    class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Now</button>
                            </div>
                            <input
                                type="time"
                                id="create_time_start"
                                name="time_start"
                                x-model="timeStart"
                                :required="isOfficialBusiness"
                                class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            >
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="create_time_end" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                    Time End <span x-show="isOfficialBusiness" x-cloak class="font-normal normal-case text-gray-400">(Optional)</span>
                                </label>
                                <button type="button" x-show="timeStart" x-cloak @click="addOneHour()"
                                    class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">+1 hr</button>
                            </div>
                            <input
                                type="time"
                                id="create_time_end"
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
</div>
@endsection

@push('scripts')
<script>
    function createDailyStatusForm({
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
        initialTimeEnd
    }) {
        const initiallyLeave = leaveStatusIds.includes(initialStatusId);
        const initiallyOB = officialBusinessStatusIds.includes(initialStatusId);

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

            handleSubmit(event) {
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
</script>
@endpush
