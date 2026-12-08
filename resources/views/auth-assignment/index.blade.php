<x-layout>
    @php
        $hasFilters = request()->filled('search') || request()->filled('type') || request()->filled('item_name');
        $exportParams = array_filter([
            'search' => request('search'),
            'type' => request('type'),
            'item_name' => request('item_name'),
        ], fn ($v) => $v !== null && $v !== '');
    @endphp

    <style>
        /* Native modal dialog scroll containment & backdrop */
        dialog.aa-dialog:modal {
            overscroll-behavior: contain;
        }
        dialog.aa-dialog::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
            background-color: rgb(15 23 42 / 0.55);
            backdrop-filter: blur(4px);
        }

        /* Responsive table container query & sticky headers */
        .aa-table-wrapper {
            overflow: auto;
            max-inline-size: 100%;
            max-block-size: min(640px, 75vh);
            container-type: inline-size;
        }
        .aa-table {
            border-collapse: separate;
            border-spacing: 0;
            --label-2: "Auth Item";
            --label-3: "Type";
            --label-4: "Assigned";
            --label-5: "Actions";
        }
        .aa-table thead {
            position: sticky;
            inset-block-start: 0;
            z-index: 2;
        }

        @container (width < 640px) {
            .aa-table,
            .aa-table thead,
            .aa-table tbody,
            .aa-table tr,
            .aa-table th,
            .aa-table td {
                display: block;
            }
            .aa-table thead {
                display: none;
            }
            .aa-table tbody {
                padding: 0.75rem;
            }
            .aa-table tbody tr.aa-data-row {
                margin-block-end: 0.875rem;
                border-radius: 0.75rem;
                border: 1px solid rgb(229 231 235);
                overflow: hidden;
            }
            .dark .aa-table tbody tr.aa-data-row {
                border-color: rgb(51 65 85);
            }
            .aa-table tbody tr.aa-data-row:last-child {
                margin-block-end: 0;
            }
            .aa-table tbody th.aa-row-header {
                position: sticky;
                inset-block-start: 0;
                z-index: 1;
                text-align: left;
                border-bottom: 1px solid rgb(229 231 235);
            }
            .dark .aa-table tbody th.aa-row-header {
                border-bottom-color: rgb(51 65 85);
            }
            .aa-table tbody tr.aa-data-row td {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                padding: 0.625rem 1rem;
            }
            .aa-table tbody tr.aa-data-row td::before {
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: rgb(107 114 128);
                flex-shrink: 0;
            }
            .dark .aa-table tbody tr.aa-data-row td::before {
                color: rgb(148 163 184);
            }
            .aa-table tbody tr.aa-data-row td:nth-child(2)::before {
                content: var(--label-2);
            }
            .aa-table tbody tr.aa-data-row td:nth-child(3)::before {
                content: var(--label-3);
            }
            .aa-table tbody tr.aa-data-row td:nth-child(4)::before {
                content: var(--label-4);
            }
            .aa-table tbody tr.aa-data-row td:nth-child(5)::before {
                content: var(--label-5);
            }
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">
                    <a href="{{ route('users.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">User Management</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-gray-700 dark:text-slate-200">Auth Assignments</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                    User Auth Assignments
                </h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                    Assign, review, import, and export user roles and permissions.
                </p>
            </div>

            <!-- Primary & Bulk Actions -->
            <div class="flex flex-wrap items-center gap-2.5">
                <!-- Export Dropdown (Alpine.js) -->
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
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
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
                        class="absolute right-0 mt-2 w-60 rounded-xl bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-700 shadow-xl py-1.5 z-30 origin-top-right"
                    >
                        @if($hasFilters)
                            <div class="px-3.5 py-1.5 text-[11px] font-medium text-blue-600 dark:text-blue-400 bg-blue-50/70 dark:bg-blue-950/40 border-b border-gray-100 dark:border-slate-800">
                                Exporting current filtered results
                            </div>
                        @endif
                        <a
                            href="{{ route('auth-assignment.export', array_merge($exportParams, ['format' => 'xlsx'])) }}"
                            role="menuitem"
                            @click="open = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 text-sm text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
                                <i class="fa-solid fa-file-excel text-sm" aria-hidden="true"></i>
                            </span>
                            <div>
                                <div class="font-medium">Export as Excel</div>
                                <div class="text-xs text-gray-500 dark:text-slate-400">.xlsx spreadsheet</div>
                            </div>
                        </a>
                        <a
                            href="{{ route('auth-assignment.export', array_merge($exportParams, ['format' => 'csv'])) }}"
                            role="menuitem"
                            @click="open = false"
                            class="flex items-center gap-3 px-3.5 py-2.5 text-sm text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400">
                                <i class="fa-solid fa-file-csv text-sm" aria-hidden="true"></i>
                            </span>
                            <div>
                                <div class="font-medium">Export as CSV</div>
                                <div class="text-xs text-gray-500 dark:text-slate-400">Re-importable .csv file</div>
                            </div>
                        </a>
                        <div class="my-1 border-t border-gray-100 dark:border-slate-800"></div>
                        <a
                            href="{{ route('auth-assignment.template') }}"
                            role="menuitem"
                            @click="open = false"
                            class="flex items-center gap-3 px-3.5 py-2 text-xs font-medium text-gray-600 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                        >
                            <i class="fa-solid fa-download w-4 text-center text-gray-400" aria-hidden="true"></i>
                            <span>Download Import Template (.csv)</span>
                        </a>
                    </div>
                </div>

                <!-- Import Button -->
                <button
                    type="button"
                    id="open-import-modal"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500/40"
                >
                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                    </svg>
                    <span>Import</span>
                </button>

                <!-- Primary Create CTA -->
                <button
                    type="button"
                    id="open-create-modal"
                    class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm shadow-blue-600/20 transition-all focus:outline-none focus:ring-2 focus:ring-blue-500/50"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span>Assign Role/Permission</span>
                </button>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Total Assignments</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Assigned Users</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['users']) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Roles Assigned</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['roles']) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Permissions</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['permissions']) }}</p>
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
                <button type="button" @click="show = false" aria-label="Dismiss notification" class="text-emerald-600/70 hover:text-emerald-800 dark:text-emerald-300/70 dark:hover:text-emerald-100 p-0.5 rounded-lg">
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
                <button type="button" @click="show = false" aria-label="Dismiss error" class="text-red-600/70 hover:text-red-800 dark:text-red-300/70 dark:hover:text-red-100 p-0.5 rounded-lg">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        @endif

        @if($errors->any())
            <div x-data="{ show: true }" x-show="show" role="alert" class="bg-red-50 dark:bg-red-950/50 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3.5 rounded-xl shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold">Please check the following errors:</p>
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

        <!-- Search & Filter Card -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
            <form action="{{ route('auth-assignment.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                <!-- Search Input -->
                <div class="md:col-span-5 relative">
                    <label for="filter-search" class="sr-only">Search by user name, email, or auth item</label>
                    <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input
                        type="search"
                        id="filter-search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search user name, email, or role..."
                        class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-colors"
                    >
                </div>

                <!-- Type Filter -->
                <div class="md:col-span-2">
                    <label for="filter-type" class="sr-only">Filter by type</label>
                    <select
                        id="filter-type"
                        name="type"
                        onchange="this.form.submit()"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-colors"
                    >
                        <option value="">All Types</option>
                        <option value="role" @selected(request('type') === 'role')>Roles</option>
                        <option value="permission" @selected(request('type') === 'permission')>Permissions</option>
                    </select>
                </div>

                <!-- Auth Item Filter -->
                <div class="md:col-span-3">
                    <label for="filter-item" class="sr-only">Filter by role or permission</label>
                    <select
                        id="filter-item"
                        name="item_name"
                        onchange="this.form.submit()"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500 transition-colors"
                    >
                        <option value="">All Roles / Permissions</option>
                        @foreach($authItems as $item)
                            <option value="{{ $item->name }}" @selected(request('item_name') === $item->name)>
                                {{ $item->name }} ({{ ucfirst($item->type) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Actions -->
                <div class="md:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 text-sm font-semibold rounded-xl bg-gray-900 dark:bg-blue-600 hover:bg-gray-800 dark:hover:bg-blue-700 text-white transition-colors"
                    >
                        Filter
                    </button>
                    @if($hasFilters)
                        <a
                            href="{{ route('auth-assignment.index') }}"
                            title="Reset all filters"
                            aria-label="Reset all filters"
                            class="inline-flex items-center justify-center px-3 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Assignments Table Card -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600 dark:text-slate-400">
                    @if($assignments->total() > 0)
                        Showing <span class="font-semibold text-gray-900 dark:text-white">{{ $assignments->firstItem() }}–{{ $assignments->lastItem() }}</span>
                        of <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($assignments->total()) }}</span> assignments
                    @else
                        0 assignments
                    @endif
                </p>
                @if($hasFilters)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                        Filtered view
                    </span>
                @endif
            </div>

            <div tabindex="0" role="region" aria-labelledby="assignments-table-caption" class="aa-table-wrapper">
                <table class="aa-table min-w-full">
                    <caption id="assignments-table-caption" class="sr-only">User role and permission assignments</caption>
                    <thead class="bg-gray-50 dark:bg-slate-800/95">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">User</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Auth Item</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Type</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Assigned</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-slate-900 divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse($assignments as $assignment)
                            @php
                                $userName = $assignment->user?->name ?? 'Deleted User';
                                $userEmail = $assignment->user?->email ?? 'No email';
                                $userInitials = collect(explode(' ', trim($userName)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('') ?: '?';
                                $itemType = $assignment->authItem?->type ?? 'unknown';
                                $isRole = strtolower($itemType) === 'role';
                                $userDisplay = $assignment->user
                                    ? "{$assignment->user->name} ({$assignment->user->email})"
                                    : "User #{$assignment->user_id}";
                            @endphp
                            <tr class="aa-data-row hover:bg-gray-50/80 dark:hover:bg-slate-800/50 transition-colors">
                                <th scope="row" class="aa-row-header px-6 py-4 whitespace-nowrap text-left font-normal bg-white dark:bg-slate-900">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-white text-xs font-bold flex items-center justify-center shadow-sm shrink-0" aria-hidden="true">
                                            {{ $userInitials }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-semibold text-sm text-gray-900 dark:text-white truncate">{{ $userName }}</div>
                                            <div class="text-xs text-gray-500 dark:text-slate-400 truncate">{{ $userEmail }}</div>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="font-medium text-sm text-gray-900 dark:text-slate-100">{{ $assignment->item_name }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full {{ $isRole ? 'bg-blue-50 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 ring-1 ring-inset ring-blue-600/20 dark:ring-blue-500/30' : 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/20 dark:ring-emerald-500/30' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $isRole ? 'bg-blue-500' : 'bg-emerald-500' }}" aria-hidden="true"></span>
                                        {{ ucfirst($itemType) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500 dark:text-slate-400">
                                    @if($assignment->created_at)
                                        <time datetime="{{ $assignment->created_at->toIso8601String() }}" title="{{ $assignment->created_at->format('M d, Y g:i A') }}">
                                            {{ $assignment->created_at->diffForHumans() }}
                                        </time>
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            class="js-edit-assignment inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors"
                                            data-update-url="{{ route('auth-assignment.update', $assignment) }}"
                                            data-user-id="{{ $assignment->user_id }}"
                                            data-user-label="{{ $userDisplay }}"
                                            data-item-name="{{ $assignment->item_name }}"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                            <span>Edit</span>
                                        </button>

                                        <form
                                            action="{{ route('auth-assignment.destroy', $assignment) }}"
                                            method="POST"
                                            class="inline js-delete-assignment-form"
                                            data-user-name="{{ $userName }}"
                                            data-item-name="{{ $assignment->item_name }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-950/50 hover:bg-red-100 dark:hover:bg-red-900/60 transition-colors"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                                <span>Remove</span>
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
                                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                        </div>
                                        @if($hasFilters)
                                            <p class="text-base font-semibold text-gray-900 dark:text-white">No matching assignments</p>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">Try adjusting your search query or clearing your active filters.</p>
                                            <a href="{{ route('auth-assignment.index') }}" class="mt-4 inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl bg-gray-900 dark:bg-slate-700 text-white hover:bg-gray-800 dark:hover:bg-slate-600 transition-colors">
                                                Clear Filters
                                            </a>
                                        @else
                                            <p class="text-base font-semibold text-gray-900 dark:text-white">No assignments yet</p>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">Start by assigning a role/permission or importing from CSV/Excel.</p>
                                            <div class="mt-4 flex items-center justify-center gap-2.5">
                                                <button type="button" class="js-trigger-create inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white transition-colors">
                                                    Assign Role/Permission
                                                </button>
                                                <button type="button" class="js-trigger-import inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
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

            @if($assignments->hasPages())
                <div class="px-5 py-4 border-t border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-900/50">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Create Assignment Modal (Native <dialog>) -->
    <dialog
        id="create-modal"
        closedby="any"
        aria-labelledby="create-modal-title"
        class="aa-dialog w-[calc(100%-2rem)] max-w-md rounded-2xl p-0 bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-800 overflow-visible"
    >
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-800">
            <div>
                <h1 id="create-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Assign Role or Permission</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Search for a user and choose an auth item.</p>
            </div>
            <button
                type="button"
                data-dialog-close="create-modal"
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="create-form" action="{{ route('auth-assignment.store') }}" method="POST" class="p-5 space-y-4">
            @csrf
            <div data-autocomplete-wrapper class="relative">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="user_search" class="text-sm font-medium text-gray-700 dark:text-slate-200">User</label>
                    <span id="create-user-selected-badge" class="hidden items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        Selected
                    </span>
                </div>
                <input
                    type="text"
                    id="user_search"
                    placeholder="Type user name or email..."
                    autocomplete="off"
                    autofocus
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-controls="create-user-autocomplete"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    required
                >
                <input type="hidden" name="user_id" id="user_id">
                <p id="create-user-error" class="hidden mt-1.5 text-xs text-red-600 dark:text-red-400" role="alert">
                    Please pick a user from the suggestions list.
                </p>
                <div
                    id="create-user-autocomplete"
                    role="listbox"
                    class="hidden absolute left-0 right-0 mt-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl shadow-xl z-50 max-h-52 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-700/60"
                ></div>
            </div>

            <div>
                <label for="item_name" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">Role / Permission</label>
                <select
                    name="item_name"
                    id="item_name"
                    required
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                >
                    <option value="">Select role or permission...</option>
                    @foreach($authItems as $item)
                        <option value="{{ $item->name }}">{{ $item->name }} ({{ ucfirst($item->type) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button
                    type="button"
                    data-dialog-close="create-modal"
                    class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors"
                >
                    Assign
                </button>
            </div>
        </form>
    </dialog>

    <!-- Edit Assignment Modal (Native <dialog>) -->
    <dialog
        id="edit-modal"
        closedby="any"
        aria-labelledby="edit-modal-title"
        class="aa-dialog w-[calc(100%-2rem)] max-w-md rounded-2xl p-0 bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-800 overflow-visible"
    >
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-800">
            <div>
                <h1 id="edit-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Edit Assignment</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Update the assigned user or auth item.</p>
            </div>
            <button
                type="button"
                data-dialog-close="edit-modal"
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="edit-form" method="POST" class="p-5 space-y-4">
            @csrf
            @method('PUT')
            <div data-autocomplete-wrapper class="relative">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="edit-user_search" class="text-sm font-medium text-gray-700 dark:text-slate-200">User</label>
                    <span id="edit-user-selected-badge" class="hidden items-center gap-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                        Selected
                    </span>
                </div>
                <input
                    type="text"
                    id="edit-user_search"
                    placeholder="Type user name or email..."
                    autocomplete="off"
                    autofocus
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded="false"
                    aria-controls="edit-user-autocomplete"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    required
                >
                <input type="hidden" name="user_id" id="edit-user_id">
                <p id="edit-user-error" class="hidden mt-1.5 text-xs text-red-600 dark:text-red-400" role="alert">
                    Please pick a user from the suggestions list.
                </p>
                <div
                    id="edit-user-autocomplete"
                    role="listbox"
                    class="hidden absolute left-0 right-0 mt-1.5 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl shadow-xl z-50 max-h-52 overflow-y-auto divide-y divide-gray-100 dark:divide-slate-700/60"
                ></div>
            </div>

            <div>
                <label for="edit-item_name" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">Role / Permission</label>
                <select
                    name="item_name"
                    id="edit-item_name"
                    required
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                >
                    <option value="">Select role or permission...</option>
                    @foreach($authItems as $item)
                        <option value="{{ $item->name }}">{{ $item->name }} ({{ ucfirst($item->type) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button
                    type="button"
                    data-dialog-close="edit-modal"
                    class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    class="px-5 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors"
                >
                    Save Changes
                </button>
            </div>
        </form>
    </dialog>

    <!-- Import Assignments Modal (Native <dialog>) -->
    <dialog
        id="import-modal"
        closedby="any"
        aria-labelledby="import-modal-title"
        class="aa-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-800"
    >
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-800">
            <div>
                <h1 id="import-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Import Auth Assignments</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Bulk assign roles or permissions from a CSV or Excel file.</p>
            </div>
            <button
                type="button"
                data-dialog-close="import-modal"
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="import-form" action="{{ route('auth-assignment.import') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
            @csrf

            <!-- Drag & Drop Zone -->
            <div>
                <label for="import-file-input" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                    Upload File <span class="text-gray-400 font-normal">(.xlsx, .xls, .csv — max 5 MB)</span>
                </label>
                <div
                    id="import-dropzone"
                    class="relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 dark:border-slate-700 bg-gray-50/70 dark:bg-slate-800/40 hover:border-blue-500 dark:hover:border-blue-400 hover:bg-blue-50/40 dark:hover:bg-blue-950/20 px-6 py-7 text-center transition-colors cursor-pointer"
                >
                    <input
                        type="file"
                        id="import-file-input"
                        name="file"
                        accept=".csv,.txt,.xlsx,.xls"
                        required
                        autofocus
                        class="sr-only"
                    >
                    <div class="w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-700 dark:text-slate-200">
                        Drop your spreadsheet here, or <span class="text-blue-600 dark:text-blue-400 underline">browse</span>
                    </p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-slate-400">
                        Accepts exported files or the CSV template
                    </p>
                </div>

                <!-- Selected File Chip -->
                <div id="import-file-preview" class="hidden mt-3 flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-blue-50/80 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/70">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <i class="fa-solid fa-file-lines text-blue-600 dark:text-blue-400" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <p id="import-file-name" class="text-xs font-semibold text-gray-900 dark:text-white truncate"></p>
                            <p id="import-file-size" class="text-[11px] text-gray-500 dark:text-slate-400"></p>
                        </div>
                    </div>
                    <button
                        type="button"
                        id="import-file-clear"
                        aria-label="Remove selected file"
                        class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline shrink-0"
                    >
                        Remove
                    </button>
                </div>
            </div>

            <!-- Format Guide -->
            <div class="rounded-xl bg-gray-50 dark:bg-slate-800/70 border border-gray-200 dark:border-slate-700/80 p-3.5 text-xs space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-gray-800 dark:text-slate-200">Required Columns</span>
                    <a
                        href="{{ route('auth-assignment.template') }}"
                        class="inline-flex items-center gap-1 font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                    >
                        <i class="fa-solid fa-download text-[11px]" aria-hidden="true"></i>
                        Download CSV Template
                    </a>
                </div>
                <p class="text-gray-600 dark:text-slate-400 leading-relaxed">
                    Include <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">user_email</code> (or <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">user_id</code>) and <code class="px-1.5 py-0.5 rounded bg-gray-200/80 dark:bg-slate-700 text-gray-900 dark:text-slate-100 font-mono">item_name</code>. Existing duplicate assignments are skipped automatically.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button
                    type="button"
                    data-dialog-close="import-modal"
                    class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    id="import-submit-btn"
                    class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition-colors disabled:opacity-60 disabled:cursor-wait"
                >
                    <svg id="import-spinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span id="import-submit-label">Import Assignments</span>
                </button>
            </div>
        </form>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const USER_SEARCH_URL = @js(route('users.search'));

            const createModal = document.getElementById('create-modal');
            const editModal = document.getElementById('edit-modal');
            const importModal = document.getElementById('import-modal');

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

            // Close buttons for all dialogs
            document.querySelectorAll('[data-dialog-close]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = document.getElementById(btn.getAttribute('data-dialog-close'));
                    if (target && target.open) target.close();
                });
            });

            // Reusable XSS-safe, keyboard-navigable user autocomplete
            function setupUserAutocomplete({ form, input, hiddenInput, dropdown, badge, errorEl }) {
                let debounceTimer = null;
                let controller = null;
                let activeIndex = -1;
                let currentItems = [];

                const setSelectedState = (isSelected) => {
                    if (isSelected) {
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

                const highlightItem = (index) => {
                    const buttons = dropdown.querySelectorAll('[role="option"]');
                    buttons.forEach((el, i) => {
                        const isActive = i === index;
                        el.setAttribute('aria-selected', isActive ? 'true' : 'false');
                        el.classList.toggle('bg-blue-50', isActive);
                        el.classList.toggle('dark:bg-slate-700', isActive);
                    });
                    if (buttons[index]) {
                        buttons[index].scrollIntoView({ block: 'nearest' });
                    }
                };

                const selectUser = (user) => {
                    const label = `${user.name} (${user.email})`;
                    hiddenInput.value = String(user.id);
                    input.value = label;
                    setSelectedState(true);
                    closeDropdown();
                };

                const renderResults = (users) => {
                    dropdown.replaceChildren();
                    currentItems = Array.isArray(users) ? users : [];
                    activeIndex = -1;

                    if (currentItems.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'px-3.5 py-3 text-xs text-gray-500 dark:text-slate-400 text-center';
                        empty.textContent = 'No matching users found.';
                        dropdown.appendChild(empty);
                        dropdown.classList.remove('hidden');
                        input.setAttribute('aria-expanded', 'true');
                        return;
                    }

                    currentItems.forEach((user, idx) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.setAttribute('role', 'option');
                        btn.setAttribute('aria-selected', 'false');
                        btn.className = 'w-full text-left px-3.5 py-2.5 hover:bg-gray-50 dark:hover:bg-slate-700/70 transition-colors flex flex-col focus:outline-none';

                        const nameEl = document.createElement('span');
                        nameEl.className = 'text-sm font-medium text-gray-900 dark:text-white truncate';
                        nameEl.textContent = user.name || '';

                        const emailEl = document.createElement('span');
                        emailEl.className = 'text-xs text-gray-500 dark:text-slate-400 truncate';
                        emailEl.textContent = user.email || '';

                        btn.appendChild(nameEl);
                        btn.appendChild(emailEl);
                        btn.addEventListener('click', () => selectUser(user));
                        btn.addEventListener('mouseenter', () => {
                            activeIndex = idx;
                            highlightItem(activeIndex);
                        });
                        dropdown.appendChild(btn);
                    });

                    dropdown.classList.remove('hidden');
                    input.setAttribute('aria-expanded', 'true');
                };

                const fetchUsers = async (query) => {
                    if (controller) controller.abort();
                    controller = new AbortController();

                    try {
                        const url = new URL(USER_SEARCH_URL, window.location.origin);
                        url.searchParams.set('q', query);
                        const res = await fetch(url.toString(), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            signal: controller.signal,
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        renderResults(data);
                    } catch (err) {
                        if (err.name !== 'AbortError') {
                            closeDropdown();
                        }
                    }
                };

                input.addEventListener('input', () => {
                    // Clear stale hidden ID whenever user manually edits text
                    hiddenInput.value = '';
                    setSelectedState(false);

                    clearTimeout(debounceTimer);
                    const query = input.value.trim();
                    debounceTimer = setTimeout(() => fetchUsers(query), 220);
                });

                input.addEventListener('focus', () => {
                    if (!hiddenInput.value && dropdown.classList.contains('hidden')) {
                        fetchUsers(input.value.trim());
                    }
                });

                input.addEventListener('keydown', (e) => {
                    const isOpen = !dropdown.classList.contains('hidden');
                    if (!isOpen) return;

                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (currentItems.length > 0) {
                            activeIndex = (activeIndex + 1) % currentItems.length;
                            highlightItem(activeIndex);
                        }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (currentItems.length > 0) {
                            activeIndex = (activeIndex - 1 + currentItems.length) % currentItems.length;
                            highlightItem(activeIndex);
                        }
                    } else if (e.key === 'Enter' && activeIndex >= 0 && currentItems[activeIndex]) {
                        e.preventDefault();
                        selectUser(currentItems[activeIndex]);
                    } else if (e.key === 'Escape') {
                        // Capture Esc so the dropdown closes without dismissing the parent <dialog>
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
                    if (!e.target.closest('[data-autocomplete-wrapper]')) {
                        closeDropdown();
                    }
                });

                return { setSelectedState, closeDropdown };
            }

            const createAutocomplete = setupUserAutocomplete({
                form: document.getElementById('create-form'),
                input: document.getElementById('user_search'),
                hiddenInput: document.getElementById('user_id'),
                dropdown: document.getElementById('create-user-autocomplete'),
                badge: document.getElementById('create-user-selected-badge'),
                errorEl: document.getElementById('create-user-error'),
            });

            const editAutocomplete = setupUserAutocomplete({
                form: document.getElementById('edit-form'),
                input: document.getElementById('edit-user_search'),
                hiddenInput: document.getElementById('edit-user_id'),
                dropdown: document.getElementById('edit-user-autocomplete'),
                badge: document.getElementById('edit-user-selected-badge'),
                errorEl: document.getElementById('edit-user-error'),
            });

            // Open Create Modal (reset state cleanly each time)
            const openCreate = () => {
                document.getElementById('create-form').reset();
                document.getElementById('user_id').value = '';
                createAutocomplete.setSelectedState(false);
                createAutocomplete.closeDropdown();
                document.getElementById('create-user-error').classList.add('hidden');
                createModal.showModal();
            };

            document.getElementById('open-create-modal')?.addEventListener('click', openCreate);
            document.querySelectorAll('.js-trigger-create').forEach((btn) => btn.addEventListener('click', openCreate));

            // Open Edit Modal from table row buttons
            document.querySelectorAll('.js-edit-assignment').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const form = document.getElementById('edit-form');
                    form.action = btn.dataset.updateUrl;
                    document.getElementById('edit-user_id').value = btn.dataset.userId || '';
                    document.getElementById('edit-user_search').value = btn.dataset.userLabel || '';
                    document.getElementById('edit-item_name').value = btn.dataset.itemName || '';
                    editAutocomplete.setSelectedState(Boolean(btn.dataset.userId));
                    editAutocomplete.closeDropdown();
                    document.getElementById('edit-user-error').classList.add('hidden');
                    editModal.showModal();
                });
            });

            // SweetAlert2 delete confirmation
            document.querySelectorAll('.js-delete-assignment-form').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const userName = form.dataset.userName || 'this user';
                    const itemName = form.dataset.itemName || 'this assignment';

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Remove assignment?',
                            text: `Revoke "${itemName}" from ${userName}?`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Yes, remove it',
                            focusCancel: true,
                        }).then((result) => {
                            if (result.isConfirmed) {
                                form.submit();
                            }
                        });
                    } else if (window.confirm(`Remove "${itemName}" from ${userName}?`)) {
                        form.submit();
                    }
                });
            });

            // Import Modal & Drag-and-Drop File Upload UX
            const dropzone = document.getElementById('import-dropzone');
            const fileInput = document.getElementById('import-file-input');
            const filePreview = document.getElementById('import-file-preview');
            const fileNameEl = document.getElementById('import-file-name');
            const fileSizeEl = document.getElementById('import-file-size');
            const fileClearBtn = document.getElementById('import-file-clear');
            const importForm = document.getElementById('import-form');
            const importSubmitBtn = document.getElementById('import-submit-btn');
            const importSpinner = document.getElementById('import-spinner');
            const importSubmitLabel = document.getElementById('import-submit-label');

            const formatBytes = (bytes) => {
                if (bytes < 1024) return `${bytes} B`;
                if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
                return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
            };

            const updateFilePreview = () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file) {
                    filePreview.classList.add('hidden');
                    fileNameEl.textContent = '';
                    fileSizeEl.textContent = '';
                    return;
                }
                fileNameEl.textContent = file.name;
                fileSizeEl.textContent = formatBytes(file.size);
                filePreview.classList.remove('hidden');
            };

            const openImport = () => {
                importForm.reset();
                updateFilePreview();
                importSubmitBtn.disabled = false;
                importSpinner.classList.add('hidden');
                importSubmitLabel.textContent = 'Import Assignments';
                importModal.showModal();
            };

            document.getElementById('open-import-modal')?.addEventListener('click', openImport);
            document.querySelectorAll('.js-trigger-import').forEach((btn) => btn.addEventListener('click', openImport));

            dropzone.addEventListener('click', () => fileInput.click());
            fileInput.addEventListener('change', updateFilePreview);
            fileClearBtn.addEventListener('click', () => {
                fileInput.value = '';
                updateFilePreview();
            });

            ['dragenter', 'dragover'].forEach((evt) => {
                dropzone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    dropzone.classList.add('border-blue-500', 'bg-blue-50/70', 'dark:bg-blue-950/30');
                });
            });

            ['dragleave', 'drop'].forEach((evt) => {
                dropzone.addEventListener(evt, (e) => {
                    e.preventDefault();
                    dropzone.classList.remove('border-blue-500', 'bg-blue-50/70', 'dark:bg-blue-950/30');
                });
            });

            dropzone.addEventListener('drop', (e) => {
                if (e.dataTransfer?.files?.length) {
                    const dt = new DataTransfer();
                    dt.items.add(e.dataTransfer.files[0]);
                    fileInput.files = dt.files;
                    updateFilePreview();
                }
            });

            importForm.addEventListener('submit', () => {
                if (fileInput.files && fileInput.files.length > 0) {
                    importSubmitBtn.disabled = true;
                    importSpinner.classList.remove('hidden');
                    importSubmitLabel.textContent = 'Importing...';
                }
            });
        });
    </script>
</x-layout>
