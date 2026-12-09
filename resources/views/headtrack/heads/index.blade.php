@extends('headtrack._layout')

@php
    $pageTitles = [
        'department' => ['Department Heads', 'Manage department heads and manually designate an Officer in Charge when on leave.'],
        'division'   => ['Division Heads', 'Manage division heads and manually designate an Officer in Charge when on leave.'],
        'oic'        => ['Officers in Charge (OIC)', 'Manually designated Officers in Charge covering departments or divisions while heads are on leave.'],
        'all'        => ['All Heads & Officers in Charge', 'Directory of all department heads, division heads, and manually assigned OICs.'],
    ];
    [$heading, $subheading] = $pageTitles[$type] ?? $pageTitles['department'];
    $hasFilters = request()->filled('search') || request()->filled('department_id') || request()->filled('division_id') || request()->filled('status');
    $defaultPosition = match ($type) {
        'division' => \App\Models\HeadList::POSITION_DIVISION_HEAD,
        'oic'      => \App\Models\HeadList::POSITION_OIC,
        default    => \App\Models\HeadList::POSITION_DEPARTMENT_HEAD,
    };
    $exportParams = array_filter([
        'type'          => $type,
        'search'        => request('search'),
        'department_id' => request('department_id'),
        'division_id'   => request('division_id'),
        'status'        => request('status'),
    ], fn ($v) => $v !== null && $v !== '');
@endphp

@section('title', $heading)

@push('styles')
<style>
    /* Native modal dialog scroll containment & backdrop */
    dialog.ht-dialog:modal {
        overscroll-behavior: contain;
    }
    dialog.ht-dialog::backdrop {
        overflow: hidden;
        overscroll-behavior: contain;
        background-color: rgb(15 23 42 / 0.55);
        backdrop-filter: blur(4px);
    }

    /* Responsive table container query & sticky headers */
    .ht-heads-wrapper {
        overflow: auto;
        max-inline-size: 100%;
        max-block-size: min(640px, 75vh);
        container-type: inline-size;
    }
    .ht-heads-table {
        border-collapse: separate;
        border-spacing: 0;
        --label-2: "Position";
        --label-3: "Department / Division";
        --label-4: "Place of Assignment";
        --label-5: "Status";
        --label-6: "Actions";
    }
    .ht-heads-table thead {
        position: sticky;
        inset-block-start: 0;
        z-index: 2;
    }

    @container (width < 768px) {
        .ht-heads-table,
        .ht-heads-table thead,
        .ht-heads-table tbody,
        .ht-heads-table tr,
        .ht-heads-table th,
        .ht-heads-table td {
            display: block;
        }
        .ht-heads-table thead {
            display: none;
        }
        .ht-heads-table tbody {
            padding: 0.75rem;
        }
        .ht-heads-table tbody tr.ht-head-row {
            margin-block-end: 0.875rem;
            border-radius: 0.75rem;
            border: 1px solid rgb(229 231 235);
            overflow: hidden;
        }
        .dark .ht-heads-table tbody tr.ht-head-row {
            border-color: rgb(51 65 85);
        }
        .ht-heads-table tbody tr.ht-head-row:last-child {
            margin-block-end: 0;
        }
        .ht-heads-table tbody th.ht-head-row-header {
            position: sticky;
            inset-block-start: 0;
            z-index: 1;
            text-align: left;
            border-bottom: 1px solid rgb(229 231 235);
        }
        .dark .ht-heads-table tbody th.ht-head-row-header {
            border-bottom-color: rgb(51 65 85);
        }
        .ht-heads-table tbody tr.ht-head-row td {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.625rem 1rem;
        }
        .ht-heads-table tbody tr.ht-head-row td::before {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: rgb(107 114 128);
            flex-shrink: 0;
        }
        .dark .ht-heads-table tbody tr.ht-head-row td::before {
            color: rgb(148 163 184);
        }
        .ht-heads-table tbody tr.ht-head-row td:nth-child(2)::before { content: var(--label-2); }
        .ht-heads-table tbody tr.ht-head-row td:nth-child(3)::before { content: var(--label-3); }
        .ht-heads-table tbody tr.ht-head-row td:nth-child(4)::before { content: var(--label-4); }
        .ht-heads-table tbody tr.ht-head-row td:nth-child(5)::before { content: var(--label-5); }
        .ht-heads-table tbody tr.ht-head-row td:nth-child(6)::before { content: var(--label-6); }
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div>
            <div class="flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">
                <a href="{{ route('headtrack.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Dashboard</a>
                <i class="material-icons text-sm" aria-hidden="true">chevron_right</i>
                <span>Administration</span>
                <i class="material-icons text-sm" aria-hidden="true">chevron_right</i>
                <span class="text-gray-800 dark:text-gray-200 font-semibold">{{ $heading }}</span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                {{ $heading }}
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ $subheading }}
            </p>
        </div>

        {{-- Primary Manual Actions --}}
        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Export Dropdown (Alpine.js) --}}
            <div x-data="{ open: false }" @keydown.escape.stop="open = false" class="relative">
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-haspopup="menu"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 px-3.5 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-sm transition"
                >
                    <i class="material-icons text-lg text-emerald-600 dark:text-emerald-400" aria-hidden="true">download</i>
                    <span>Export</span>
                    <i class="material-icons text-base text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" aria-hidden="true">expand_more</i>
                </button>

                <div
                    x-show="open"
                    x-cloak
                    @click.outside="open = false"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    role="menu"
                    class="absolute right-0 mt-2 w-64 rounded-xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 shadow-xl py-1.5 z-30 origin-top-right"
                >
                    <div class="px-3.5 py-1.5 text-[11px] font-semibold text-blue-700 dark:text-blue-300 bg-blue-50/70 dark:bg-blue-950/40 border-b border-gray-100 dark:border-slate-700/80">
                        Scope: {{ $heading }}{{ $hasFilters ? ' (filtered)' : '' }}
                    </div>

                    <a
                        href="{{ route('headtrack.heads.export', array_merge($exportParams, ['format' => 'xlsx'])) }}"
                        role="menuitem"
                        @click="open = false"
                        class="flex items-center gap-3 px-3.5 py-2.5 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-700/70 transition"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 shrink-0">
                            <i class="material-icons text-base" aria-hidden="true">table_view</i>
                        </span>
                        <div>
                            <div class="font-semibold">Export as Excel</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">.xlsx spreadsheet</div>
                        </div>
                    </a>

                    <a
                        href="{{ route('headtrack.heads.export', array_merge($exportParams, ['format' => 'csv'])) }}"
                        role="menuitem"
                        @click="open = false"
                        class="flex items-center gap-3 px-3.5 py-2.5 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-700/70 transition"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 shrink-0">
                            <i class="material-icons text-base" aria-hidden="true">description</i>
                        </span>
                        <div>
                            <div class="font-semibold">Export as CSV</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">Re-importable .csv file</div>
                        </div>
                    </a>

                    @if($type !== 'all')
                        <div class="my-1 border-t border-gray-100 dark:border-slate-700/80"></div>
                        <a
                            href="{{ route('headtrack.heads.export', ['type' => 'all', 'format' => 'xlsx']) }}"
                            role="menuitem"
                            @click="open = false"
                            class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700/70 transition"
                        >
                            <i class="material-icons text-sm text-gray-400" aria-hidden="true">layers</i>
                            <span>Export All Heads &amp; OICs (.xlsx)</span>
                        </a>
                    @endif

                    <div class="my-1 border-t border-gray-100 dark:border-slate-700/80"></div>
                    <a
                        href="{{ route('headtrack.heads.template', ['type' => $type]) }}"
                        role="menuitem"
                        @click="open = false"
                        class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700/70 transition"
                    >
                        <i class="material-icons text-sm text-gray-400" aria-hidden="true">file_download</i>
                        <span>Download Import Template (.csv)</span>
                    </a>
                </div>
            </div>

            {{-- Import Button --}}
            <button
                type="button"
                id="open-import-heads-modal"
                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-gray-50 dark:hover:bg-slate-700 px-3.5 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 shadow-sm transition"
            >
                <i class="material-icons text-lg text-indigo-600 dark:text-indigo-400" aria-hidden="true">upload_file</i>
                <span>Import</span>
            </button>

            <button
                type="button"
                id="open-add-oic-modal"
                class="inline-flex items-center gap-2 rounded-xl border border-amber-300 dark:border-amber-500/40 bg-amber-50 dark:bg-amber-500/15 hover:bg-amber-100 dark:hover:bg-amber-500/25 px-4 py-2.5 text-sm font-semibold text-amber-800 dark:text-amber-300 shadow-sm transition"
            >
                <i class="material-icons text-lg" aria-hidden="true">supervisor_account</i>
                <span>Add Officer in Charge</span>
            </button>

            <button
                type="button"
                id="open-add-head-modal"
                data-default-position="{{ $defaultPosition }}"
                class="inline-flex items-center gap-2 rounded-xl bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition"
            >
                <i class="material-icons text-lg" aria-hidden="true">person_add</i>
                <span>{{ $type === 'division' ? 'Add Division Head' : ($type === 'oic' ? 'Add Head / OIC' : 'Add Department Head') }}</span>
            </button>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div x-data="{ show: true }" x-show="show" role="alert" class="rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-950/40 px-4 py-3.5 text-sm text-red-700 dark:text-red-300 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="font-semibold">Please fix the following errors:</p>
                    <ul class="mt-1 list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" @click="show = false" aria-label="Dismiss validation errors" class="p-1 rounded-lg hover:bg-red-100/70 dark:hover:bg-red-900/40">
                    <i class="material-icons text-base" aria-hidden="true">close</i>
                </button>
            </div>
        </div>
    @endif

    {{-- Row-level Import Warnings --}}
    @if(session('import_errors') && count(session('import_errors')) > 0)
        <div x-data="{ show: true, expanded: false }" x-show="show" role="alert" class="rounded-xl border border-amber-200 dark:border-amber-700/60 bg-amber-50 dark:bg-amber-950/40 px-4 py-3.5 text-amber-900 dark:text-amber-200 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <i class="material-icons text-lg text-amber-500 shrink-0" aria-hidden="true">warning_amber</i>
                        <p class="text-sm font-semibold">
                            {{ count(session('import_errors')) }} {{ count(session('import_errors')) === 1 ? 'row could' : 'rows could' }} not be imported
                        </p>
                        @if(count(session('import_errors')) > 5)
                            <button type="button" @click="expanded = !expanded" class="text-xs font-semibold underline text-amber-700 dark:text-amber-300 ml-2">
                                <span x-text="expanded ? 'Show fewer' : 'Show all'"></span>
                            </button>
                        @endif
                    </div>
                    <ul class="mt-2 list-disc list-inside text-xs space-y-1 max-h-48 overflow-y-auto ht-scroll">
                        @foreach(session('import_errors') as $idx => $importError)
                            <li @if($idx >= 5) x-show="expanded" x-cloak @endif>{{ $importError }}</li>
                        @endforeach
                    </ul>
                </div>
                <button type="button" @click="show = false" aria-label="Dismiss import warnings" class="p-1 rounded-lg text-amber-700/70 hover:text-amber-900 dark:text-amber-300/70">
                    <i class="material-icons text-base" aria-hidden="true">close</i>
                </button>
            </div>
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <a href="{{ route('headtrack.heads.index', ['type' => 'department']) }}"
           class="rounded-2xl bg-white dark:bg-slate-800 border {{ $type === 'department' ? 'border-blue-400 dark:border-blue-500 ring-2 ring-blue-500/15' : 'border-gray-200/80 dark:border-slate-700/80 hover:border-blue-300 dark:hover:border-slate-600' }} p-4 shadow-sm flex items-center gap-3.5 transition">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400">
                <i class="material-icons text-2xl" aria-hidden="true">corporate_fare</i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Department Heads</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['department_heads']) }}</p>
            </div>
        </a>

        <a href="{{ route('headtrack.heads.index', ['type' => 'division']) }}"
           class="rounded-2xl bg-white dark:bg-slate-800 border {{ $type === 'division' ? 'border-indigo-400 dark:border-indigo-500 ring-2 ring-indigo-500/15' : 'border-gray-200/80 dark:border-slate-700/80 hover:border-indigo-300 dark:hover:border-slate-600' }} p-4 shadow-sm flex items-center gap-3.5 transition">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">
                <i class="material-icons text-2xl" aria-hidden="true">groups</i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Division Heads</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['division_heads']) }}</p>
            </div>
        </a>

        <a href="{{ route('headtrack.heads.index', ['type' => 'all', 'status' => 'On Leave']) }}"
           class="rounded-2xl bg-white dark:bg-slate-800 border {{ request('status') === 'On Leave' ? 'border-amber-400 dark:border-amber-500 ring-2 ring-amber-500/15' : 'border-gray-200/80 dark:border-slate-700/80 hover:border-amber-300 dark:hover:border-slate-600' }} p-4 shadow-sm flex items-center gap-3.5 transition">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400">
                <i class="material-icons text-2xl" aria-hidden="true">event_busy</i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Currently On Leave</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['on_leave']) }}</p>
            </div>
        </a>

        <a href="{{ route('headtrack.heads.index', ['type' => 'oic']) }}"
           class="rounded-2xl bg-white dark:bg-slate-800 border {{ $type === 'oic' ? 'border-purple-400 dark:border-purple-500 ring-2 ring-purple-500/15' : 'border-gray-200/80 dark:border-slate-700/80 hover:border-purple-300 dark:hover:border-slate-600' }} p-4 shadow-sm flex items-center gap-3.5 transition">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400">
                <i class="material-icons text-2xl" aria-hidden="true">supervisor_account</i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">Active OICs</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['active_oics']) }}</p>
            </div>
        </a>
    </div>

    {{-- Tabs & Filters Card --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden">
        {{-- Segmented Navigation Tabs --}}
        <div class="px-4 sm:px-6 pt-4 border-b border-gray-100 dark:border-slate-700/80 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1 overflow-x-auto ht-scroll -mb-px">
                @php
                    $tabs = [
                        'department' => ['label' => 'Department Heads', 'count' => $stats['department_heads'], 'icon' => 'corporate_fare'],
                        'division'   => ['label' => 'Division Heads', 'count' => $stats['division_heads'], 'icon' => 'groups'],
                        'oic'        => ['label' => 'Officers in Charge', 'count' => $stats['all_oics'], 'icon' => 'supervisor_account'],
                        'all'        => ['label' => 'All', 'count' => $stats['total'], 'icon' => 'list'],
                    ];
                @endphp
                @foreach($tabs as $tabKey => $tabInfo)
                    @php $activeTab = $type === $tabKey; @endphp
                    <a
                        href="{{ route('headtrack.heads.index', ['type' => $tabKey]) }}"
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 text-xs sm:text-sm font-semibold border-b-2 whitespace-nowrap transition {{ $activeTab
                            ? 'border-blue-600 dark:border-blue-400 text-blue-600 dark:text-blue-400'
                            : 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 hover:border-gray-300 dark:hover:border-slate-600' }}"
                    >
                        <i class="material-icons text-base" aria-hidden="true">{{ $tabInfo['icon'] }}</i>
                        <span>{{ $tabInfo['label'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] {{ $activeTab ? 'bg-blue-50 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300' : 'bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300' }}">
                            {{ $tabInfo['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Filter Form --}}
        <form method="GET" action="{{ route('headtrack.heads.index') }}" class="p-4 sm:px-6 bg-gray-50/50 dark:bg-slate-800/80 border-b border-gray-100 dark:border-slate-700/80 grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
            <input type="hidden" name="type" value="{{ $type }}">

            <div class="md:col-span-4 relative">
                <label for="heads-search" class="sr-only">Search heads</label>
                <i class="material-icons text-lg text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</i>
                <input
                    type="search"
                    id="heads-search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search name, emp #, department, assignment..."
                    class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-900/70 pl-10 pr-3 py-2 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
            </div>

            <div class="md:col-span-3">
                <label for="heads-filter-department" class="sr-only">Filter by department</label>
                <select
                    id="heads-filter-department"
                    name="department_id"
                    onchange="this.form.submit()"
                    class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected((string) request('department_id') === (string) $dept->id)>
                            {{ $dept->acronym ? "{$dept->acronym} — {$dept->title}" : $dept->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="heads-filter-division" class="sr-only">Filter by division</label>
                <select
                    id="heads-filter-division"
                    name="division_id"
                    onchange="this.form.submit()"
                    class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
                    <option value="">All Divisions</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" @selected((string) request('division_id') === (string) $div->id)>
                            {{ $div->acronym ? "{$div->acronym} — {$div->title}" : $div->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="heads-filter-status" class="sr-only">Filter by status</label>
                <select
                    id="heads-filter-status"
                    name="status"
                    onchange="this.form.submit()"
                    class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-3 py-2 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
                    <option value="">All Statuses</option>
                    @foreach(\App\Models\HeadList::STATUSES as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-1 flex items-center gap-1.5">
                <button type="submit" class="flex-1 rounded-xl bg-gray-900 dark:bg-blue-600 hover:bg-gray-800 dark:hover:bg-blue-700 px-3 py-2 text-xs font-semibold text-white transition">
                    Go
                </button>
                @if($hasFilters)
                    <a href="{{ route('headtrack.heads.index', ['type' => $type]) }}" title="Clear filters" aria-label="Clear filters"
                       class="inline-flex items-center justify-center rounded-xl border border-gray-300 dark:border-slate-600 p-2 text-gray-500 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 transition">
                        <i class="material-icons text-base" aria-hidden="true">restart_alt</i>
                    </a>
                @endif
            </div>
        </form>

        {{-- Responsive Head List Table --}}
        <div tabindex="0" role="region" aria-labelledby="head-list-caption" class="ht-heads-wrapper ht-scroll">
            <table class="ht-heads-table w-full text-sm text-left">
                <caption id="head-list-caption" class="sr-only">{{ $heading }} directory</caption>
                <thead class="bg-gray-50/90 dark:bg-slate-700/60 border-b border-gray-200/80 dark:border-slate-700 text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-semibold border-b border-gray-200/80 dark:border-slate-700">Employee</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold border-b border-gray-200/80 dark:border-slate-700">Position</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold border-b border-gray-200/80 dark:border-slate-700">Department / Division</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold border-b border-gray-200/80 dark:border-slate-700">Place of Assignment</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold border-b border-gray-200/80 dark:border-slate-700">Status</th>
                        <th scope="col" class="px-5 py-3.5 font-semibold text-right border-b border-gray-200/80 dark:border-slate-700">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-700/70 bg-white dark:bg-slate-800">
                    @forelse($heads as $head)
                        @php
                            $empName = $head->display_name;
                            $initials = collect(explode(' ', trim($empName)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                                ->implode('') ?: '?';

                            $isOic = $head->isOic();
                            $isOnLeave = $head->status === \App\Models\HeadList::STATUS_ON_LEAVE;
                            $scopeKey = $head->division_id ? 'div:' . $head->division_id : 'dept:' . $head->department_id;
                            $coveringOics = !$isOic ? ($activeOicsByScope[$scopeKey] ?? []) : [];

                            $posBadge = match ($head->position) {
                                \App\Models\HeadList::POSITION_DEPARTMENT_HEAD => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300 ring-blue-600/20',
                                \App\Models\HeadList::POSITION_DIVISION_HEAD   => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 ring-indigo-600/20',
                                default                                        => 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300 ring-purple-600/20',
                            };

                            $statusSelectClasses = match ($head->status) {
                                \App\Models\HeadList::STATUS_ACTIVE   => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:border-emerald-700/60',
                                \App\Models\HeadList::STATUS_ON_LEAVE => 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-900/30 dark:text-amber-300 dark:border-amber-700/60',
                                default                               => 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-slate-700 dark:text-gray-300 dark:border-slate-600',
                            };
                        @endphp
                        <tr class="ht-head-row {{ $isOnLeave ? 'bg-amber-50/40 dark:bg-amber-950/15' : '' }} hover:bg-blue-50/30 dark:hover:bg-slate-700/30 transition-colors">
                            <th scope="row" class="ht-head-row-header px-5 py-4 text-left font-normal bg-white dark:bg-slate-800">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $isOic ? 'bg-gradient-to-br from-purple-600 to-indigo-600' : 'bg-gradient-to-br from-blue-600 to-indigo-600' }} text-xs font-bold text-white shadow-sm" aria-hidden="true">
                                        {{ $initials }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-semibold text-gray-900 dark:text-white truncate">{{ $empName }}</div>
                                        <div class="text-xs font-mono text-gray-500 dark:text-gray-400">{{ $head->employee_number }}</div>
                                    </div>
                                </div>
                            </th>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex flex-col items-end md:items-start gap-1">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset {{ $posBadge }}">
                                        {{ $head->position }}
                                    </span>
                                    @if($isOnLeave && count($coveringOics) > 0)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-purple-700 dark:text-purple-300">
                                            <i class="material-icons text-xs" aria-hidden="true">supervisor_account</i>
                                            OIC: {{ $coveringOics[0]->display_name }}
                                            @if(count($coveringOics) > 1)
                                                (+{{ count($coveringOics) - 1 }})
                                            @endif
                                        </span>
                                    @elseif($isOnLeave && !$isOic)
                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                            <i class="material-icons text-xs" aria-hidden="true">info_outline</i>
                                            No active OIC assigned
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <div class="text-right md:text-left">
                                    <div class="font-medium text-gray-900 dark:text-gray-100">
                                        {{ $head->department?->acronym ?? $head->department?->title ?? '—' }}
                                    </div>
                                    @if($head->department?->title && $head->department?->acronym)
                                        <div class="text-xs text-gray-500 dark:text-gray-400 max-w-xs truncate" title="{{ $head->department->title }}">
                                            {{ $head->department->title }}
                                        </div>
                                    @endif
                                    @if($head->division)
                                        <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                                            <i class="material-icons text-xs" aria-hidden="true">subdirectory_arrow_right</i>
                                            {{ $head->division->acronym ? "{$head->division->acronym} — {$head->division->title}" : $head->division->title }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-4 text-gray-600 dark:text-gray-300">
                                {{ $head->place_of_assignment ?: '—' }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <form action="{{ route('headtrack.heads.status', $head) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="return_type" value="{{ $type }}">
                                    <label for="status-head-{{ $head->id }}" class="sr-only">Update status for {{ $empName }}</label>
                                    <select
                                        id="status-head-{{ $head->id }}"
                                        name="status"
                                        onchange="this.form.submit()"
                                        class="rounded-full border px-2.5 py-1 text-xs font-semibold outline-none cursor-pointer transition {{ $statusSelectClasses }}"
                                    >
                                        @foreach(\App\Models\HeadList::STATUSES as $st)
                                            <option value="{{ $st }}" @selected($head->status === $st)>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>

                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if(!$isOic)
                                        <button
                                            type="button"
                                            class="js-assign-oic inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $isOnLeave
                                                ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm'
                                                : 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-500/25' }}"
                                            title="Manually assign an Officer in Charge for this {{ $head->division_id ? 'division' : 'department' }}"
                                            data-department-id="{{ $head->department_id }}"
                                            data-division-id="{{ $head->division_id ?? '' }}"
                                            data-place-of-assignment="{{ $head->place_of_assignment ?? '' }}"
                                            data-covering-label="{{ $empName }} ({{ $head->division ? $head->division->title : ($head->department?->title ?? 'Department') }})"
                                        >
                                            <i class="material-icons text-sm" aria-hidden="true">supervisor_account</i>
                                            <span>Assign OIC</span>
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        class="js-edit-head inline-flex items-center justify-center h-8 w-8 rounded-lg text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-500/15 transition"
                                        title="Edit record"
                                        aria-label="Edit {{ $empName }}"
                                        data-update-url="{{ route('headtrack.heads.update', $head) }}"
                                        data-employee-number="{{ $head->employee_number }}"
                                        data-employee-label="{{ $empName }} ({{ $head->employee_number }})"
                                        data-department-id="{{ $head->department_id }}"
                                        data-division-id="{{ $head->division_id ?? '' }}"
                                        data-place-of-assignment="{{ $head->place_of_assignment ?? '' }}"
                                        data-status="{{ $head->status }}"
                                        data-position="{{ $head->position }}"
                                    >
                                        <i class="material-icons text-lg" aria-hidden="true">edit</i>
                                    </button>

                                    <form
                                        action="{{ route('headtrack.heads.destroy', $head) }}"
                                        method="POST"
                                        class="inline"
                                        @submit.prevent="$dispatch('open-confirm', {
                                            form: $el,
                                            title: 'Remove Record?',
                                            message: @js('Are you sure you want to remove ' . strtoupper($empName) . ' (' . strtoupper($head->position) . ') from the head list?'),
                                            confirmText: 'Remove',
                                            variant: 'danger'
                                        })"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="return_type" value="{{ $type }}">
                                        <button
                                            type="submit"
                                            title="Remove record"
                                            aria-label="Remove {{ $empName }}"
                                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/15 transition"
                                        >
                                            <i class="material-icons text-lg" aria-hidden="true">delete_outline</i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <div class="max-w-sm mx-auto">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 dark:bg-slate-700/60 text-gray-400 dark:text-slate-500 mb-3">
                                        <i class="material-icons text-3xl" aria-hidden="true">{{ $type === 'oic' ? 'supervisor_account' : ($type === 'division' ? 'groups' : 'corporate_fare') }}</i>
                                    </div>
                                    @if($hasFilters)
                                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">No matching records found</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Try adjusting your search or clearing the filters.</p>
                                        <a href="{{ route('headtrack.heads.index', ['type' => $type]) }}"
                                           class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-gray-900 dark:bg-slate-700 px-4 py-2 text-xs font-semibold text-white hover:bg-gray-800 transition">
                                            Clear Filters
                                        </a>
                                    @else
                                        <p class="text-sm font-semibold text-gray-800 dark:text-gray-200">No {{ strtolower($heading) }} added yet</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            {{ $type === 'oic' ? 'Manually assign an Officer in Charge whenever a department or division head is on leave.' : 'Add a head manually from the employee masterlist or import from CSV/Excel.' }}
                                        </p>
                                        <div class="mt-4 flex items-center justify-center gap-2">
                                            <button type="button" class="js-empty-add inline-flex items-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs font-semibold text-white transition">
                                                <i class="material-icons text-base" aria-hidden="true">person_add</i>
                                                <span>{{ $type === 'oic' ? 'Add Officer in Charge' : 'Add Head' }}</span>
                                            </button>
                                            <button type="button" class="js-trigger-import-heads inline-flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-slate-600 px-4 py-2 text-xs font-semibold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                                                <i class="material-icons text-base" aria-hidden="true">upload_file</i>
                                                <span>Import File</span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($heads->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/80 bg-gray-50/40 dark:bg-slate-800/60">
                {{ $heads->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Create / Manual Assign OIC Modal (Native <dialog>) --}}
<dialog
    id="create-head-modal"
    closedby="any"
    aria-labelledby="create-head-modal-title"
    class="ht-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-white dark:bg-slate-800 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-700 overflow-visible"
>
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-700">
        <div>
            <h1 id="create-head-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Add Head</h1>
            <p id="create-head-modal-subtitle" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Select an employee from the masterlist and configure their role.</p>
        </div>
        <button
            type="button"
            data-dialog-close="create-head-modal"
            aria-label="Close modal"
            class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-700 transition"
        >
            <i class="material-icons text-lg" aria-hidden="true">close</i>
        </button>
    </div>

    <form id="create-head-form" action="{{ route('headtrack.heads.store') }}" method="POST" class="p-5 space-y-4">
        @csrf
        <input type="hidden" name="return_type" value="{{ $type }}">

        {{-- Context Banner when Assigning OIC for an On-Leave Head --}}
        <div id="create-oic-context" class="hidden rounded-xl border border-amber-200 dark:border-amber-700/60 bg-amber-50 dark:bg-amber-950/40 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-200">
            <div class="flex items-center gap-2 font-semibold">
                <i class="material-icons text-sm" aria-hidden="true">supervisor_account</i>
                <span>Manual Officer in Charge Assignment</span>
            </div>
            <p id="create-oic-context-text" class="mt-0.5 text-amber-700 dark:text-amber-300"></p>
        </div>

        {{-- Employee Masterlist Search Combobox --}}
        <div data-emp-autocomplete-wrapper class="relative">
            <div class="flex items-center justify-between mb-1.5">
                <label for="create-emp-search" class="text-sm font-medium text-gray-700 dark:text-gray-200">
                    Employee <span class="text-red-500">*</span>
                </label>
                <span id="create-emp-badge" class="hidden items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                    <i class="material-icons text-sm" aria-hidden="true">check_circle</i>
                    Selected
                </span>
            </div>
            <input
                type="text"
                id="create-emp-search"
                placeholder="Search by employee name or number..."
                autocomplete="off"
                autofocus
                role="combobox"
                aria-autocomplete="list"
                aria-expanded="false"
                aria-controls="create-emp-dropdown"
                required
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
            <input type="hidden" name="employee_number" id="create-employee-number">
            <p id="create-emp-error" class="hidden mt-1 text-xs text-red-600 dark:text-red-400" role="alert">
                Please select an employee from the search suggestions.
            </p>
            <div
                id="create-emp-dropdown"
                role="listbox"
                class="hidden absolute left-0 right-0 mt-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-600 rounded-xl shadow-xl z-50 max-h-56 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-700/70"
            ></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="create-position" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Position <span class="text-red-500">*</span>
                </label>
                <select
                    id="create-position"
                    name="position"
                    required
                    class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
                    @foreach(\App\Models\HeadList::POSITIONS as $pos)
                        <option value="{{ $pos }}">{{ $pos }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="create-status" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Status <span class="text-red-500">*</span>
                </label>
                <select
                    id="create-status"
                    name="status"
                    required
                    class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
                    @foreach(\App\Models\HeadList::STATUSES as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="create-department-id" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                Department <span class="text-red-500">*</span>
            </label>
            <select
                id="create-department-id"
                name="department_id"
                required
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
                <option value="">Select department...</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}">
                        {{ $dept->acronym ? "{$dept->acronym} — {$dept->title}" : $dept->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div id="create-division-field">
            <label for="create-division-id" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                Division <span id="create-division-hint" class="text-xs font-normal text-gray-400">(Optional for Department Head / Department OIC)</span>
            </label>
            <select
                id="create-division-id"
                name="division_id"
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
                <option value="">None (Department-level)</option>
            </select>
        </div>

        <div>
            <label for="create-place" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                Place of Assignment
            </label>
            <input
                type="text"
                id="create-place"
                name="place_of_assignment"
                maxlength="255"
                placeholder="e.g. Main Office, Clark, BGC..."
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-700">
            <button
                type="button"
                data-dialog-close="create-head-modal"
                class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 transition"
            >
                Cancel
            </button>
            <button
                type="submit"
                id="create-head-submit"
                class="px-5 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition"
            >
                Save Record
            </button>
        </div>
    </form>
</dialog>

{{-- Edit Head Modal (Native <dialog>) --}}
<dialog
    id="edit-head-modal"
    closedby="any"
    aria-labelledby="edit-head-modal-title"
    class="ht-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-white dark:bg-slate-800 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-700 overflow-visible"
>
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-700">
        <div>
            <h1 id="edit-head-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Edit Head Record</h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Update employee, position, department/division, or status.</p>
        </div>
        <button
            type="button"
            data-dialog-close="edit-head-modal"
            aria-label="Close modal"
            class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-700 transition"
        >
            <i class="material-icons text-lg" aria-hidden="true">close</i>
        </button>
    </div>

    <form id="edit-head-form" method="POST" class="p-5 space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="return_type" value="{{ $type }}">

        <div data-emp-autocomplete-wrapper class="relative">
            <div class="flex items-center justify-between mb-1.5">
                <label for="edit-emp-search" class="text-sm font-medium text-gray-700 dark:text-gray-200">
                    Employee <span class="text-red-500">*</span>
                </label>
                <span id="edit-emp-badge" class="hidden items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                    <i class="material-icons text-sm" aria-hidden="true">check_circle</i>
                    Selected
                </span>
            </div>
            <input
                type="text"
                id="edit-emp-search"
                placeholder="Search by employee name or number..."
                autocomplete="off"
                autofocus
                role="combobox"
                aria-autocomplete="list"
                aria-expanded="false"
                aria-controls="edit-emp-dropdown"
                required
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
            <input type="hidden" name="employee_number" id="edit-employee-number">
            <p id="edit-emp-error" class="hidden mt-1 text-xs text-red-600 dark:text-red-400" role="alert">
                Please select an employee from the search suggestions.
            </p>
            <div
                id="edit-emp-dropdown"
                role="listbox"
                class="hidden absolute left-0 right-0 mt-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-600 rounded-xl shadow-xl z-50 max-h-56 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-700/70"
            ></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="edit-position" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Position <span class="text-red-500">*</span>
                </label>
                <select
                    id="edit-position"
                    name="position"
                    required
                    class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
                    @foreach(\App\Models\HeadList::POSITIONS as $pos)
                        <option value="{{ $pos }}">{{ $pos }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="edit-status" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Status <span class="text-red-500">*</span>
                </label>
                <select
                    id="edit-status"
                    name="status"
                    required
                    class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                >
                    @foreach(\App\Models\HeadList::STATUSES as $st)
                        <option value="{{ $st }}">{{ $st }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="edit-department-id" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                Department <span class="text-red-500">*</span>
            </label>
            <select
                id="edit-department-id"
                name="department_id"
                required
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
                <option value="">Select department...</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}">
                        {{ $dept->acronym ? "{$dept->acronym} — {$dept->title}" : $dept->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div id="edit-division-field">
            <label for="edit-division-id" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                Division <span id="edit-division-hint" class="text-xs font-normal text-gray-400">(Optional)</span>
            </label>
            <select
                id="edit-division-id"
                name="division_id"
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
                <option value="">None (Department-level)</option>
            </select>
        </div>

        <div>
            <label for="edit-place" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                Place of Assignment
            </label>
            <input
                type="text"
                id="edit-place"
                name="place_of_assignment"
                maxlength="255"
                placeholder="e.g. Main Office, Clark, BGC..."
                class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-gray-50 dark:bg-slate-900/70 px-3.5 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
            >
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-700">
            <button
                type="button"
                data-dialog-close="edit-head-modal"
                class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 transition"
            >
                Cancel
            </button>
            <button
                type="submit"
                class="px-5 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition"
            >
                Save Changes
            </button>
        </div>
    </form>
</dialog>
{{-- Import Head List Modal (Native <dialog>) --}}
<dialog
    id="import-heads-modal"
    closedby="any"
    aria-labelledby="import-heads-modal-title"
    class="ht-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-white dark:bg-slate-800 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-700"
>
    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-700">
        <div>
            <h1 id="import-heads-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Import {{ $heading }}</h1>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Bulk upload Department Heads, Division Heads, or OICs from CSV or Excel.</p>
        </div>
        <button
            type="button"
            data-dialog-close="import-heads-modal"
            aria-label="Close modal"
            class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-700 transition"
        >
            <i class="material-icons text-lg" aria-hidden="true">close</i>
        </button>
    </div>

    <form id="import-heads-form" action="{{ route('headtrack.heads.import') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
        @csrf
        <input type="hidden" name="return_type" value="{{ $type }}">

        <div>
            <label for="heads-import-file" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                Upload File <span class="text-gray-400 font-normal">(.xlsx, .xls, .csv — max 5 MB)</span>
            </label>
            <div
                id="heads-import-dropzone"
                class="relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 dark:border-slate-600 bg-gray-50/70 dark:bg-slate-900/40 hover:border-blue-500 dark:hover:border-blue-400 hover:bg-blue-50/40 dark:hover:bg-blue-950/20 px-6 py-7 text-center transition cursor-pointer"
            >
                <input
                    type="file"
                    id="heads-import-file"
                    name="file"
                    accept=".csv,.txt,.xlsx,.xls"
                    required
                    autofocus
                    class="sr-only"
                >
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 mb-3">
                    <i class="material-icons text-2xl" aria-hidden="true">cloud_upload</i>
                </div>
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">
                    Drop your spreadsheet here, or <span class="text-blue-600 dark:text-blue-400 underline">browse</span>
                </p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Accepts exported spreadsheets or the CSV template
                </p>
            </div>

            {{-- Selected File Preview --}}
            <div id="heads-import-preview" class="hidden mt-3 flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-blue-50/80 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/70">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="material-icons text-lg text-blue-600 dark:text-blue-400" aria-hidden="true">description</i>
                    <div class="min-w-0">
                        <p id="heads-import-filename" class="text-xs font-semibold text-gray-900 dark:text-white truncate"></p>
                        <p id="heads-import-filesize" class="text-[11px] text-gray-500 dark:text-gray-400"></p>
                    </div>
                </div>
                <button
                    type="button"
                    id="heads-import-clear"
                    aria-label="Remove selected file"
                    class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline shrink-0"
                >
                    Remove
                </button>
            </div>
        </div>

        <label class="flex items-start gap-2.5 text-sm text-gray-700 dark:text-gray-300 cursor-pointer select-none">
            <input
                type="checkbox"
                name="update_existing"
                value="1"
                class="mt-0.5 rounded border-gray-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500"
            >
            <span>
                <span class="font-medium text-gray-900 dark:text-white">Update existing matching records</span>
                <span class="block text-xs text-gray-500 dark:text-gray-400">When checked, existing rows matching the same employee, position, department, and division will update status and place of assignment instead of skipping.</span>
            </span>
        </label>

        {{-- Format Guide --}}
        <div class="rounded-xl bg-gray-50 dark:bg-slate-900/60 border border-gray-200 dark:border-slate-700 p-3.5 text-xs space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-gray-800 dark:text-gray-200">Expected Columns</span>
                <a
                    href="{{ route('headtrack.heads.template', ['type' => $type]) }}"
                    class="inline-flex items-center gap-1 font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                >
                    <i class="material-icons text-sm" aria-hidden="true">file_download</i>
                    Download CSV Template
                </a>
            </div>
            <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
                <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">employee_number</code> (or <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">email</code>),
                <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">position</code> (Department Head, Division Head, Officer in Charge{{ $type !== 'all' ? " — defaults to {$defaultPosition}" : '' }}),
                <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">department</code> (acronym, title, or ID),
                <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">division</code> (required for Division Head, optional for OIC),
                <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">place_of_assignment</code>, and
                <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">status</code> (Active, On Leave, Inactive).
            </p>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-700">
            <button
                type="button"
                data-dialog-close="import-heads-modal"
                class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-600 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700 transition"
            >
                Cancel
            </button>
            <button
                type="submit"
                id="heads-import-submit"
                class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition disabled:opacity-60 disabled:cursor-wait"
            >
                <svg id="heads-import-spinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span id="heads-import-label">Import Records</span>
            </button>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const EMP_SEARCH_URL = @js(route('headtrack.heads.employees.search'));
        const ALL_DIVISIONS = @js($divisions->map(fn ($d) => [
            'id' => $d->id,
            'title' => $d->title,
            'acronym' => $d->acronym,
            'department_id' => $d->department_id,
        ])->values());

        const createModal = document.getElementById('create-head-modal');
        const editModal = document.getElementById('edit-head-modal');
        const importModal = document.getElementById('import-heads-modal');

        // Light-dismiss fallback for browsers without native <dialog closedby="any">
        if (!('closedBy' in HTMLDialogElement.prototype)) {
            const isOutside = (e, dialog) => {
                const r = dialog.getBoundingClientRect();
                return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
            };
            for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
                let pressedOutside = false;
                dialog.addEventListener('pointerdown', (e) => {
                    pressedOutside = isOutside(e, dialog);
                });
                dialog.addEventListener('pointerup', (e) => {
                    if (pressedOutside && isOutside(e, dialog)) {
                        dialog.close();
                    }
                });
            }
        }

        document.querySelectorAll('[data-dialog-close]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = document.getElementById(btn.getAttribute('data-dialog-close'));
                if (target && target.open) target.close();
            });
        });

        // Dependent Division select helper
        function syncDivisions(deptSelect, divSelect, selectedDivisionId = '') {
            const deptId = String(deptSelect.value || '');
            divSelect.replaceChildren();

            const noneOpt = document.createElement('option');
            noneOpt.value = '';
            noneOpt.textContent = deptId ? 'None (Department-level)' : 'Select a department first...';
            divSelect.appendChild(noneOpt);

            const matching = ALL_DIVISIONS.filter((d) => String(d.department_id) === deptId);
            matching.forEach((d) => {
                const opt = document.createElement('option');
                opt.value = String(d.id);
                opt.textContent = d.acronym ? `${d.acronym} — ${d.title}` : d.title;
                if (String(d.id) === String(selectedDivisionId)) {
                    opt.selected = true;
                }
                divSelect.appendChild(opt);
            });
        }

        function syncPositionRules(posSelect, divField, divSelect, divHint) {
            const pos = posSelect.value;
            if (pos === 'Department Head') {
                divSelect.required = false;
                divSelect.value = '';
                divField.classList.add('hidden');
            } else if (pos === 'Division Head') {
                divField.classList.remove('hidden');
                divSelect.required = true;
                divHint.textContent = '(Required for Division Head)';
            } else {
                // Officer in Charge: can cover either a whole Department or a specific Division
                divField.classList.remove('hidden');
                divSelect.required = false;
                divHint.textContent = '(Optional — leave blank for Department OIC, or pick a Division)';
            }
        }

        // Reusable XSS-safe Employee Masterlist Autocomplete
        function setupEmployeeAutocomplete({
            form,
            input,
            hiddenInput,
            dropdown,
            badge,
            errorEl,
            onSelect,
        }) {
            let debounceTimer = null;
            let controller = null;
            let activeIndex = -1;
            let currentItems = [];

            const setSelected = (selected) => {
                if (selected) {
                    badge.classList.remove('hidden');
                    badge.classList.add('inline-flex');
                    errorEl.classList.add('hidden');
                } else {
                    badge.classList.add('hidden');
                    badge.classList.remove('inline-flex');
                }
            };

            const closeDropdown = () => {
                dropdown.classList.add('hidden');
                input.setAttribute('aria-expanded', 'false');
                activeIndex = -1;
            };

            const highlight = (index) => {
                const options = dropdown.querySelectorAll('[role="option"]');
                options.forEach((el, i) => {
                    const isActive = i === index;
                    el.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    el.classList.toggle('bg-blue-50', isActive);
                    el.classList.toggle('dark:bg-slate-700', isActive);
                });
                if (options[index]) {
                    options[index].scrollIntoView({ block: 'nearest' });
                }
            };

            const pick = (emp) => {
                const upperName = (emp.full_name || '').toUpperCase();
                hiddenInput.value = emp.employee_number;
                input.value = `${upperName} (${emp.employee_number})`;
                setSelected(true);
                closeDropdown();
                if (typeof onSelect === 'function') {
                    onSelect(emp);
                }
            };

            const render = (items) => {
                dropdown.replaceChildren();
                currentItems = Array.isArray(items) ? items : [];
                activeIndex = -1;

                if (currentItems.length === 0) {
                    const empty = document.createElement('div');
                    empty.className = 'px-3.5 py-3 text-xs text-gray-500 dark:text-gray-400 text-center';
                    empty.textContent = 'No matching employees found in masterlist.';
                    dropdown.appendChild(empty);
                    dropdown.classList.remove('hidden');
                    input.setAttribute('aria-expanded', 'true');
                    return;
                }

                currentItems.forEach((emp, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.setAttribute('role', 'option');
                    btn.setAttribute('aria-selected', 'false');
                    btn.className = 'w-full text-left px-3.5 py-2.5 hover:bg-gray-50 dark:hover:bg-slate-700/70 transition flex flex-col gap-0.5 focus:outline-none';

                    const top = document.createElement('div');
                    top.className = 'flex items-center justify-between gap-2';

                    const nameEl = document.createElement('span');
                    nameEl.className = 'text-sm font-semibold text-gray-900 dark:text-white truncate uppercase';
                    nameEl.textContent = (emp.full_name || '').toUpperCase();

                    const numEl = document.createElement('span');
                    numEl.className = 'text-[11px] font-mono text-gray-500 dark:text-gray-400 shrink-0';
                    numEl.textContent = emp.employee_number || '';

                    top.appendChild(nameEl);
                    top.appendChild(numEl);

                    const metaEl = document.createElement('span');
                    metaEl.className = 'text-xs text-gray-500 dark:text-gray-400 truncate';
                    const metaParts = [emp.position, emp.department_acronym || emp.department_title, emp.place_of_assignment].filter(Boolean);
                    metaEl.textContent = metaParts.join(' · ');

                    btn.appendChild(top);
                    if (metaParts.length > 0) btn.appendChild(metaEl);

                    btn.addEventListener('click', () => pick(emp));
                    btn.addEventListener('mouseenter', () => {
                        activeIndex = idx;
                        highlight(activeIndex);
                    });
                    dropdown.appendChild(btn);
                });

                dropdown.classList.remove('hidden');
                input.setAttribute('aria-expanded', 'true');
            };

            const search = async (q) => {
                if (controller) controller.abort();
                controller = new AbortController();

                try {
                    const url = new URL(EMP_SEARCH_URL, window.location.origin);
                    url.searchParams.set('q', q);
                    const res = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    });
                    if (!res.ok) return;
                    render(await res.json());
                } catch (err) {
                    if (err.name !== 'AbortError') closeDropdown();
                }
            };

            input.addEventListener('input', () => {
                hiddenInput.value = '';
                setSelected(false);
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => search(input.value.trim()), 220);
            });

            input.addEventListener('focus', () => {
                if (!hiddenInput.value && dropdown.classList.contains('hidden')) {
                    search(input.value.trim());
                }
            });

            input.addEventListener('keydown', (e) => {
                if (dropdown.classList.contains('hidden')) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (currentItems.length > 0) {
                        activeIndex = (activeIndex + 1) % currentItems.length;
                        highlight(activeIndex);
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (currentItems.length > 0) {
                        activeIndex = (activeIndex - 1 + currentItems.length) % currentItems.length;
                        highlight(activeIndex);
                    }
                } else if (e.key === 'Enter' && activeIndex >= 0 && currentItems[activeIndex]) {
                    e.preventDefault();
                    pick(currentItems[activeIndex]);
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    closeDropdown();
                }
            });

            form.addEventListener('submit', (e) => {
                if (!hiddenInput.value) {
                    e.preventDefault();
                    errorEl.classList.remove('hidden');
                    input.focus();
                }
            });

            document.addEventListener('click', (e) => {
                if (!e.target.closest('[data-emp-autocomplete-wrapper]')) {
                    closeDropdown();
                }
            });

            return { setSelected, closeDropdown };
        }

        // Create Modal wiring
        const createForm = document.getElementById('create-head-form');
        const createPos = document.getElementById('create-position');
        const createStatus = document.getElementById('create-status');
        const createDept = document.getElementById('create-department-id');
        const createDivField = document.getElementById('create-division-field');
        const createDiv = document.getElementById('create-division-id');
        const createDivHint = document.getElementById('create-division-hint');
        const createPlace = document.getElementById('create-place');
        const createTitle = document.getElementById('create-head-modal-title');
        const createSubtitle = document.getElementById('create-head-modal-subtitle');
        const createSubmitBtn = document.getElementById('create-head-submit');
        const createOicContext = document.getElementById('create-oic-context');
        const createOicContextText = document.getElementById('create-oic-context-text');

        let lockPrefilledScope = false;

        const createAc = setupEmployeeAutocomplete({
            form: createForm,
            input: document.getElementById('create-emp-search'),
            hiddenInput: document.getElementById('create-employee-number'),
            dropdown: document.getElementById('create-emp-dropdown'),
            badge: document.getElementById('create-emp-badge'),
            errorEl: document.getElementById('create-emp-error'),
            onSelect: (emp) => {
                // Auto-fill department & place of assignment if not pre-filled by Assign OIC
                if (!lockPrefilledScope && !createDept.value && emp.department_id) {
                    createDept.value = String(emp.department_id);
                    syncDivisions(createDept, createDiv);
                }
                if (!createPlace.value && emp.place_of_assignment) {
                    createPlace.value = emp.place_of_assignment;
                }
            },
        });

        createDept.addEventListener('change', () => syncDivisions(createDept, createDiv));
        createPos.addEventListener('change', () => syncPositionRules(createPos, createDivField, createDiv, createDivHint));

        function openCreateDialog({ position, departmentId = '', divisionId = '', place = '', coveringLabel = '' }) {
            createForm.reset();
            document.getElementById('create-employee-number').value = '';
            createAc.setSelected(false);
            createAc.closeDropdown();
            document.getElementById('create-emp-error').classList.add('hidden');

            createPos.value = position;
            createStatus.value = 'Active';
            createDept.value = String(departmentId || '');
            syncDivisions(createDept, createDiv, divisionId);
            syncPositionRules(createPos, createDivField, createDiv, createDivHint);
            createPlace.value = place || '';

            lockPrefilledScope = Boolean(departmentId);

            if (position === 'Officer in Charge') {
                createTitle.textContent = 'Assign Officer in Charge (OIC)';
                createSubtitle.textContent = 'Manually designate an employee as Officer in Charge.';
                createSubmitBtn.textContent = 'Assign OIC';
                if (coveringLabel) {
                    createOicContextText.textContent = `Covering for ${coveringLabel}. Pick the OIC employee below.`;
                    createOicContext.classList.remove('hidden');
                } else {
                    createOicContext.classList.add('hidden');
                }
            } else {
                createTitle.textContent = position === 'Division Head' ? 'Add Division Head' : 'Add Department Head';
                createSubtitle.textContent = 'Select an employee from the masterlist and configure their assignment.';
                createSubmitBtn.textContent = 'Save Record';
                createOicContext.classList.add('hidden');
            }

            createModal.showModal();
        }

        document.getElementById('open-add-head-modal')?.addEventListener('click', (e) => {
            openCreateDialog({ position: e.currentTarget.dataset.defaultPosition || 'Department Head' });
        });

        document.getElementById('open-add-oic-modal')?.addEventListener('click', () => {
            openCreateDialog({ position: 'Officer in Charge' });
        });

        document.querySelectorAll('.js-empty-add').forEach((btn) => {
            btn.addEventListener('click', () => {
                openCreateDialog({ position: @js($defaultPosition) });
            });
        });

        document.querySelectorAll('.js-assign-oic').forEach((btn) => {
            btn.addEventListener('click', () => {
                openCreateDialog({
                    position: 'Officer in Charge',
                    departmentId: btn.dataset.departmentId || '',
                    divisionId: btn.dataset.divisionId || '',
                    place: btn.dataset.placeOfAssignment || '',
                    coveringLabel: btn.dataset.coveringLabel || '',
                });
            });
        });

        // Edit Modal wiring
        const editForm = document.getElementById('edit-head-form');
        const editPos = document.getElementById('edit-position');
        const editStatus = document.getElementById('edit-status');
        const editDept = document.getElementById('edit-department-id');
        const editDivField = document.getElementById('edit-division-field');
        const editDiv = document.getElementById('edit-division-id');
        const editDivHint = document.getElementById('edit-division-hint');
        const editPlace = document.getElementById('edit-place');

        const editAc = setupEmployeeAutocomplete({
            form: editForm,
            input: document.getElementById('edit-emp-search'),
            hiddenInput: document.getElementById('edit-employee-number'),
            dropdown: document.getElementById('edit-emp-dropdown'),
            badge: document.getElementById('edit-emp-badge'),
            errorEl: document.getElementById('edit-emp-error'),
            onSelect: (emp) => {
                if (!editPlace.value && emp.place_of_assignment) {
                    editPlace.value = emp.place_of_assignment;
                }
            },
        });

        editDept.addEventListener('change', () => syncDivisions(editDept, editDiv));
        editPos.addEventListener('change', () => syncPositionRules(editPos, editDivField, editDiv, editDivHint));

        document.querySelectorAll('.js-edit-head').forEach((btn) => {
            btn.addEventListener('click', () => {
                editForm.action = btn.dataset.updateUrl;
                document.getElementById('edit-employee-number').value = btn.dataset.employeeNumber || '';
                document.getElementById('edit-emp-search').value = btn.dataset.employeeLabel || '';
                editAc.setSelected(Boolean(btn.dataset.employeeNumber));
                editAc.closeDropdown();
                document.getElementById('edit-emp-error').classList.add('hidden');

                editPos.value = btn.dataset.position || 'Department Head';
                editStatus.value = btn.dataset.status || 'Active';
                editDept.value = btn.dataset.departmentId || '';
                syncDivisions(editDept, editDiv, btn.dataset.divisionId || '');
                syncPositionRules(editPos, editDivField, editDiv, editDivHint);
                editPlace.value = btn.dataset.placeOfAssignment || '';

                editModal.showModal();
            });
        });

        // Import Modal & Drag-and-Drop UX
        const importForm = document.getElementById('import-heads-form');
        const dropzone = document.getElementById('heads-import-dropzone');
        const fileInput = document.getElementById('heads-import-file');
        const filePreview = document.getElementById('heads-import-preview');
        const fileNameEl = document.getElementById('heads-import-filename');
        const fileSizeEl = document.getElementById('heads-import-filesize');
        const fileClearBtn = document.getElementById('heads-import-clear');
        const importSubmitBtn = document.getElementById('heads-import-submit');
        const importSpinner = document.getElementById('heads-import-spinner');
        const importLabel = document.getElementById('heads-import-label');

        const formatBytes = (bytes) => {
            if (bytes < 1024) return `${bytes} B`;
            if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
            return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
        };

        const updateFilePreview = () => {
            const file = fileInput?.files?.[0];
            if (!file) {
                filePreview?.classList.add('hidden');
                if (fileNameEl) fileNameEl.textContent = '';
                if (fileSizeEl) fileSizeEl.textContent = '';
                return;
            }
            fileNameEl.textContent = file.name;
            fileSizeEl.textContent = formatBytes(file.size);
            filePreview.classList.remove('hidden');
        };

        const openImportDialog = () => {
            importForm?.reset();
            updateFilePreview();
            if (importSubmitBtn) importSubmitBtn.disabled = false;
            importSpinner?.classList.add('hidden');
            if (importLabel) importLabel.textContent = 'Import Records';
            importModal?.showModal();
        };

        document.getElementById('open-import-heads-modal')?.addEventListener('click', openImportDialog);
        document.querySelectorAll('.js-trigger-import-heads').forEach((btn) => btn.addEventListener('click', openImportDialog));

        dropzone?.addEventListener('click', () => fileInput?.click());
        fileInput?.addEventListener('change', updateFilePreview);
        fileClearBtn?.addEventListener('click', () => {
            fileInput.value = '';
            updateFilePreview();
        });

        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone?.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('border-blue-500', 'bg-blue-50/70', 'dark:bg-blue-950/30');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            dropzone?.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('border-blue-500', 'bg-blue-50/70', 'dark:bg-blue-950/30');
            });
        });

        dropzone?.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) {
                const dt = new DataTransfer();
                dt.items.add(e.dataTransfer.files[0]);
                fileInput.files = dt.files;
                updateFilePreview();
            }
        });

        importForm?.addEventListener('submit', () => {
            if (fileInput?.files?.length) {
                importSubmitBtn.disabled = true;
                importSpinner.classList.remove('hidden');
                importLabel.textContent = 'Importing...';
            }
        });
    });
</script>
@endpush
