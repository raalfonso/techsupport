<x-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">
                    <a href="{{ route('department.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">Departments</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-gray-700 dark:text-slate-200">#{{ $department->id }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $department->title }}</h1>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full {{ $department->active ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/20' : 'bg-red-50 dark:bg-red-950/70 text-red-700 dark:text-red-300 ring-1 ring-inset ring-red-600/20' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $department->active ? 'bg-emerald-500' : 'bg-red-500' }}" aria-hidden="true"></span>
                        {{ $department->active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('department.edit', $department) }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors"
                >
                    Edit Department
                </a>
                <a
                    href="{{ route('department.index') }}"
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
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Department ID</dt>
                    <dd class="sm:col-span-2 text-sm font-mono text-gray-900 dark:text-white">#{{ $department->id }}</dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Title</dt>
                    <dd class="sm:col-span-2 text-sm font-medium text-gray-900 dark:text-white">{{ $department->title }}</dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Acronym</dt>
                    <dd class="sm:col-span-2">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                            {{ $department->acronym }}
                        </span>
                    </dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Linked Divisions</dt>
                    <dd class="sm:col-span-2 text-sm text-gray-900 dark:text-white">
                        {{ number_format($department->divisions_count ?? $department->divisions->count()) }}
                    </dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Assigned Employees</dt>
                    <dd class="sm:col-span-2 text-sm text-gray-900 dark:text-white">
                        {{ number_format($department->employees_count ?? 0) }}
                    </dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Created</dt>
                    <dd class="sm:col-span-2 text-sm text-gray-600 dark:text-slate-300">
                        {{ $department->created_at?->format('M d, Y g:i A') ?? '—' }}
                    </dd>
                </div>

                <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-slate-400">Last Updated</dt>
                    <dd class="sm:col-span-2 text-sm text-gray-600 dark:text-slate-300">
                        {{ $department->updated_at?->format('M d, Y g:i A') ?? '—' }}
                    </dd>
                </div>
            </dl>
        </div>

        <!-- Divisions Under This Department -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">Divisions under {{ $department->acronym ?: $department->title }}</h2>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-0.5">Divisions currently linked to this department.</p>
                </div>
                <a
                    href="{{ route('division.index', ['department_id' => $department->id]) }}"
                    class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 dark:text-blue-400 hover:underline"
                >
                    <span>Manage in Divisions</span>
                    <i class="material-icons text-sm" aria-hidden="true">arrow_forward</i>
                </a>
            </div>

            @if($department->divisions->count() > 0)
                <ul class="divide-y divide-gray-100 dark:divide-slate-800">
                    @foreach($department->divisions as $division)
                        <li class="px-6 py-3.5 flex items-center justify-between gap-3 hover:bg-gray-50/80 dark:hover:bg-slate-800/50 transition-colors">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-mono font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 shrink-0">
                                    {{ $division->acronym }}
                                </span>
                                <a href="{{ route('division.show', $division) }}" class="text-sm font-medium text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 truncate transition-colors">
                                    {{ $division->title }}
                                </a>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-xs font-semibold rounded-full shrink-0 {{ $division->active ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 ring-1 ring-inset ring-emerald-600/20' : 'bg-red-50 dark:bg-red-950/70 text-red-700 dark:text-red-300 ring-1 ring-inset ring-red-600/20' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $division->active ? 'bg-emerald-500' : 'bg-red-500' }}" aria-hidden="true"></span>
                                {{ $division->active ? 'Active' : 'Inactive' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-gray-600 dark:text-slate-300">No divisions linked yet</p>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Assign divisions to this department from the Divisions page.</p>
                </div>
            @endif
        </div>
    </div>
</x-layout>
