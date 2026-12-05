@extends('headtrack._layout')

@section('title', 'Head Track Statuses')

@section('content')
@php
    $collection    = $statuses->getCollection();
    $activeCount   = $collection->where('is_active', true)->count();
    $inactiveCount = $collection->where('is_active', false)->count();
@endphp

<div x-data="statusPage()" class="max-w-5xl mx-auto space-y-6">
    {{-- Breadcrumb & Header --}}
    <div>
        <div class="flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 mb-3">
            <a href="{{ route('headtrack.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Dashboard</a>
            <i class="material-icons text-sm">chevron_right</i>
            <span class="text-gray-800 dark:text-gray-200 font-semibold">Statuses</span>
        </div>

        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
            Availability Statuses
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Configure the status labels available when logging head availability.
        </p>
    </div>

    {{-- KPI Strip --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400">
                <i class="material-icons text-2xl">tune</i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Statuses</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ number_format($statuses->total()) }}</p>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                <i class="material-icons text-2xl">check_circle_outline</i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Active (Page)</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $activeCount }}</p>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gray-100 dark:bg-slate-700/60 text-gray-500 dark:text-gray-400">
                <i class="material-icons text-2xl">pause_circle_outline</i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Inactive (Page)</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">{{ $inactiveCount }}</p>
            </div>
        </div>
    </div>

    {{-- Add New Status Card --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/80 bg-gray-50/60 dark:bg-slate-800/80 flex items-center gap-2.5">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400">
                <i class="material-icons text-lg">add_circle_outline</i>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">New Status</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Active statuses immediately appear in the log entry selector</p>
            </div>
        </div>

        <div class="p-6">
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-950/40 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('headtrack.status.store') }}" method="POST" x-data="{ active: true, submitting: false }" @submit="submitting = true">
                @csrf
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="flex-1">
                        <input
                            type="text"
                            name="title"
                            placeholder="Status title (e.g. Available, In Meeting, On Official Business)"
                            required
                            value="{{ old('title') }}"
                            class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 px-4 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                        >
                    </div>

                    {{-- Hidden 0 fallback ensures unchecked submits false --}}
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex items-center justify-between sm:justify-start gap-2.5 px-3.5 py-2.5 rounded-xl border border-gray-200 dark:border-slate-600 bg-gray-50/70 dark:bg-slate-900/40 text-sm font-medium text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                        <input type="checkbox" name="is_active" value="1" x-model="active" class="sr-only">
                        <span
                            class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors"
                            :class="active ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-slate-600'"
                        >
                            <span
                                class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform"
                                :class="active ? 'translate-x-4' : 'translate-x-1'"
                            ></span>
                        </span>
                        <span class="text-xs font-semibold" x-text="active ? 'Active' : 'Inactive'">Active</span>
                    </label>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition shrink-0"
                    >
                        <i class="material-icons text-lg">add</i>
                        <span x-text="submitting ? 'Adding...' : 'Add Status'">Add Status</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Statuses Table Card --}}
    <div class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden">
        @if($statuses->count() > 0)
            {{-- Filter Toolbar --}}
            <div class="p-4 sm:px-6 border-b border-gray-100 dark:border-slate-700/80 bg-gray-50/50 dark:bg-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="relative flex-1 max-w-sm">
                    <i class="material-icons text-lg text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">search</i>
                    <input
                        type="text"
                        x-model.debounce.150ms="search"
                        placeholder="Filter statuses..."
                        class="w-full rounded-xl border border-gray-200 dark:border-slate-600 bg-white dark:bg-slate-900/70 pl-10 pr-9 py-2 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                    >
                    <button
                        type="button"
                        x-show="search.length > 0"
                        x-cloak
                        @click="search = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-0.5"
                    >
                        <i class="material-icons text-base">close</i>
                    </button>
                </div>

                <div class="inline-flex items-center rounded-xl bg-gray-100 dark:bg-slate-900/70 p-1 text-xs font-semibold">
                    <button type="button" @click="filter = 'all'"
                        :class="filter === 'all' ? 'bg-white dark:bg-slate-700 text-gray-900 dark:text-white shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                        class="px-3 py-1.5 rounded-lg transition">All</button>
                    <button type="button" @click="filter = 'active'"
                        :class="filter === 'active' ? 'bg-white dark:bg-slate-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                        class="px-3 py-1.5 rounded-lg transition">Active</button>
                    <button type="button" @click="filter = 'inactive'"
                        :class="filter === 'inactive' ? 'bg-white dark:bg-slate-700 text-gray-700 dark:text-gray-200 shadow-sm' : 'text-gray-500 dark:text-gray-400'"
                        class="px-3 py-1.5 rounded-lg transition">Inactive</button>
                </div>
            </div>

            <div class="overflow-x-auto ht-scroll">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-50/80 dark:bg-slate-700/50 border-b border-gray-200/80 dark:border-slate-700 text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        <tr>
                            <th class="px-6 py-3.5 font-semibold w-16">#</th>
                            <th class="px-6 py-3.5 font-semibold">Status Title</th>
                            <th class="px-6 py-3.5 font-semibold w-32">State</th>
                            <th class="px-6 py-3.5 font-semibold text-right w-36">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700/70">
                        @foreach($statuses as $status)
                            <tr
                                x-data="{ editing: false, isActive: {{ $status->is_active ? 'true' : 'false' }} }"
                                x-show="matchesStatus(@js(strtolower($status->title)), {{ $status->is_active ? 'true' : 'false' }})"
                                @keydown.escape="editing = false"
                                class="hover:bg-blue-50/30 dark:hover:bg-slate-700/30 transition-colors"
                            >
                                <td class="px-6 py-3.5 text-gray-400 dark:text-slate-500 font-medium">#{{ $status->id }}</td>

                                <td class="px-6 py-3.5">
                                    {{-- View Mode --}}
                                    <div x-show="!editing" class="flex items-center gap-2.5">
                                        <span class="h-2.5 w-2.5 rounded-full shrink-0 {{ $status->is_active ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-slate-600' }}"></span>
                                        <span class="font-semibold text-gray-900 dark:text-white">{{ $status->title }}</span>
                                    </div>

                                    {{-- Inline Edit Mode --}}
                                    <form
                                        x-show="editing"
                                        x-cloak
                                        action="{{ route('headtrack.status.update', $status) }}"
                                        method="POST"
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <input
                                            type="text"
                                            name="title"
                                            value="{{ $status->title }}"
                                            required
                                            class="rounded-lg border border-blue-400 dark:border-blue-500 bg-white dark:bg-slate-900 px-3 py-1.5 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500/20 outline-none w-56"
                                        >

                                        <input type="hidden" name="is_active" value="0">
                                        <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300 cursor-pointer select-none px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-slate-600 bg-gray-50 dark:bg-slate-800">
                                            <input type="checkbox" name="is_active" value="1" x-model="isActive"
                                                   class="w-3.5 h-3.5 text-emerald-600 rounded border-gray-300 focus:ring-emerald-500">
                                            <span>Active</span>
                                        </label>

                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition">
                                            <i class="material-icons text-sm">check</i>
                                            <span>Save</span>
                                        </button>
                                        <button type="button" @click="editing = false"
                                                class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-slate-600 text-gray-600 dark:text-gray-300 text-xs font-medium hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                                            Cancel
                                        </button>
                                    </form>
                                </td>

                                <td class="px-6 py-3.5">
                                    @if($status->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600 dark:bg-slate-700 dark:text-gray-400">
                                            Inactive
                                        </span>
                                    @endif
                                </td>

                                <td class="px-6 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1">
                                        <button
                                            type="button"
                                            @click="editing = !editing"
                                            :title="editing ? 'Close editor' : 'Edit status'"
                                            :class="editing ? 'bg-blue-50 text-blue-600 dark:bg-blue-500/20 dark:text-blue-300' : 'text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-500/15'"
                                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg transition"
                                        >
                                            <i class="material-icons text-lg" x-text="editing ? 'close' : 'edit'">edit</i>
                                        </button>

                                        <form
                                            action="{{ route('headtrack.status.destroy', $status) }}"
                                            method="POST"
                                            class="inline"
                                            @submit.prevent="$dispatch('open-confirm', {
                                                form: $el,
                                                title: 'Delete Status?',
                                                message: @js('Are you sure you want to delete the status "' . $status->title . '"? Existing logs referencing it may lose their status label.'),
                                                confirmText: 'Delete Status',
                                                variant: 'danger'
                                            })"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    title="Delete status"
                                                    class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-500/15 transition">
                                                <i class="material-icons text-lg">delete_outline</i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($statuses->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-slate-700/80 bg-gray-50/40 dark:bg-slate-800/60">
                    {{ $statuses->links() }}
                </div>
            @endif
        @else
            <div class="text-center py-14 px-6">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gray-100 dark:bg-slate-700/60 text-gray-400 dark:text-slate-500 mb-3">
                    <i class="material-icons text-3xl">tune</i>
                </div>
                <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">No statuses configured yet</p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Add your first availability status using the form above.</p>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    function statusPage() {
        return {
            search: '',
            filter: 'all',
            matchesStatus(title, isActive) {
                if (this.filter === 'active' && !isActive) return false;
                if (this.filter === 'inactive' && isActive) return false;
                const q = this.search.trim().toLowerCase();
                if (!q) return true;
                return title.includes(q);
            },
        };
    }
</script>
@endpush
