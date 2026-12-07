<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'headTrack') - {{ config('app.name', 'IT Department') }}</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    @vite(['resources/js/app.js', 'resources/css/app.css'])
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/headtrack-logo.svg') }}">
    <script>
        (function () {
            if (localStorage.getItem('cw-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
            if (localStorage.getItem('ht-sidebar-collapsed') === 'true') {
                document.documentElement.classList.add('ht-collapsed');
            }
        })();
    </script>
    <style>
        [x-cloak] { display: none !important; }

        /* Sidebar & main canvas responsive geometry (zero layout shift on load) */
        .ht-sidebar {
            width: 16.5rem;
            transition: width 220ms cubic-bezier(0.4, 0, 0.2, 1), transform 240ms cubic-bezier(0.4, 0, 0.2, 1);
        }
        .ht-main {
            transition: padding-left 220ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        @media (min-width: 1024px) {
            .ht-main {
                padding-left: 16.5rem;
            }
            html.ht-collapsed .ht-sidebar {
                width: 5rem;
            }
            html.ht-collapsed .ht-main {
                padding-left: 5rem;
            }
            html.ht-collapsed .ht-hide-collapsed {
                display: none !important;
            }
            html.ht-collapsed .ht-center-collapsed {
                justify-content: center !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
            }
            html.ht-collapsed .ht-rotate-collapsed {
                transform: rotate(180deg);
            }
        }

        /* Subtle custom scrollbar for sidebar & tables */
        .ht-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .ht-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .ht-scroll::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.35);
            border-radius: 9999px;
        }
        .ht-scroll::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.6);
        }

        /* Active sidebar link indicator */
        .ht-nav-active {
            position: relative;
        }
        .ht-nav-active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 20%;
            bottom: 20%;
            width: 3px;
            border-radius: 0 4px 4px 0;
            background-color: #2563eb;
        }
        .dark .ht-nav-active::before {
            background-color: #60a5fa;
        }
    </style>
    @stack('styles')
</head>

<body
    x-data="headTrackApp()"
    @open-confirm.window="openConfirm($event.detail)"
    @keydown.escape.window="mobileOpen = false; closeConfirm()"
    class="min-h-screen bg-slate-50 dark:bg-slate-900 text-gray-900 dark:text-gray-100 antialiased transition-colors duration-200 selection:bg-blue-100 selection:text-blue-900 dark:selection:bg-blue-900/40 dark:selection:text-blue-200"
>

    {{-- Sidebar Menu (replaces top navigation bar) --}}
    @include('headtrack._sidebar')

    {{-- Mobile Floating Menu Button (shown only below lg, no top bar) --}}
    <button
        type="button"
        @click="mobileOpen = true"
        aria-label="Open sidebar menu"
        class="lg:hidden fixed bottom-5 right-5 z-30 flex items-center gap-2 px-4 py-3 rounded-full bg-blue-600 hover:bg-blue-700 active:scale-95 text-white shadow-lg shadow-blue-600/30 transition"
    >
        <i class="material-icons text-xl">menu</i>
        <span class="text-sm font-semibold pr-1">Menu</span>
    </button>

    {{-- Main Content Shell --}}
    <div class="ht-main flex flex-col min-h-screen">
        <main class="flex-grow">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">

                {{-- Flash Notifications --}}
                @if(session('success'))
                    <div
                        x-data="{ show: true }"
                        x-init="setTimeout(() => show = false, 6000)"
                        x-show="show"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 -translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-2"
                        class="mb-6 flex items-center justify-between gap-3 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-3.5 text-emerald-800 dark:text-emerald-200 shadow-sm"
                        role="status"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300">
                                <i class="material-icons text-lg">check_circle</i>
                            </span>
                            <p class="text-sm font-medium truncate">{{ session('success') }}</p>
                        </div>
                        <button type="button" @click="show = false" aria-label="Dismiss message"
                            class="rounded-lg p-1 text-emerald-600/70 hover:text-emerald-800 dark:text-emerald-300/70 dark:hover:text-emerald-100 hover:bg-emerald-100/70 dark:hover:bg-emerald-900/40 transition">
                            <i class="material-icons text-lg">close</i>
                        </button>
                    </div>
                @endif

                @if(session('error'))
                    <div
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        class="mb-6 flex items-center justify-between gap-3 rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-950/40 px-4 py-3.5 text-red-800 dark:text-red-200 shadow-sm"
                        role="alert"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-red-100 dark:bg-red-900/60 text-red-600 dark:text-red-300">
                                <i class="material-icons text-lg">error_outline</i>
                            </span>
                            <p class="text-sm font-medium">{{ session('error') }}</p>
                        </div>
                        <button type="button" @click="show = false" aria-label="Dismiss message"
                            class="rounded-lg p-1 text-red-600/70 hover:text-red-800 dark:text-red-300/70 dark:hover:text-red-100 hover:bg-red-100/70 dark:hover:bg-red-900/40 transition">
                            <i class="material-icons text-lg">close</i>
                        </button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="mt-auto border-t border-gray-200/80 dark:border-slate-800 bg-white/70 dark:bg-slate-900/70 py-4">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-2 gap-y-1">
                    <span class="font-semibold text-gray-700 dark:text-gray-300">
                        &copy; {{ date('Y') }} head<span class="text-blue-600 dark:text-blue-400">Track</span>
                    </span>
                    <span class="text-gray-300 dark:text-slate-700">&middot;</span>
                    <span>Head Availability and Monitoring System</span>
                </div>

                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100/90 dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80">
                    <img src="{{ asset('images/ICTD_Logo.png') }}" alt="ICTD Logo" class="h-4 w-auto object-contain">
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">
                        Powered by <strong class="font-bold text-gray-800 dark:text-white tracking-wide">ICTD</strong>
                    </span>
                </div>
            </div>
        </footer>
    </div>

    {{-- Reusable Confirmation Modal --}}
    <div
        x-show="confirmModal.open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
    >
        <div
            x-show="confirmModal.open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeConfirm()"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
        ></div>

        <div
            x-show="confirmModal.open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="relative z-10 w-full max-w-md rounded-2xl bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 shadow-2xl p-6"
        >
            <div class="flex items-start gap-4">
                <div
                    :class="confirmModal.variant === 'warning'
                        ? 'bg-amber-100 text-amber-600 dark:bg-amber-900/40 dark:text-amber-400'
                        : 'bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400'"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl"
                >
                    <i class="material-icons text-2xl" x-text="confirmModal.variant === 'warning' ? 'warning_amber' : 'delete_outline'"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="confirmModal.title"></h3>
                    <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-300 leading-relaxed" x-text="confirmModal.message"></p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    @click="closeConfirm()"
                    class="px-4 py-2 rounded-lg border border-gray-300 dark:border-slate-600 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    @click="proceedConfirm()"
                    :class="confirmModal.variant === 'warning'
                        ? 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-500'
                        : 'bg-red-600 hover:bg-red-700 focus:ring-red-500'"
                    class="px-4 py-2 rounded-lg text-sm font-semibold text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 dark:focus:ring-offset-slate-800 transition"
                    x-text="confirmModal.confirmText"
                ></button>
            </div>
        </div>
    </div>

    <script>
        function headTrackApp() {
            return {
                mobileOpen: false,
                collapsed: localStorage.getItem('ht-sidebar-collapsed') === 'true',
                darkMode: document.documentElement.classList.contains('dark'),
                confirmModal: {
                    open: false,
                    title: 'Confirm Action',
                    message: 'Are you sure you want to continue?',
                    confirmText: 'Confirm',
                    variant: 'danger',
                    form: null,
                },

                toggleSidebar() {
                    this.collapsed = !this.collapsed;
                    document.documentElement.classList.toggle('ht-collapsed', this.collapsed);
                    localStorage.setItem('ht-sidebar-collapsed', this.collapsed ? 'true' : 'false');
                },

                toggleTheme() {
                    this.darkMode = !this.darkMode;
                    document.documentElement.classList.toggle('dark', this.darkMode);
                    localStorage.setItem('cw-theme', this.darkMode ? 'dark' : 'light');
                },

                openConfirm(detail) {
                    this.confirmModal = {
                        open: true,
                        title: detail.title || 'Confirm Action',
                        message: detail.message || 'Are you sure you want to continue?',
                        confirmText: detail.confirmText || 'Confirm',
                        variant: detail.variant || 'danger',
                        form: detail.form || null,
                    };
                },

                closeConfirm() {
                    this.confirmModal.open = false;
                    this.confirmModal.form = null;
                },

                proceedConfirm() {
                    const targetForm = this.confirmModal.form;
                    this.confirmModal.open = false;
                    if (targetForm) {
                        targetForm.submit();
                    }
                },
            };
        }
    </script>

    @stack('scripts')
</body>
</html>
