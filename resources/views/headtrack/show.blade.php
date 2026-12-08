@extends('headtrack._layout')

@section('title', 'Record #' . $headtrack->id)

@section('content')
@php
    $headItem = $headtrack->employee;
    $empName  = $headItem?->employee?->full_name ?? ($headItem?->employee_number ? 'Emp #' . $headItem->employee_number : 'N/A');
    $empPos   = $headItem?->position ?? '';
    $empDept  = $headItem?->department?->title ?? $headItem?->department?->acronym ?? '';
    $empDiv   = $headItem?->division?->title ?? $headItem?->division?->acronym ?? '';
    $empPlace = $headItem?->place_of_assignment ?? '';
    $empInitials = collect(explode(' ', trim($empName)))
        ->filter()
        ->take(2)
        ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
        ->implode('');

    $totalLogs     = $headtrack->logs->count();
    $activeLogs    = $headtrack->logs->where('is_cancel', false);
    $cancelledLogs = $headtrack->logs->where('is_cancel', true);
    $latestLog     = $activeLogs->last();
    $isToday       = $headtrack->date && $headtrack->date->isToday();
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
@endphp

<div class="max-w-5xl mx-auto space-y-6">
    {{-- Breadcrumb + Page Actions --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400">
            <a href="{{ route('headtrack.index') }}" class="inline-flex items-center gap-1 hover:text-blue-600 dark:hover:text-blue-400 transition">
                <i class="material-icons text-sm">arrow_back</i>
                <span>Dashboard</span>
            </a>
            <i class="material-icons text-sm">chevron_right</i>
            <span class="text-gray-800 dark:text-gray-200 font-semibold">Record #{{ $headtrack->id }}</span>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('headtrack.edit', $headtrack) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-amber-50 dark:hover:bg-amber-500/15 hover:border-amber-200 dark:hover:border-amber-500/30 text-gray-700 dark:text-gray-200 hover:text-amber-700 dark:hover:text-amber-300 text-xs font-semibold shadow-sm transition">
                <i class="material-icons text-base">edit</i>
                <span>Edit Record</span>
            </a>
            <form
                action="{{ route('headtrack.destroy', $headtrack) }}"
                method="POST"
                @submit.prevent="$dispatch('open-confirm', {
                    form: $el,
                    title: 'Delete Head Track Record?',
                    message: @js('Are you sure you want to permanently delete Record #' . $headtrack->id . ' for ' . $empName . ' and all ' . $totalLogs . ' log entry(ies)?'),
                    confirmText: 'Delete Record',
                    variant: 'danger'
                })"
            >
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-red-50 dark:bg-red-500/15 hover:bg-red-600 text-red-600 dark:text-red-400 hover:text-white border border-red-200/80 dark:border-red-500/30 text-xs font-semibold transition">
                    <i class="material-icons text-base">delete_outline</i>
                    <span>Delete</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Hero Record Summary Card --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 shadow-sm p-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            {{-- Left: Signatory + Date --}}
            <div class="flex items-start sm:items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-lg font-bold text-white shadow-md shadow-blue-600/20">
                    {{ $empInitials ?: 'NA' }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white leading-tight">
                            {{ $empName }}
                        </h1>
                        @if($isToday)
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                                Today
                            </span>
                        @endif
                    </div>
                    @if($empPos || $empDept || $empDiv)
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ $empPos }}@if($empPos && $empDept) &middot; @endif{{ $empDept }}@if($empDiv) / {{ $empDiv }}@endif
                        </p>
                    @endif
                    <div class="mt-2.5 flex flex-wrap items-center gap-3 text-xs text-gray-600 dark:text-gray-300">
                        <span class="inline-flex items-center gap-1.5 font-medium">
                            <i class="material-icons text-base text-blue-500">calendar_today</i>
                            {{ $headtrack->date->format('l, F d, Y') }}
                        </span>
                        @if($empPlace)
                            <span class="text-gray-300 dark:text-slate-600">&bull;</span>
                            <span class="inline-flex items-center gap-1 font-medium text-gray-500 dark:text-gray-400">
                                <i class="material-icons text-sm text-gray-400">location_on</i>
                                {{ $empPlace }}
                            </span>
                        @endif
                        <span class="text-gray-300 dark:text-slate-600">&bull;</span>
                        <span class="font-medium text-gray-500 dark:text-gray-400">Record #{{ $headtrack->id }}</span>
                    </div>
                </div>
            </div>

            {{-- Right: Current Status & Counters --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                <div class="rounded-xl border border-gray-200/80 dark:border-slate-700 bg-gray-50/80 dark:bg-slate-900/50 px-4 py-3 min-w-[200px]">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500">Latest Active Status</p>
                    @if($latestLog)
                        <div class="mt-1 flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white truncate">
                                {{ $latestLog->status->title ?? '—' }}
                            </span>
                        </div>
                        @if($latestLog->start_date || $latestLog->end_date)
                            <p class="mt-0.5 text-xs font-medium text-amber-700 dark:text-amber-300 pl-4">
                                {{ $latestLog->start_date?->format('M d, Y') ?? '—' }}
                                @if($latestLog->end_date && (!$latestLog->start_date || !$latestLog->start_date->isSameDay($latestLog->end_date)))
                                    &ndash; {{ $latestLog->end_date->format('M d, Y') }}
                                @endif
                            </p>
                        @endif
                        @if($latestLog->time_start || $latestLog->time_end)
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 pl-4">
                                {{ $latestLog->time_start ? \Carbon\Carbon::parse($latestLog->time_start)->format('g:i A') : '—' }}
                                @if($latestLog->time_end)
                                    &ndash; {{ \Carbon\Carbon::parse($latestLog->time_end)->format('g:i A') }}
                                @endif
                            </p>
                        @endif
                    @else
                        <p class="mt-1 text-sm font-medium text-gray-400 dark:text-slate-500 italic">No active logs yet</p>
                    @endif
                </div>

                <div class="flex sm:flex-col gap-2">
                    <div class="flex-1 flex items-center justify-between gap-3 rounded-xl bg-blue-50/80 dark:bg-blue-500/15 border border-blue-100 dark:border-blue-500/20 px-3.5 py-2">
                        <span class="text-xs font-medium text-blue-700 dark:text-blue-300">Active</span>
                        <span class="text-sm font-bold text-blue-800 dark:text-blue-200">{{ $activeLogs->count() }}</span>
                    </div>
                    <div class="flex-1 flex items-center justify-between gap-3 rounded-xl bg-gray-100/80 dark:bg-slate-700/60 border border-gray-200/80 dark:border-slate-600 px-3.5 py-2">
                        <span class="text-xs font-medium text-gray-600 dark:text-gray-300">Cancelled</span>
                        <span class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ $cancelledLogs->count() }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Add Log Entry Card --}}
    <div
        x-data="addLogForm({
            leaveStatusIds: @js($leaveStatusIds),
            officialBusinessStatusIds: @js($officialBusinessStatusIds),
            statusId: @js((string) old('head_track_status_id', '')),
            startDate: @js(old('start_date', '')),
            endDate: @js(old('end_date', '')),
            defaultDate: @js($headtrack->date?->format('Y-m-d') ?? date('Y-m-d')),
            timeStart: @js(old('time_start', '')),
            timeEnd: @js(old('time_end', ''))
        })"
        class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden"
    >
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/80 bg-gray-50/60 dark:bg-slate-800/80 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400">
                    <i class="material-icons text-lg">add_circle_outline</i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">Add Log Entry</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Record a status update and optional time window</p>
                </div>
            </div>
        </div>

        <div class="p-6">
            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('headtrack.logs.store', $headtrack) }}" method="POST" @submit="submitting = true">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
                    {{-- Status Select --}}
                    <div class="lg:col-span-4">
                        <label for="head_track_status_id" class="block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="head_track_status_id"
                            name="head_track_status_id"
                            x-model="statusId"
                            @change="onStatusChange()"
                            required
                            class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                            <option value="">— Select status —</option>
                            @foreach($statuses as $status)
                                <option value="{{ $status->id }}" {{ old('head_track_status_id') == $status->id ? 'selected' : '' }}>
                                    {{ $status->title }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Time Start --}}
                    <div class="lg:col-span-3">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="time_start" class="block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                Time Start <span x-show="isOfficialBusiness" x-cloak class="text-red-500">*</span>
                            </label>
                            <button type="button" @click="setNow()"
                                class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                Now
                            </button>
                        </div>
                        <input
                            type="time"
                            id="time_start"
                            name="time_start"
                            x-model="timeStart"
                            :required="isOfficialBusiness"
                            class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                    </div>

                    {{-- Time End --}}
                    <div class="lg:col-span-3">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="time_end" class="block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
                                Time End <span x-show="isOfficialBusiness" x-cloak class="font-normal normal-case text-gray-400">(Optional)</span>
                            </label>
                            <button type="button" x-show="timeStart" x-cloak @click="addOneHour()"
                                class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">
                                +1 hr
                            </button>
                        </div>
                        <input
                            type="time"
                            id="time_end"
                            name="time_end"
                            x-model="timeEnd"
                            :min="timeStart || null"
                            class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                    </div>

                    {{-- Submit --}}
                    <div class="lg:col-span-2">
                        <button
                            type="submit"
                            :disabled="submitting || hasTimeError || hasDateRangeError"
                            class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition"
                        >
                            <i class="material-icons text-lg">add</i>
                            <span x-text="submitting ? 'Adding...' : 'Add Log'">Add Log</span>
                        </button>
                    </div>
                </div>

                {{-- Start & End Date Row (shown automatically when On Leave; hidden for Official Business) --}}
                <div
                    x-show="!isOfficialBusiness && (isOnLeave || startDate || endDate)"
                    x-cloak
                    x-transition
                    class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl border border-amber-200/90 dark:border-amber-500/30 bg-amber-50/40 dark:bg-amber-950/15 p-4"
                >
                    <div>
                        <label for="log_start_date" class="block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                            Start Date <span x-show="isOnLeave" class="text-red-500">*</span>
                        </label>
                        <input
                            type="date"
                            id="log_start_date"
                            name="start_date"
                            x-model="startDate"
                            :required="isOnLeave"
                            :disabled="isOfficialBusiness"
                            class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                    </div>
                    <div>
                        <label for="log_end_date" class="block text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300 mb-1.5">
                            End Date <span x-show="isOnLeave" class="text-red-500">*</span>
                        </label>
                        <input
                            type="date"
                            id="log_end_date"
                            name="end_date"
                            x-model="endDate"
                            :min="startDate || null"
                            :required="isOnLeave"
                            :disabled="isOfficialBusiness"
                            class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3.5 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                    </div>
                </div>

                <p x-show="hasDateRangeError" x-cloak class="mt-2.5 text-xs font-medium text-red-600 dark:text-red-400 flex items-center gap-1">
                    <i class="material-icons text-sm">warning_amber</i>
                    End Date must be on or after Start Date.
                </p>

                <p x-show="hasTimeError" x-cloak class="mt-2.5 text-xs font-medium text-amber-600 dark:text-amber-400 flex items-center gap-1">
                    <i class="material-icons text-sm">warning_amber</i>
                    Time End must be later than Time Start.
                </p>
            </form>
        </div>
    </div>

    {{-- Log Entries Card --}}
    <div
        x-data="{ tab: 'all' }"
        class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden"
    >
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">
                    <i class="material-icons text-lg">history</i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">
                        Availability Logs
                        <span class="ml-1.5 text-xs font-medium text-gray-400 dark:text-slate-500">({{ $totalLogs }} total)</span>
                    </h2>
                </div>
            </div>

            @if($totalLogs > 0)
                <div class="inline-flex items-center rounded-xl bg-gray-100 dark:bg-slate-900/70 p-1 text-xs font-semibold">
                    <button type="button" @click="tab = 'all'"
                        :class="tab === 'all' ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                        class="px-3 py-1.5 rounded-lg transition">
                        All ({{ $totalLogs }})
                    </button>
                    <button type="button" @click="tab = 'active'"
                        :class="tab === 'active' ? 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                        class="px-3 py-1.5 rounded-lg transition">
                        Active ({{ $activeLogs->count() }})
                    </button>
                    <button type="button" @click="tab = 'cancelled'"
                        :class="tab === 'cancelled' ? 'bg-white dark:bg-slate-700 text-red-600 dark:text-red-400 shadow-sm' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200'"
                        class="px-3 py-1.5 rounded-lg transition">
                        Cancelled ({{ $cancelledLogs->count() }})
                    </button>
                </div>
            @endif
        </div>

        @if($totalLogs > 0)
            <div class="divide-y divide-gray-100 dark:divide-slate-700/70">
                @foreach($headtrack->logs as $log)
                    @php
                        $startFormatted = $log->time_start ? \Carbon\Carbon::parse($log->time_start)->format('g:i A') : null;
                        $endFormatted   = $log->time_end ? \Carbon\Carbon::parse($log->time_end)->format('g:i A') : null;
                        $durationLabel  = null;
                        if ($log->time_start && $log->time_end) {
                            $diffMins = \Carbon\Carbon::parse($log->time_start)->diffInMinutes(\Carbon\Carbon::parse($log->time_end), false);
                            if ($diffMins > 0) {
                                $hrs = intdiv($diffMins, 60);
                                $mins = $diffMins % 60;
                                $durationLabel = trim(($hrs ? $hrs . 'h ' : '') . ($mins ? $mins . 'm' : ''));
                            }
                        }
                    @endphp
                    <div
                        x-show="tab === 'all' || (tab === 'active' && {{ $log->is_cancel ? 'false' : 'true' }}) || (tab === 'cancelled' && {{ $log->is_cancel ? 'true' : 'false' }})"
                        class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-gray-50/70 dark:hover:bg-slate-700/30 transition {{ $log->is_cancel ? 'opacity-65 bg-gray-50/40 dark:bg-slate-900/20' : '' }}"
                    >
                        <div class="flex items-start sm:items-center gap-4 min-w-0">
                            {{-- Timeline Dot --}}
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $log->is_cancel ? 'bg-red-50 text-red-500 dark:bg-red-500/15 dark:text-red-400' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400' }}">
                                <i class="material-icons text-xl">{{ $log->is_cancel ? 'event_busy' : 'schedule' }}</i>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-gray-900 dark:text-white {{ $log->is_cancel ? 'line-through text-gray-500 dark:text-gray-400' : '' }}">
                                        {{ $log->status->title ?? '—' }}
                                    </span>
                                    @if($log->is_cancel)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300">
                                            Cancelled
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            Active
                                        </span>
                                    @endif
                                    <span class="text-xs text-gray-400 dark:text-slate-500">#{{ $log->id }}</span>
                                </div>

                                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                    @if($log->start_date || $log->end_date)
                                        @php
                                            $daysCount = ($log->start_date && $log->end_date)
                                                ? ($log->start_date->diffInDays($log->end_date) + 1)
                                                : null;
                                        @endphp
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300 font-medium">
                                            <i class="material-icons text-sm">date_range</i>
                                            <span>
                                                {{ $log->start_date?->format('M d, Y') ?? '—' }}
                                                @if($log->end_date && (!$log->start_date || !$log->start_date->isSameDay($log->end_date)))
                                                    &ndash; {{ $log->end_date->format('M d, Y') }}
                                                @endif
                                                @if($daysCount)
                                                    ({{ $daysCount }} {{ $daysCount === 1 ? 'day' : 'days' }})
                                                @endif
                                            </span>
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center gap-1">
                                        <i class="material-icons text-sm text-gray-400">access_time</i>
                                        @if($startFormatted || $endFormatted)
                                            <span>{{ $startFormatted ?? '—' }} &ndash; {{ $endFormatted ?? '—' }}</span>
                                        @else
                                            <span class="italic">No time specified</span>
                                        @endif
                                    </span>
                                    @if($durationLabel)
                                        <span class="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 font-medium">
                                            {{ $durationLabel }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Row Actions --}}
                        <div class="flex items-center justify-end gap-2 shrink-0">
                            @if(!$log->is_cancel)
                                <form
                                    action="{{ route('headtrack.logs.cancel', [$headtrack, $log]) }}"
                                    method="POST"
                                    class="inline"
                                    @submit.prevent="$dispatch('open-confirm', {
                                        form: $el,
                                        title: 'Cancel Log Entry?',
                                        message: @js('Mark this ' . ($log->status->title ?? 'status') . ' log entry (#' . $log->id . ') as cancelled?'),
                                        confirmText: 'Mark Cancelled',
                                        variant: 'warning'
                                    })"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            title="Cancel log entry"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-500/15 hover:bg-amber-100 dark:hover:bg-amber-500/25 transition">
                                        <i class="material-icons text-base">cancel</i>
                                        <span>Cancel</span>
                                    </button>
                                </form>
                            @endif

                            <form
                                action="{{ route('headtrack.logs.destroy', [$headtrack, $log]) }}"
                                method="POST"
                                class="inline"
                                @submit.prevent="$dispatch('open-confirm', {
                                    form: $el,
                                    title: 'Delete Log Entry?',
                                    message: @js('Permanently delete log entry #' . $log->id . ' (' . ($log->status->title ?? 'status') . ')?'),
                                    confirmText: 'Delete Log',
                                    variant: 'danger'
                                })"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        title="Delete log entry"
                                        class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/15 transition">
                                    <i class="material-icons text-lg">delete_outline</i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach

                <div x-show="tab === 'active' && {{ $activeLogs->count() }} === 0" x-cloak class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    No active log entries.
                </div>
                <div x-show="tab === 'cancelled' && {{ $cancelledLogs->count() }} === 0" x-cloak class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                    No cancelled log entries.
                </div>
            </div>
        @else
            <div class="text-center py-14 px-6">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 dark:bg-slate-700/60 text-gray-400 dark:text-slate-500 mb-3">
                    <i class="material-icons text-3xl">inbox</i>
                </div>
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">No log entries yet</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Use the form above to record the first availability status.</p>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    function addLogForm({ leaveStatusIds, officialBusinessStatusIds, statusId, startDate, endDate, defaultDate, timeStart, timeEnd }) {
        return {
            leaveStatusIds: leaveStatusIds || [],
            officialBusinessStatusIds: officialBusinessStatusIds || [],
            statusId: statusId || '',
            startDate: startDate || '',
            endDate: endDate || '',
            defaultDate: defaultDate || '',
            timeStart: timeStart || '',
            timeEnd: timeEnd || '',
            submitting: false,

            get isOnLeave() {
                return this.leaveStatusIds.includes(String(this.statusId));
            },

            get isOfficialBusiness() {
                return this.officialBusinessStatusIds.includes(String(this.statusId));
            },

            get hasDateRangeError() {
                return !this.isOfficialBusiness && Boolean(this.startDate && this.endDate && this.endDate < this.startDate);
            },

            get hasTimeError() {
                return Boolean(this.timeStart && this.timeEnd && this.timeEnd <= this.timeStart);
            },

            onStatusChange() {
                if (this.isOnLeave && !this.startDate) {
                    this.startDate = this.defaultDate;
                } else if (this.isOfficialBusiness) {
                    this.startDate = '';
                    this.endDate = '';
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
        };
    }
</script>
@endpush
