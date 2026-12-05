@extends('headtrack._layout')

@section('title', 'Log Daily Status')

@section('content')
@php
    $resolveStatusMeta = function (string $title, int $index = 0): array {
        $lower = strtolower($title);

        if (str_contains($lower, 'office') || str_contains($lower, 'available') || str_contains($lower, 'on-site') || str_contains($lower, 'onsite') || str_contains($lower, 'present')) {
            return [
                'icon'     => 'apartment',
                'subtitle' => 'On-site at HQ',
                'iconBg'   => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
            ];
        }

        if (str_contains($lower, 'official') || str_contains($lower, 'business') || str_contains($lower, 'field') || str_contains($lower, 'meeting') || str_contains($lower, 'travel')) {
            return [
                'icon'     => 'work_outline',
                'subtitle' => 'Field visit or client site',
                'iconBg'   => 'bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400',
            ];
        }

        if (str_contains($lower, 'leave') || str_contains($lower, 'vacation') || str_contains($lower, 'sick') || str_contains($lower, 'absent') || str_contains($lower, 'off')) {
            return [
                'icon'     => 'event_busy',
                'subtitle' => 'Vacation or sick leave',
                'iconBg'   => 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400',
            ];
        }

        if (str_contains($lower, 'remote') || str_contains($lower, 'wfh') || str_contains($lower, 'home') || str_contains($lower, 'hybrid')) {
            return [
                'icon'     => 'home_work',
                'subtitle' => 'Working off-site',
                'iconBg'   => 'bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400',
            ];
        }

        $fallbacks = [
            [
                'icon'     => 'schedule',
                'subtitle' => 'Scheduled whereabouts',
                'iconBg'   => 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400',
            ],
            [
                'icon'     => 'verified_user',
                'subtitle' => 'Availability status',
                'iconBg'   => 'bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400',
            ],
            [
                'icon'     => 'assignment_ind',
                'subtitle' => 'Availability status',
                'iconBg'   => 'bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400',
            ],
            [
                'icon'     => 'info_outline',
                'subtitle' => 'Availability status',
                'iconBg'   => 'bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400',
            ],
        ];

        return $fallbacks[$index % count($fallbacks)];
    };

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
@endphp

<div
    x-data="createDailyStatusForm({
        signatories: @js($signatoryOptions),
        initialEmployeeId: @js((string) old('employee_id', '')),
        initialStatusId: @js((string) old('head_track_status_id', '')),
        initialDate: @js(old('date', date('Y-m-d'))),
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
                Daily whereabouts check-in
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
            <input type="hidden" name="employee_id" :value="selectedEmployeeId">
            <input type="hidden" name="head_track_status_id" :value="selectedStatusId">

            {{-- Head Searchable Combobox --}}
            <div class="relative" @click.outside="dropdownOpen = false">
                <label for="create_head_input" class="block text-xs font-semibold text-gray-800 dark:text-gray-200 mb-2">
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
                        id="create_head_input"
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
                                <label for="create_date" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Date</label>
                                <button type="button" x-show="date !== todayDate" x-cloak @click="date = todayDate"
                                    class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Today</button>
                            </div>
                            <input
                                type="date"
                                id="create_date"
                                name="date"
                                x-model="date"
                                class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            >
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="create_time_start" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Time Start</label>
                                <button type="button" @click="setNow()"
                                    class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">Now</button>
                            </div>
                            <input
                                type="time"
                                id="create_time_start"
                                name="time_start"
                                x-model="timeStart"
                                class="w-full rounded-lg border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-800 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none"
                            >
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="create_time_end" class="text-[11px] font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">Time End</label>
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
                    :disabled="submitting || hasTimeError"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 hover:bg-blue-800 disabled:opacity-50 px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-700/20 transition"
                >
                    <i class="material-icons text-lg" x-text="submitting ? 'hourglass_top' : 'check_circle_outline'">check_circle_outline</i>
                    <span x-text="submitting ? 'Recording...' : 'Record Daily Status'">Record Daily Status</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function createDailyStatusForm({
        signatories,
        initialEmployeeId,
        initialStatusId,
        initialDate,
        todayDate,
        initialTimeStart,
        initialTimeEnd
    }) {
        const preselected = signatories.find((s) => s.id === initialEmployeeId) || null;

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

            handleSubmit(event) {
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
</script>
@endpush
