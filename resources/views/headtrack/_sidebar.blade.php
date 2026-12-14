@php
    $user = auth()->user();
    $userRoles = $user
        ? $user->authAssignments()->pluck('item_name')->all()
        : [];
    $isHeadTrackAdmin = in_array('head_track_admin', $userRoles, true);
    $isHeadTrackEncoderGad = in_array('head_track_encoder_gad', $userRoles, true);
    $isHeadTrackEncoder = in_array('head_track_encoder', $userRoles, true) || $isHeadTrackEncoderGad;
    $isSystemAdmin = in_array('Administrator', $userRoles, true);

    $roleLabel = $isHeadTrackAdmin
        ? 'HeadTrack Admin'
        : ($isHeadTrackEncoderGad ? 'HeadTrack Encoder (OEVP & GAD)' : ($isHeadTrackEncoder ? 'HeadTrack Encoder' : 'Staff Member'));

    $userName = $user->name ?? 'User';
    $initials = collect(explode(' ', trim($userName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');

    $isDashboard   = request()->routeIs('headtrack.index', 'headtrack.show', 'headtrack.edit');
    $isCreate      = request()->routeIs('headtrack.create');
    $isDeptHeads   = request()->routeIs('headtrack.heads.*') && request()->query('type', 'department') === 'department';
    $isDivHeads    = request()->routeIs('headtrack.heads.*') && request()->query('type') === 'division';
    $isOicHeads    = request()->routeIs('headtrack.heads.*') && request()->query('type') === 'oic';
    $isStatuses    = request()->routeIs('headtrack.status.*');
@endphp

{{-- Mobile Backdrop --}}
<div
    x-show="mobileOpen"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click="mobileOpen = false"
    class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden"
    aria-hidden="true"
></div>

{{-- Sidebar Menu --}}
<aside
    :class="mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="ht-sidebar fixed inset-y-0 left-0 z-50 flex flex-col bg-white dark:bg-slate-800 border-r border-gray-200/90 dark:border-slate-700/80 shadow-xl lg:shadow-none"
    aria-label="Sidebar"
>
    {{-- Brand Header --}}
    <div class="flex items-center justify-between gap-2 px-4 h-16 border-b border-gray-100 dark:border-slate-700/80 shrink-0 ht-center-collapsed">
        <a href="{{ route('headtrack.index') }}" class="flex items-center gap-3 min-w-0 group" title="headTrack — Head Availability & Monitoring">
            <div class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl shadow-md shadow-blue-600/25 transition-transform duration-200 group-hover:scale-105">
                <img src="{{ asset('images/headtrack-logo.svg') }}" alt="headTrack Logo" class="h-10 w-10 rounded-xl object-contain">
            </div>
            <div class="min-w-0 ht-hide-collapsed">
                <span class="block text-[17px] font-extrabold tracking-tight leading-tight truncate">
                    <span class="text-gray-900 dark:text-white">head</span><span class="text-blue-600 dark:text-blue-400">Count</span>
                </span>
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-400 truncate mt-0.5">
                    <!-- Check-In Monitor -->
                </span>
            </div>
        </a>

        {{-- Desktop Collapse Button --}}
        <button
            type="button"
            @click="toggleSidebar()"
            :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            class="hidden lg:flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-slate-700 transition ht-hide-collapsed"
        >
            <i class="material-icons text-lg transition-transform duration-200">chevron_left</i>
        </button>

        {{-- Mobile Close Button --}}
        <button
            type="button"
            @click="mobileOpen = false"
            aria-label="Close sidebar"
            class="lg:hidden flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-700 transition"
        >
            <i class="material-icons text-xl">close</i>
        </button>
    </div>

    {{-- Expand button when collapsed on desktop --}}
    <div x-show="collapsed" x-cloak class="hidden lg:flex justify-center pt-3">
        <button
            type="button"
            @click="toggleSidebar()"
            title="Expand sidebar"
            class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-slate-700 transition"
        >
            <i class="material-icons text-lg">chevron_right</i>
        </button>
    </div>

    {{-- Primary Quick Action --}}
    <div class="px-3 pt-4 pb-2">
        <a
            href="{{ route('headtrack.create') }}"
            title="New Record"
            class="flex items-center justify-center gap-2 w-full rounded-xl px-3.5 py-2.5 text-sm font-semibold transition shadow-sm {{ $isCreate ? 'bg-blue-700 text-white ring-2 ring-blue-500/40' : 'bg-blue-600 hover:bg-blue-700 text-white shadow-blue-600/20' }} ht-center-collapsed"
        >
            <i class="material-icons text-lg shrink-0">add_circle_outline</i>
            <span class="ht-hide-collapsed truncate">New Record</span>
        </a>
    </div>

    {{-- Navigation Links (div role="navigation" avoids global nav @layer component styles) --}}
    <div role="navigation" aria-label="Main Navigation" class="flex-1 overflow-y-auto ht-scroll px-3 py-3 space-y-6">
        {{-- Monitoring Group --}}
        <div>
            <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500 ht-hide-collapsed">
                Monitoring
            </p>
            <div class="space-y-1">
                <a
                    href="{{ route('headtrack.index') }}"
                    title="Dashboard"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition ht-center-collapsed {{ $isDashboard
                        ? 'ht-nav-active bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-semibold'
                        : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100/80 dark:hover:bg-slate-700/60 hover:text-gray-900 dark:hover:text-white' }}"
                >
                    <i class="material-icons text-xl shrink-0 {{ $isDashboard ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-slate-400' }}">dashboard</i>
                    <span class="ht-hide-collapsed truncate">Dashboard</span>
                </a>

                <a
                    href="{{ route('headtrack.create') }}"
                    title="Create Availability Record"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition ht-center-collapsed {{ $isCreate
                        ? 'ht-nav-active bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-semibold'
                        : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100/80 dark:hover:bg-slate-700/60 hover:text-gray-900 dark:hover:text-white' }}"
                >
                    <i class="material-icons text-xl shrink-0 {{ $isCreate ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-slate-400' }}">event_available</i>
                    <span class="ht-hide-collapsed truncate">Log Availability</span>
                </a>
            </div>
        </div>

        {{-- Admin Group --}}
        @if($isHeadTrackAdmin || $isSystemAdmin)
            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-slate-500 ht-hide-collapsed">
                    Administration
                </p>
                <div class="space-y-1">
                    @if($isHeadTrackAdmin)
                        <a
                            href="{{ route('headtrack.heads.index', ['type' => 'department']) }}"
                            title="Department Heads"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition ht-center-collapsed {{ $isDeptHeads
                                ? 'ht-nav-active bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-semibold'
                                : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100/80 dark:hover:bg-slate-700/60 hover:text-gray-900 dark:hover:text-white' }}"
                        >
                            <i class="material-icons text-xl shrink-0 {{ $isDeptHeads ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-slate-400' }}">corporate_fare</i>
                            <span class="ht-hide-collapsed truncate">Department Heads</span>
                        </a>

                        <a
                            href="{{ route('headtrack.heads.index', ['type' => 'division']) }}"
                            title="Division Heads"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition ht-center-collapsed {{ $isDivHeads
                                ? 'ht-nav-active bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-semibold'
                                : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100/80 dark:hover:bg-slate-700/60 hover:text-gray-900 dark:hover:text-white' }}"
                        >
                            <i class="material-icons text-xl shrink-0 {{ $isDivHeads ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-slate-400' }}">groups</i>
                            <span class="ht-hide-collapsed truncate">Division Heads</span>
                        </a>

                        <a
                            href="{{ route('headtrack.heads.index', ['type' => 'oic']) }}"
                            title="Officers in Charge (OIC)"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition ht-center-collapsed {{ $isOicHeads
                                ? 'ht-nav-active bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-semibold'
                                : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100/80 dark:hover:bg-slate-700/60 hover:text-gray-900 dark:hover:text-white' }}"
                        >
                            <i class="material-icons text-xl shrink-0 {{ $isOicHeads ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-slate-400' }}">supervisor_account</i>
                            <span class="ht-hide-collapsed truncate">Officers in Charge</span>
                        </a>

                        <a
                            href="{{ route('headtrack.status.index') }}"
                            title="Statuses"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition ht-center-collapsed {{ $isStatuses
                                ? 'ht-nav-active bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-semibold'
                                : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100/80 dark:hover:bg-slate-700/60 hover:text-gray-900 dark:hover:text-white' }}"
                        >
                            <i class="material-icons text-xl shrink-0 {{ $isStatuses ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-slate-400' }}">tune</i>
                            <span class="ht-hide-collapsed truncate">Statuses</span>
                        </a>
                    @endif

                    @if($isHeadTrackAdmin || $isSystemAdmin)
                        <a
                            href="{{ route('home') }}"
                            title="Main System"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100/80 dark:hover:bg-slate-700/60 hover:text-gray-900 dark:hover:text-white transition ht-center-collapsed"
                        >
                            <i class="material-icons text-xl shrink-0 text-gray-400 dark:text-slate-400">home</i>
                            <span class="ht-hide-collapsed truncate flex-1">Main System</span>
                            <i class="material-icons text-sm text-gray-400 dark:text-slate-500 ht-hide-collapsed">north_east</i>
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Bottom Controls: Theme Toggle & User Profile --}}
    <div class="mt-auto border-t border-gray-100 dark:border-slate-700/80 p-3 space-y-2.5 shrink-0">
        {{-- Dark Mode Toggle --}}
        <button
            type="button"
            @click="toggleTheme()"
            :title="darkMode ? 'Switch to light mode' : 'Switch to dark mode'"
            class="flex items-center justify-between w-full px-3 py-2 rounded-xl text-sm font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-slate-700/70 transition ht-center-collapsed"
        >
            <span class="flex items-center gap-3 min-w-0">
                <i class="material-icons text-xl shrink-0"
                   :class="darkMode ? 'text-amber-400' : 'text-slate-500'"
                   x-text="darkMode ? 'dark_mode' : 'light_mode'">light_mode</i>
                <span class="ht-hide-collapsed truncate" x-text="darkMode ? 'Dark Mode' : 'Light Mode'">Light Mode</span>
            </span>
            <span
                class="ht-hide-collapsed relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                :class="darkMode ? 'bg-blue-600' : 'bg-gray-200 dark:bg-slate-600'"
            >
                <span
                    class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform"
                    :class="darkMode ? 'translate-x-4' : 'translate-x-1'"
                ></span>
            </span>
        </button>

        {{-- User Profile Card --}}
        <div class="flex items-center gap-3 px-2.5 py-2 rounded-xl bg-gray-50 dark:bg-slate-900/60 border border-gray-100 dark:border-slate-700/60 ht-center-collapsed" title="{{ $userName }}">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-xs font-bold text-white shadow-sm">
                {{ $initials ?: 'U' }}
            </div>
            <div class="min-w-0 flex-1 ht-hide-collapsed">
                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate leading-tight">{{ $userName }}</p>
                <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 truncate mt-0.5">
                    {{ $roleLabel }}
                </p>
            </div>
        </div>
    </div>
</aside>
