<x-layout>
    @php
        $hasFilters = request()->filled('search') || (request()->has('status') && request('status') !== '');
        $exportParams = array_filter([
            'search' => request('search'),
            'status' => request('status'),
        ], fn ($v) => $v !== null && $v !== '');
    @endphp

    <style>
        dialog.dept-dialog:modal {
            overscroll-behavior: contain;
        }
        dialog.dept-dialog::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
            background-color: rgb(15 23 42 / 0.55);
            backdrop-filter: blur(4px);
        }

        .dept-table-wrapper {
            overflow: auto;
            max-inline-size: 100%;
            max-block-size: min(640px, 75vh);
            container-type: inline-size;
        }
        .dept-table {
            border-collapse: separate;
            border-spacing: 0;
            --label-2: "Acronym";
            --label-3: "Divisions";
            --label-4: "Status";
            --label-5: "Actions";
        }
        .dept-table thead {
            position: sticky;
            inset-block-start: 0;
            z-index: 2;
        }
        .dept-table tbody th.dept-row-header {
            position: sticky;
            inset-inline-start: 0;
            z-index: 1;
        }

        @container (width < 640px) {
            .dept-table,
            .dept-table thead,
            .dept-table tbody,
            .dept-table tr,
            .dept-table th,
            .dept-table td {
                display: block;
            }
            .dept-table thead {
                display: none;
            }
            .dept-table tbody {
                padding: 0.75rem;
            }
            .dept-table tbody tr.dept-data-row {
                margin-block-end: 0.875rem;
                border-radius: 0.75rem;
                border: 1px solid rgb(229 231 235);
                overflow: hidden;
            }
            .dark .dept-table tbody tr.dept-data-row {
                border-color: rgb(51 65 85);
            }
            .dept-table tbody tr.dept-data-row:last-child {
                margin-block-end: 0;
            }
            .dept-table tbody th.dept-row-header {
                position: sticky;
                inset-block-start: 0;
                inset-inline-start: auto;
                z-index: 1;
                text-align: left;
                border-bottom: 1px solid rgb(229 231 235);
            }
            .dark .dept-table tbody th.dept-row-header {
                border-bottom-color: rgb(51 65 85);
            }
            .dept-table tbody tr.dept-data-row td {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                padding: 0.625rem 1rem;
            }
            .dept-table tbody tr.dept-data-row td::before {
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: rgb(107 114 128);
                flex-shrink: 0;
            }
            .dark .dept-table tbody tr.dept-data-row td::before {
                color: rgb(148 163 184);
            }
            .dept-table tbody tr.dept-data-row td:nth-child(2)::before {
                content: var(--label-2);
            }
            .dept-table tbody tr.dept-data-row td:nth-child(3)::before {
                content: var(--label-3);
            }
            .dept-table tbody tr.dept-data-row td:nth-child(4)::before {
                content: var(--label-4);
            }
            .dept-table tbody tr.dept-data-row td:nth-child(5)::before {
                content: var(--label-5);
            }
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">
                    <span class="text-gray-700 dark:text-slate-200">Departments</span>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('division.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">Divisions</a>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Departments</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                    Manage organizational departments, acronyms, and active status across the system.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Export Dropdown -->
                <div x-data="{ open: false }" @keydown.escape.stop="open = false" class="relative">
                    <button
                        type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        aria-haspopup="menu"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500/40"
                    >
                        <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        <span>Export</span>
                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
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
                        class="absolute right-0 mt-2 w-64 rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 shadow-xl py-1.5 z-30 origin-top-right"
                    >
                        <div class="px-3.5 py-1.5 text-[11px] font-semibold text-blue-700 dark:text-blue-300 bg-blue-50/70 dark:bg-blue-950/40 border-b border-gray-100 dark:border-slate-800">
                            Scope: Departments{{ $hasFilters ? ' (filtered)' : ' (all)' }}
                        </div>

                        <a
                            href="{{ route('department.export', array_merge($exportParams, ['format' => 'xlsx'])) }}"
                            role="menuitem"
                            @click="open = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 text-sm text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 shrink-0">
                                <i class="material-icons text-base" aria-hidden="true">table_view</i>
                            </span>
                            <div>
                                <div class="font-semibold">Export as Excel</div>
                                <div class="text-xs text-gray-500 dark:text-slate-400">.xlsx spreadsheet</div>
                            </div>
                        </a>

                        <a
                            href="{{ route('department.export', array_merge($exportParams, ['format' => 'csv'])) }}"
                            role="menuitem"
                            @click="open = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 text-sm text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 shrink-0">
                                <i class="material-icons text-base" aria-hidden="true">description</i>
                            </span>
                            <div>
                                <div class="font-semibold">Export as CSV</div>
                                <div class="text-xs text-gray-500 dark:text-slate-400">Re-importable .csv file</div>
                            </div>
                        </a>

                        @if($hasFilters)
                            <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                            <a
                                href="{{ route('department.export', ['format' => 'xlsx']) }}"
                                role="menuitem"
                                @click="open = false"
                                class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                            >
                                <i class="material-icons text-sm text-gray-400" aria-hidden="true">layers</i>
                                <span>Export All Departments (.xlsx)</span>
                            </a>
                        @endif

                        <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                        <a
                            href="{{ route('department.template') }}"
                            role="menuitem"
                            @click="open = false"
                            class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            <i class="material-icons text-sm text-gray-400" aria-hidden="true">file_download</i>
                            <span>Download Import Template (.csv)</span>
                        </a>
                    </div>
                </div>

                <button
                    type="button"
                    id="open-import-department-modal"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500/40"
                >
                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                    </svg>
                    <span>Import</span>
                </button>

                <a
                    href="{{ route('division.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors"
                >
                    <i class="material-icons text-base text-indigo-600 dark:text-indigo-400" aria-hidden="true">lan</i>
                    <span>Divisions</span>
                </a>

                <a
                    href="{{ route('department.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors"
                >
                    <svg class="w-4 h-4 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Full Form</span>
                </a>

                <button
                    type="button"
                    id="open-create-department-modal"
                    class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm shadow-blue-600/20 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500/50"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span>Add Department</span>
                </button>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">corporate_fare</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Total Departments</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">check_circle</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Active</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['active']) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-red-50 dark:bg-red-950/60 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">pause_circle</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Inactive</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['inactive']) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">lan</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Total Divisions</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['divisions']) }}</p>
                </div>
            </div>
        </div>

        <!-- Flash & Validation Alerts -->
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" role="status" class="flex items-start justify-between gap-3 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 px-4 py-3.5 rounded-xl shadow-sm">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <p class="text-sm font-medium">{{ session('success') }}</p>
                </div>
                <button type="button" @click="show = false" aria-label="Dismiss notification" class="text-emerald-600/70 hover:text-emerald-800 dark:text-emerald-300/70 p-0.5 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        @endif

        @if(session('error'))
            <div x-data="{ show: true }" x-show="show" role="alert" class="flex items-start justify-between gap-3 bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3.5 rounded-xl shadow-sm">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                    </svg>
                    <p class="text-sm font-medium">{{ session('error') }}</p>
                </div>
                <button type="button" @click="show = false" aria-label="Dismiss error" class="text-red-600/70 hover:text-red-800 dark:text-red-300/70 p-0.5 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div x-data="{ show: true }" x-show="show" role="alert" class="bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3.5 rounded-xl shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold">Please fix the following errors:</p>
                        <ul class="mt-1.5 list-disc list-inside text-sm space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" @click="show = false" aria-label="Dismiss validation errors" class="text-red-600/70 hover:text-red-800 dark:text-red-300/70 p-0.5 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>
        @endif

        @if(session('import_errors') && count(session('import_errors')) > 0)
            <div x-data="{ show: true, expanded: false }" x-show="show" role="alert" class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 px-4 py-3.5 rounded-xl shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-amber-500 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                            </svg>
                            <p class="text-sm font-semibold">
                                {{ count(session('import_errors')) }} {{ count(session('import_errors')) === 1 ? 'row could' : 'rows could' }} not be imported
                            </p>
                            @if(count(session('import_errors')) > 5)
                                <button type="button" @click="expanded = !expanded" class="text-xs font-semibold underline text-amber-700 dark:text-amber-300 ml-2">
                                    <span x-text="expanded ? 'Show fewer' : 'Show all'"></span>
                                </button>
                            @endif
                        </div>
                        <ul class="mt-2 list-disc list-inside text-xs space-y-1 max-h-48 overflow-y-auto">
                            @foreach(session('import_errors') as $idx => $importError)
                                <li @if($idx >= 5) x-show="expanded" x-cloak @endif>{{ $importError }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" @click="show = false" aria-label="Dismiss import warnings" class="text-amber-700/70 hover:text-amber-900 dark:text-amber-300/70 p-0.5 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>
        @endif

        <!-- Search & Filter Toolbar -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
            <form method="GET" action="{{ route('department.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                <div class="md:col-span-7 relative">
                    <label for="department-search" class="sr-only">Search departments</label>
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input
                        type="search"
                        id="department-search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search department title or acronym..."
                        class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    >
                </div>

                <div class="md:col-span-3">
                    <label for="department-status-filter" class="sr-only">Filter by status</label>
                    <select
                        id="department-status-filter"
                        name="status"
                        onchange="this.form.submit()"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    >
                        <option value="">All Status</option>
                        <option value="1" @selected(request('status') === '1')>Active</option>
                        <option value="0" @selected(request('status') === '0')>Inactive</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold rounded-xl bg-gray-900 dark:bg-blue-600 hover:bg-gray-800 dark:hover:bg-blue-700 text-white transition-colors"
                    >
                        Filter
                    </button>
                    @if($hasFilters)
                        <a
                            href="{{ route('department.index') }}"
                            class="inline-flex items-center justify-center px-3 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Departments Table Card -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600 dark:text-slate-400">
                    @if($departments->total() > 0)
                        Showing <span class="font-semibold text-gray-900 dark:text-white">{{ $departments->firstItem() }}–{{ $departments->lastItem() }}</span>
                        of <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($departments->total()) }}</span> departments
                    @else
                        0 departments
                    @endif
                </p>
                @if($hasFilters)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                        Filtered view
                    </span>
                @endif
            </div>

            <div tabindex="0" role="region" aria-labelledby="departments-table-caption" class="dept-table-wrapper">
                <table class="dept-table min-w-full">
                    <caption id="departments-table-caption" class="sr-only">Organizational departments, acronyms, divisions, and active status</caption>
                    <thead class="bg-gray-50 dark:bg-slate-800/95">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Department</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Acronym</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Divisions</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-slate-900 divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse($departments as $department)
                            <tr class="dept-data-row hover:bg-gray-50/80 dark:hover:bg-slate-800/50 transition-colors">
                                <th scope="row" class="dept-row-header px-6 py-4 text-left font-normal bg-white dark:bg-slate-900">
                                    <div class="flex items-center gap-3">
                                        <span class="text-xs font-mono text-gray-400 dark:text-slate-500">#{{ $department->id }}</span>
                                        <a href="{{ route('department.show', $department) }}" class="font-semibold text-sm text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                                            {{ $department->title }}
                                        </a>
                                    </div>
                                </th>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                                        {{ $department->acronym }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if(($department->divisions_count ?? 0) > 0)
                                        <a
                                            href="{{ route('division.index', ['department_id' => $department->id]) }}"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 transition-colors"
                                        >
                                            <i class="material-icons text-sm" aria-hidden="true">lan</i>
                                            <span>{{ $department->divisions_count }} {{ $department->divisions_count === 1 ? 'division' : 'divisions' }}</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-slate-500">None</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full {{ $department->active ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/20 dark:ring-emerald-500/30' : 'bg-red-50 dark:bg-red-950/70 text-red-700 dark:text-red-300 ring-1 ring-inset ring-red-600/20 dark:ring-red-500/30' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $department->active ? 'bg-emerald-500' : 'bg-red-500' }}" aria-hidden="true"></span>
                                        {{ $department->active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('department.show', $department) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-gray-700 dark:text-slate-300 bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors"
                                        >
                                            View
                                        </a>
                                        <a
                                            href="{{ route('department.edit', $department) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors"
                                        >
                                            Edit
                                        </a>
                                        <form
                                            action="{{ route('department.destroy', $department) }}"
                                            method="POST"
                                            class="inline js-delete-department-form"
                                            data-title="{{ $department->title }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-950/50 hover:bg-red-100 dark:hover:bg-red-900/60 transition-colors"
                                            >
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <div class="max-w-sm mx-auto">
                                        <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-gray-100 dark:bg-slate-800 text-gray-400 dark:text-slate-500 flex items-center justify-center">
                                            <i class="material-icons text-2xl" aria-hidden="true">corporate_fare</i>
                                        </div>
                                        @if($hasFilters)
                                            <p class="text-base font-semibold text-gray-900 dark:text-white">No matching departments</p>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">Try adjusting your search or clearing the active filters.</p>
                                            <a href="{{ route('department.index') }}" class="mt-4 inline-flex items-center px-4 py-2 text-sm font-semibold rounded-xl bg-gray-900 dark:bg-slate-700 text-white hover:bg-gray-800 transition-colors">
                                                Clear Filters
                                            </a>
                                        @else
                                            <p class="text-base font-semibold text-gray-900 dark:text-white">No departments yet</p>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">Create your first department or import departments from a CSV/Excel file.</p>
                                            <div class="mt-4 flex items-center justify-center gap-2.5">
                                                <button type="button" class="js-trigger-create-department inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white transition-colors">
                                                    Add Department
                                                </button>
                                                <button type="button" class="js-trigger-import-department inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
                                                    Import File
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

            @if($departments->hasPages())
                <div class="px-5 py-4 border-t border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-900/50">
                    {{ $departments->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Quick Create Department Modal (Native <dialog>) -->
    <dialog
        id="create-department-modal"
        closedby="any"
        aria-labelledby="create-department-modal-title"
        class="dept-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-800"
    >
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-800">
            <div>
                <h1 id="create-department-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Add New Department</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Create an organizational department with its acronym and status.</p>
            </div>
            <button
                type="button"
                data-dialog-close="create-department-modal"
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form action="{{ route('department.store') }}" method="POST" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_from_modal" value="1">

            <div>
                <label for="modal-dept-title" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                    Department Title <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="modal-dept-title"
                    name="title"
                    value="{{ old('title') }}"
                    required
                    autofocus
                    maxlength="255"
                    placeholder="e.g. Information and Communications Technology Department"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="modal-dept-acronym" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Acronym <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="modal-dept-acronym"
                        name="acronym"
                        value="{{ old('acronym') }}"
                        required
                        maxlength="10"
                        placeholder="e.g. ICTD"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    >
                </div>

                <div>
                    <label for="modal-dept-active" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Status
                    </label>
                    <select
                        id="modal-dept-active"
                        name="active"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    >
                        <option value="1" @selected(old('active', '1') == '1')>Active</option>
                        <option value="0" @selected(old('active') === '0')>Inactive</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button
                    type="button"
                    data-dialog-close="create-department-modal"
                    class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors"
                >
                    Create Department
                </button>
            </div>
        </form>
    </dialog>

    <!-- Import Departments Modal (Native <dialog>) -->
    <dialog
        id="import-department-modal"
        closedby="any"
        aria-labelledby="import-department-modal-title"
        class="dept-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-800"
    >
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-800">
            <div>
                <h1 id="import-department-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Import Departments</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Bulk upload departments from a CSV or Excel spreadsheet.</p>
            </div>
            <button
                type="button"
                data-dialog-close="import-department-modal"
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="import-department-form" action="{{ route('department.import') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf

            <div>
                <label for="department-import-file" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                    Upload File <span class="text-gray-400 font-normal">(.xlsx, .xls, .csv — max 5 MB)</span>
                </label>
                <div
                    id="department-import-dropzone"
                    class="relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 dark:border-slate-700 bg-gray-50/70 dark:bg-slate-800/40 hover:border-blue-500 dark:hover:border-blue-400 hover:bg-blue-50/40 dark:hover:bg-blue-950/20 px-6 py-7 text-center transition-colors cursor-pointer"
                >
                    <input
                        type="file"
                        id="department-import-file"
                        name="file"
                        accept=".csv,.txt,.xlsx,.xls"
                        required
                        autofocus
                        class="sr-only"
                    >
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-slate-200">
                        Drop your spreadsheet here, or <span class="text-blue-600 dark:text-blue-400 underline">browse</span>
                    </p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-slate-400">
                        Supports Excel (.xlsx, .xls) and CSV files
                    </p>
                </div>

                <!-- Selected File Preview -->
                <div id="department-import-preview" class="hidden mt-3 flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-blue-50/80 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/70">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <i class="fa-solid fa-file-lines text-blue-600 dark:text-blue-400" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <p id="department-import-filename" class="text-xs font-semibold text-gray-900 dark:text-white truncate"></p>
                            <p id="department-import-filesize" class="text-[11px] text-gray-500 dark:text-slate-400"></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        id="department-import-clear"
                        aria-label="Remove selected file"
                        class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline shrink-0"
                    >
                        Remove
                    </button>
                </div>
            </div>

            <!-- Duplicate handling option -->
            <label class="flex items-start gap-2.5 text-sm text-gray-700 dark:text-slate-300 cursor-pointer select-none">
                <input
                    type="checkbox"
                    name="update_existing"
                    value="1"
                    class="mt-0.5 rounded border-gray-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500"
                >
                <span>
                    <span class="font-medium text-gray-900 dark:text-white">Update existing departments</span>
                    <span class="block text-xs text-gray-500 dark:text-slate-400">When checked, rows matching an existing acronym will be updated instead of skipped.</span>
                </span>
            </label>

            <!-- Format Guide -->
            <div class="rounded-xl bg-gray-50 dark:bg-slate-800/70 border border-gray-200 dark:border-slate-700/80 p-3.5 text-xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-gray-800 dark:text-slate-200">Expected Columns</span>
                    <a
                        href="{{ route('department.template') }}"
                        class="inline-flex items-center gap-1 font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                    >
                        <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                        Download CSV Template
                    </a>
                </div>
                <p class="text-gray-600 dark:text-slate-400 leading-relaxed">
                    Required: <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">title</code> and
                    <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">acronym</code>.
                    Optional: <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">active</code> (defaults to Active).
                </p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button
                    type="button"
                    data-dialog-close="import-department-modal"
                    class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    id="department-import-submit"
                    class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition-colors disabled:opacity-60 disabled:cursor-wait"
                >
                    <svg id="department-import-spinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span id="department-import-label">Import Departments</span>
                </button>
            </div>
        </form>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const createModal = document.getElementById('create-department-modal');
            const importModal = document.getElementById('import-department-modal');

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

            const openCreate = () => createModal?.showModal();
            document.getElementById('open-create-department-modal')?.addEventListener('click', openCreate);
            document.querySelectorAll('.js-trigger-create-department').forEach((btn) => btn.addEventListener('click', openCreate));

            // Import modal & drag-and-drop UX
            const dropzone = document.getElementById('department-import-dropzone');
            const fileInput = document.getElementById('department-import-file');
            const filePreview = document.getElementById('department-import-preview');
            const fileNameEl = document.getElementById('department-import-filename');
            const fileSizeEl = document.getElementById('department-import-filesize');
            const fileClearBtn = document.getElementById('department-import-clear');
            const importForm = document.getElementById('import-department-form');
            const importSubmitBtn = document.getElementById('department-import-submit');
            const importSpinner = document.getElementById('department-import-spinner');
            const importLabel = document.getElementById('department-import-label');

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

            const openImport = () => {
                importForm?.reset();
                updateFilePreview();
                if (importSubmitBtn) importSubmitBtn.disabled = false;
                importSpinner?.classList.add('hidden');
                if (importLabel) importLabel.textContent = 'Import Departments';
                importModal?.showModal();
            };

            document.getElementById('open-import-department-modal')?.addEventListener('click', openImport);
            document.querySelectorAll('.js-trigger-import-department').forEach((btn) => btn.addEventListener('click', openImport));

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

            @if($errors->any() && old('_from_modal'))
                openCreate();
            @endif

            document.querySelectorAll('.js-delete-department-form').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const title = form.dataset.title || 'this department';

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Delete department?',
                            text: `Are you sure you want to delete "${title}"?`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Yes, delete it',
                            focusCancel: true,
                        }).then((result) => {
                            if (result.isConfirmed) {
                                form.submit();
                            }
                        });
                    } else if (window.confirm(`Are you sure you want to delete "${title}"?`)) {
                        form.submit();
                    }
                });
            });
        });
    </script>
</x-layout>
