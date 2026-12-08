<x-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">
                    <a href="{{ route('division.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">Divisions</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-gray-700 dark:text-slate-200">#{{ $division->id }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $division->title }}</h1>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full {{ $division->active ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/20' : 'bg-red-50 dark:bg-red-950/70 text-red-700 dark:text-red-300 ring-1 ring-inset ring-red-600/20' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $division->active ? 'bg-emerald-500' : 'bg-red-500' }}" aria-hidden="true"></span>
                        {{ $division->active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('division.edit', $division) }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors"
                >
                    Edit Division
                </a>
                <a
                    href="{{ route('division.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
                >
                    Back
                </a>
            </div>
        </div>

        <!-- Details Card -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <dl class="divide-y divide-gray-100 dark:divide-slate-800">
                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Division ID</dt>
                    <dd class="sm:col-span-2 text-sm font-mono text-gray-900 dark:text-white">#{{ $division->id }}</dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Title</dt>
                    <dd class="sm:col-span-2 text-sm font-medium text-gray-900 dark:text-white">{{ $division->title }}</dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Acronym</dt>
                    <dd class="sm:col-span-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                            {{ $division->acronym }}
                        </span>
                    </dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Parent Department</dt>
                    <dd class="sm:col-span-2 text-sm text-gray-900 dark:text-white">
                        @if($division->department)
                            <div class="font-medium">{{ $division->department->title }}</div>
                            @if($division->department->acronym)
                                <div class="text-xs text-gray-500 dark:text-slate-400">{{ $division->department->acronym }}</div>
                            @endif
                        @else
                            <span class="text-gray-400 dark:text-slate-500">Unassigned</span>
                        @endif
                    </dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Created</dt>
                    <dd class="sm:col-span-2 text-sm text-gray-600 dark:text-slate-300">
                        {{ $division->created_at?->format('M d, Y g:i A') ?? '—' }}
                    </dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Last Updated</dt>
                    <dd class="sm:col-span-2 text-sm text-gray-600 dark:text-slate-300">
                        {{ $division->updated_at?->format('M d, Y g:i A') ?? '—' }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</x-layout>
