<x-layout>
    @php
        $hasFilters = request()->filled('search')
            || request()->filled('team')
            || request()->filled('level')
            || request()->filled('role');

        $avatarPalette = [
            'bg-blue-600 text-white',
            'bg-indigo-600 text-white',
            'bg-emerald-600 text-white',
            'bg-amber-600 text-white',
            'bg-purple-600 text-white',
            'bg-teal-600 text-white',
            'bg-rose-600 text-white',
        ];

        $defaultTeamOptions = ['Systems', 'NIS', 'Admin', 'N/A'];
        $modalTeams = collect($defaultTeamOptions)->merge($teams ?? collect())->unique()->values();
    @endphp

    <style>
        dialog.users-dialog:modal {
            overscroll-behavior: contain;
        }
        dialog.users-dialog::backdrop {
            overflow: hidden;
            overscroll-behavior: contain;
            background-color: rgb(15 23 42 / 0.55);
            backdrop-filter: blur(4px);
        }

        .users-dialog input:user-invalid,
        .users-dialog select:user-invalid {
            border-color: rgb(239 68 68);
        }

        .users-table-wrapper {
            overflow: auto;
            max-inline-size: 100%;
            max-block-size: min(640px, 75vh);
            container-type: inline-size;
        }
        .users-table {
            border-collapse: separate;
            border-spacing: 0;
            --label-2: "Team";
            --label-3: "Level";
            --label-4: "Roles Assigned";
            --label-5: "Actions";
        }
        .users-table thead {
            position: sticky;
            inset-block-start: 0;
            z-index: 2;
        }
        .users-table tbody th.users-row-header {
            position: sticky;
            inset-inline-start: 0;
            z-index: 1;
        }

        @container (width < 640px) {
            .users-table,
            .users-table thead,
            .users-table tbody,
            .users-table tr,
            .users-table th,
            .users-table td {
                display: block;
            }
            .users-table thead {
                display: none;
            }
            .users-table tbody {
                padding: 0.75rem;
            }
            .users-table tbody tr.users-data-row {
                margin-block-end: 0.875rem;
                border-radius: 0.75rem;
                border: 1px solid rgb(229 231 235);
                overflow: hidden;
            }
            .dark .users-table tbody tr.users-data-row {
                border-color: rgb(51 65 85);
            }
            .users-table tbody tr.users-data-row:last-child {
                margin-block-end: 0;
            }
            .users-table tbody th.users-row-header {
                position: sticky;
                inset-block-start: 0;
                inset-inline-start: auto;
                z-index: 1;
                text-align: left;
                border-bottom: 1px solid rgb(229 231 235);
            }
            .dark .users-table tbody th.users-row-header {
                border-bottom-color: rgb(51 65 85);
            }
            .users-table tbody tr.users-data-row td {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
                padding: 0.625rem 1rem;
            }
            .users-table tbody tr.users-data-row td::before {
                font-size: 0.75rem;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: rgb(107 114 128);
                flex-shrink: 0;
            }
            .dark .users-table tbody tr.users-data-row td::before {
                color: rgb(148 163 184);
            }
            .users-table tbody tr.users-data-row td:nth-child(2)::before {
                content: var(--label-2);
            }
            .users-table tbody tr.users-data-row td:nth-child(3)::before {
                content: var(--label-3);
            }
            .users-table tbody tr.users-data-row td:nth-child(4)::before {
                content: var(--label-4);
            }
            .users-table tbody tr.users-data-row td:nth-child(5)::before {
                content: var(--label-5);
            }
        }
    </style>

    <div class="max-w-7xl mx-auto space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">
                    <span>Administration</span>
                    <span aria-hidden="true">/</span>
                    <span class="text-gray-700 dark:text-slate-200">Users</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Users</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                    Manage user accounts, teams, access levels, and assigned system roles.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="{{ route('auth.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50"
                >
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                    </svg>
                    <span>Auth Items</span>
                </a>

                <a
                    href="{{ route('auth-assignment.index') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-purple-500/50"
                >
                    <svg class="w-4 h-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <span>Assignments</span>
                </a>

                <a
                    href="{{ route('users.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 shadow-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/50"
                >
                    <svg class="w-4 h-4 text-gray-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Full Form</span>
                </a>

                <button
                    type="button"
                    id="open-create-user-modal"
                    class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm shadow-blue-600/20 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/50"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span>Add New User</span>
                </button>
            </div>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <a
                href="{{ route('users.index') }}"
                class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 hover:border-blue-300 dark:hover:border-blue-700 rounded-2xl p-4 shadow-sm flex items-center gap-3.5 transition-colors"
            >
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">group</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Total Users</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</p>
                </div>
            </a>

            <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">verified_user</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">With Roles</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['with_roles']) }}</p>
                </div>
            </div>

            <a
                href="{{ route('users.index', ['role' => '__none__']) }}"
                class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 hover:border-amber-300 dark:hover:border-amber-700 rounded-2xl p-4 shadow-sm flex items-center gap-3.5 transition-colors"
            >
                <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">person_off</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">No Roles Assigned</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['without_roles']) }}</p>
                </div>
            </a>

            <a
                href="{{ route('auth.index') }}"
                class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 hover:border-purple-300 dark:hover:border-purple-700 rounded-2xl p-4 shadow-sm flex items-center gap-3.5 transition-colors"
            >
                <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <i class="material-icons text-xl" aria-hidden="true">admin_panel_settings</i>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-500 dark:text-slate-400 truncate">Defined Roles</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['roles_count']) }}</p>
                </div>
            </a>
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

        <!-- Search & Filter Toolbar -->
        <search class="block bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
            <h2 id="users-filter-heading" class="sr-only">Search and filter users</h2>
            <form method="GET" action="{{ route('users.index') }}" aria-labelledby="users-filter-heading" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4">
                    <label for="users-search" class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-slate-400 mb-1">
                        Search
                    </label>
                    <div class="relative">
                        <svg class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input
                            type="search"
                            id="users-search"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Name, email, team, level, or role..."
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            enterkeyhint="search"
                            class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                        >
                    </div>
                </div>

                <div class="md:col-span-2">
                    <label for="users-team-filter" class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-slate-400 mb-1">
                        Team
                    </label>
                    <select
                        id="users-team-filter"
                        name="team"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                    >
                        <option value="">All Teams</option>
                        @foreach($teams as $t)
                            <option value="{{ $t }}" @selected(request('team') === $t)>{{ $t }}</option>
                        @endforeach
                        <option value="__none__" @selected(request('team') === '__none__')>No Team</option>
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="users-level-filter" class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-slate-400 mb-1">
                        Level
                    </label>
                    <select
                        id="users-level-filter"
                        name="level"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                    >
                        <option value="">All Levels</option>
                        @foreach($levels as $lvl)
                            <option value="{{ $lvl }}" @selected((string) request('level') === (string) $lvl)>Level {{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label for="users-role-filter" class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 dark:text-slate-400 mb-1">
                        Role
                    </label>
                    <select
                        id="users-role-filter"
                        name="role"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800/80 text-gray-900 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                    >
                        <option value="">All Roles</option>
                        @foreach($roles as $r)
                            <option value="{{ $r }}" @selected(request('role') === $r)>{{ $r }}</option>
                        @endforeach
                        <option value="__none__" @selected(request('role') === '__none__')>No Roles Assigned</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <button
                        type="submit"
                        class="flex-1 inline-flex items-center justify-center px-4 py-2.5 text-sm font-semibold rounded-xl bg-gray-900 dark:bg-blue-600 hover:bg-gray-800 dark:hover:bg-blue-700 text-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/50"
                    >
                        Filter
                    </button>
                    @if($hasFilters)
                        <a
                            href="{{ route('users.index') }}"
                            class="inline-flex items-center justify-center px-3 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </search>

        <!-- Users Table Card -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600 dark:text-slate-400">
                    @if($users->total() > 0)
                        Showing <span class="font-semibold text-gray-900 dark:text-white">{{ $users->firstItem() }}–{{ $users->lastItem() }}</span>
                        of <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($users->total()) }}</span> users
                    @else
                        0 users
                    @endif
                </p>
                @if($hasFilters)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500" aria-hidden="true"></span>
                        Filtered view
                    </span>
                @endif
            </div>

            <div tabindex="0" role="region" aria-labelledby="users-table-caption" class="users-table-wrapper">
                <table class="users-table min-w-full">
                    <caption id="users-table-caption" class="sr-only">System user accounts, teams, levels, assigned roles, and actions</caption>
                    <thead class="bg-gray-50 dark:bg-slate-800/95">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">User</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Team</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Level</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Roles Assigned</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wider border-b border-gray-200 dark:border-slate-800">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-slate-900 divide-y divide-gray-100 dark:divide-slate-800">
                        @forelse ($users as $user)
                            @php
                                $initials = collect(explode(' ', trim((string) $user->name)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('') ?: 'U';
                                $avatarClass = $avatarPalette[$user->id % count($avatarPalette)];
                                $isCurrentUser = auth()->id() === $user->id;
                                $teamDisplay = trim((string) ($user->team ?? ''));
                                $hasTeam = $teamDisplay !== '' && strtoupper($teamDisplay) !== 'N/A';
                            @endphp
                            <tr class="users-data-row hover:bg-gray-50/80 dark:hover:bg-slate-800/50 transition-colors">
                                <th scope="row" class="users-row-header px-6 py-4 text-left font-normal bg-white dark:bg-slate-900">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold shadow-sm {{ $avatarClass }}" aria-hidden="true">
                                            {{ $initials }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('users.edit', $user) }}" class="font-semibold text-sm text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 truncate transition-colors">
                                                    {{ $user->name }}
                                                </a>
                                                @if($isCurrentUser)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide bg-blue-50 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 ring-1 ring-inset ring-blue-600/20">
                                                        You
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1.5 mt-0.5 text-xs text-gray-500 dark:text-slate-400">
                                                <span class="truncate max-w-[220px]" title="{{ $user->email }}">{{ $user->email }}</span>
                                                <button
                                                    type="button"
                                                    data-copy-email="{{ $user->email }}"
                                                    title="Copy email"
                                                    aria-label="Copy email address for {{ $user->name }}"
                                                    class="js-copy-email text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 p-0.5 rounded transition-colors shrink-0"
                                                >
                                                    <i class="material-icons text-xs" aria-hidden="true">content_copy</i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </th>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($hasTeam)
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                                            {{ $teamDisplay }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-slate-500">Unassigned</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($user->level !== null && $user->level !== '')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300">
                                            Lvl {{ $user->level }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-slate-500">—</span>
                                    @endif
                                </td>

                                <td class="px-6 py-4">
                                    @if($user->authAssignments->count() > 0)
                                        <div class="flex flex-wrap justify-end sm:justify-start gap-1.5 max-w-xs">
                                            @foreach($user->authAssignments as $assignment)
                                                @php
                                                    $isAdminRole = strtolower((string) $assignment->item_name) === 'administrator';
                                                @endphp
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $isAdminRole
                                                    ? 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 ring-1 ring-inset ring-rose-600/20'
                                                    : 'bg-blue-50 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 ring-1 ring-inset ring-blue-600/20' }}">
                                                    @if($isAdminRole)
                                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500" aria-hidden="true"></span>
                                                    @endif
                                                    {{ $assignment->item_name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <a
                                            href="{{ route('auth-assignment.index') }}"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/50 px-2.5 py-1 rounded-full transition-colors"
                                        >
                                            <i class="material-icons text-xs" aria-hidden="true">add_circle_outline</i>
                                            <span>Assign role</span>
                                        </a>
                                    @endif
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ route('users.edit', $user) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition-colors"
                                        >
                                            Edit
                                        </a>

                                        @if(!$isCurrentUser)
                                            <form
                                                method="POST"
                                                action="{{ route('users.destroy', $user) }}"
                                                class="inline js-delete-user-form"
                                                data-name="{{ $user->name }}"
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
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <div class="max-w-sm mx-auto">
                                        <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-gray-100 dark:bg-slate-800 text-gray-400 dark:text-slate-500 flex items-center justify-center">
                                            <i class="material-icons text-2xl" aria-hidden="true">group_off</i>
                                        </div>
                                        @if($hasFilters)
                                            <p class="text-base font-semibold text-gray-900 dark:text-white">No matching users</p>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">Try adjusting your search query or resetting active filters.</p>
                                            <a href="{{ route('users.index') }}" class="mt-4 inline-flex items-center px-4 py-2 text-sm font-semibold rounded-xl bg-gray-900 dark:bg-slate-700 text-white hover:bg-gray-800 transition-colors">
                                                Clear Filters
                                            </a>
                                        @else
                                            <p class="text-base font-semibold text-gray-900 dark:text-white">No users found</p>
                                            <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">Create your first user account to get started.</p>
                                            <div class="mt-4 flex items-center justify-center">
                                                <button type="button" class="js-trigger-create-user inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white transition-colors">
                                                    Add New User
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

            @if($users->hasPages())
                <div class="px-5 py-4 border-t border-gray-200 dark:border-slate-800 bg-gray-50/50 dark:bg-slate-900/50">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Quick Create User Modal (Native <dialog>) -->
    <dialog
        id="create-user-modal"
        closedby="any"
        aria-labelledby="create-user-modal-title"
        class="users-dialog w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 bg-white dark:bg-slate-900 text-gray-900 dark:text-gray-100 shadow-2xl border border-gray-200 dark:border-slate-800"
    >
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-slate-800">
            <div>
                <h1 id="create-user-modal-title" class="text-lg font-bold text-gray-900 dark:text-white">Add New User</h1>
                <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Create a system account with team and access level.</p>
            </div>
            <button
                type="button"
                data-dialog-close="create-user-modal"
                aria-label="Close modal"
                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="create-user-form" action="{{ route('users.store') }}" method="POST" aria-labelledby="create-user-modal-title" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_from_modal" value="1">

            <div>
                <label for="modal-user-name" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                    Full Name <span class="text-red-500" aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    id="modal-user-name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    maxlength="255"
                    autocomplete="name"
                    enterkeyhint="next"
                    placeholder="e.g. Juan Dela Cruz"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                >
            </div>

            <div>
                <label for="modal-user-email" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                    Email Address <span class="text-red-500" aria-hidden="true">*</span>
                </label>
                <input
                    type="email"
                    id="modal-user-email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    maxlength="255"
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                    enterkeyhint="next"
                    placeholder="name@example.com"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                >
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="modal-user-team" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Team
                    </label>
                    <select
                        id="modal-user-team"
                        name="team"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                    >
                        <option value="">Select team...</option>
                        @foreach($modalTeams as $t)
                            <option value="{{ $t }}" @selected(old('team') === $t)>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="modal-user-level" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Level <span class="text-red-500" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        id="modal-user-level"
                        name="level"
                        value="{{ old('level') }}"
                        required
                        maxlength="2"
                        aria-describedby="modal-level-help"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        enterkeyhint="next"
                        placeholder="e.g. 1"
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                    >
                    <p id="modal-level-help" class="mt-1 text-[11px] text-gray-500 dark:text-slate-400">Up to 2 characters.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="modal-user-password" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Password <span class="text-red-500" aria-hidden="true">*</span>
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="modal-user-password"
                            name="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            aria-describedby="modal-password-help"
                            enterkeyhint="next"
                            placeholder="At least 8 characters"
                            class="w-full pl-3.5 pr-10 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                        >
                        <button
                            type="button"
                            data-toggle-password="modal-user-password"
                            aria-pressed="false"
                            aria-label="Show password"
                            class="js-toggle-password absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-slate-200 transition-colors"
                        >
                            <i class="material-icons text-base" aria-hidden="true">visibility</i>
                        </button>
                    </div>
                    <p id="modal-password-help" class="mt-1 text-[11px] text-gray-500 dark:text-slate-400">Minimum 8 characters.</p>
                </div>

                <div>
                    <label for="modal-user-password-confirmation" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Confirm Password <span class="text-red-500" aria-hidden="true">*</span>
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="modal-user-password-confirmation"
                            name="password_confirmation"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            enterkeyhint="done"
                            placeholder="Re-enter password"
                            class="w-full pl-3.5 pr-10 py-2.5 text-sm rounded-xl border border-gray-300 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:bg-white dark:focus:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/40 focus-visible:border-blue-500"
                        >
                        <button
                            type="button"
                            data-toggle-password="modal-user-password-confirmation"
                            aria-pressed="false"
                            aria-label="Show confirm password"
                            class="js-toggle-password absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-slate-200 transition-colors"
                        >
                            <i class="material-icons text-base" aria-hidden="true">visibility</i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100 dark:border-slate-800">
                <button
                    type="button"
                    data-dialog-close="create-user-modal"
                    class="px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    id="create-user-submit"
                    class="px-5 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors disabled:opacity-60 disabled:cursor-wait"
                >
                    Create User
                </button>
            </div>
        </form>
    </dialog>

    <!-- Live region for copy-email feedback -->
    <div id="users-live-status" class="sr-only" role="status" aria-live="polite"></div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const createModal = document.getElementById('create-user-modal');
            const createForm = document.getElementById('create-user-form');
            const createSubmitBtn = document.getElementById('create-user-submit');
            const liveStatus = document.getElementById('users-live-status');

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

            const openCreate = () => {
                if (createSubmitBtn) {
                    createSubmitBtn.disabled = false;
                    createSubmitBtn.textContent = 'Create User';
                }
                createModal?.showModal();
            };

            document.getElementById('open-create-user-modal')?.addEventListener('click', openCreate);
            document.querySelectorAll('.js-trigger-create-user').forEach((btn) => btn.addEventListener('click', openCreate));

            @if($errors->any() && old('_from_modal'))
                openCreate();
            @endif

            // Accessible show/hide password toggles
            document.querySelectorAll('.js-toggle-password').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById(btn.getAttribute('data-toggle-password'));
                    if (!input) return;
                    const isHidden = input.type === 'password';
                    input.type = isHidden ? 'text' : 'password';
                    btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                    const icon = btn.querySelector('.material-icons');
                    if (icon) icon.textContent = isHidden ? 'visibility_off' : 'visibility';
                });
            });

            // Password confirmation custom validity (clears on input, validates on blur/submit)
            const pwdInput = document.getElementById('modal-user-password');
            const confirmInput = document.getElementById('modal-user-password-confirmation');
            const syncPasswordMatch = () => {
                if (!pwdInput || !confirmInput) return;
                if (confirmInput.value && pwdInput.value !== confirmInput.value) {
                    confirmInput.setCustomValidity('Passwords do not match.');
                    confirmInput.setAttribute('aria-invalid', 'true');
                } else {
                    confirmInput.setCustomValidity('');
                    confirmInput.removeAttribute('aria-invalid');
                }
            };
            confirmInput?.addEventListener('blur', syncPasswordMatch);
            confirmInput?.addEventListener('input', () => {
                confirmInput.setCustomValidity('');
                confirmInput.removeAttribute('aria-invalid');
            });
            pwdInput?.addEventListener('input', () => {
                if (confirmInput?.value) {
                    confirmInput.setCustomValidity('');
                    confirmInput.removeAttribute('aria-invalid');
                }
            });

            createForm?.addEventListener('submit', (e) => {
                syncPasswordMatch();
                if (!createForm.checkValidity()) {
                    e.preventDefault();
                    const firstInvalid = createForm.querySelector(':invalid');
                    firstInvalid?.focus();
                    createForm.reportValidity();
                    return;
                }
                if (createSubmitBtn) {
                    createSubmitBtn.disabled = true;
                    createSubmitBtn.textContent = 'Creating...';
                }
            });

            // Copy email with brief icon & screen-reader feedback
            document.querySelectorAll('.js-copy-email').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const email = btn.getAttribute('data-copy-email');
                    if (!email || !navigator.clipboard) return;
                    try {
                        await navigator.clipboard.writeText(email);
                        const icon = btn.querySelector('.material-icons');
                        if (icon) {
                            icon.textContent = 'check';
                            btn.classList.add('text-emerald-600', 'dark:text-emerald-400');
                            setTimeout(() => {
                                icon.textContent = 'content_copy';
                                btn.classList.remove('text-emerald-600', 'dark:text-emerald-400');
                            }, 1500);
                        }
                        if (liveStatus) liveStatus.textContent = `Copied ${email} to clipboard.`;
                    } catch (_) {
                        // Ignore clipboard permission errors
                    }
                });
            });

            // Confirm user deletion via SweetAlert2 (or native confirm fallback)
            document.querySelectorAll('.js-delete-user-form').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    const name = form.dataset.name || 'this user';

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Delete user?',
                            text: `Are you sure you want to delete "${name}"? This action cannot be undone.`,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc2626',
                            cancelButtonColor: '#64748b',
                            confirmButtonText: 'Yes, delete user',
                            focusCancel: true,
                        }).then((result) => {
                            if (result.isConfirmed) {
                                form.submit();
                            }
                        });
                    } else if (window.confirm(`Are you sure you want to delete "${name}"?`)) {
                        form.submit();
                    }
                });
            });
        });
    </script>
</x-layout>
