@extends('headtrack._layout')

@section('title', 'Edit Record #' . $headtrack->id)

@section('content')
@php
    $headOptions = $heads->map(function ($h) {
        $name = $h->employee?->full_name ?? ('Emp #' . $h->employee_number);
        $dept = $h->department?->acronym ?: ($h->department?->title ?? '');
        $div = $h->division?->acronym ?: ($h->division?->title ?? '');
        $scope = $div ? ($dept . ' / ' . $div) : $dept;

        return [
            'id'              => (string) $h->id,
            'employee_number' => (string) $h->employee_number,
            'name'            => $name,
            'position'        => $h->position ?? '',
            'department'      => $h->department?->title ?? $dept,
            'scope'           => $scope,
            'place'           => $h->place_of_assignment ?? '',
            'status'          => $h->status ?? '',
            'initials'        => collect(explode(' ', trim($name)))
                ->filter()
                ->take(2)
                ->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))
                ->implode(''),
        ];
    })->values();
@endphp

<div class="max-w-2xl mx-auto space-y-6">
    {{-- Breadcrumb & Header --}}
    <div>
        <div class="flex items-center gap-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 mb-3">
            <a href="{{ route('headtrack.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Dashboard</a>
            <i class="material-icons text-sm">chevron_right</i>
            <a href="{{ route('headtrack.show', $headtrack) }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition">Record #{{ $headtrack->id }}</a>
            <i class="material-icons text-sm">chevron_right</i>
            <span class="text-gray-800 dark:text-gray-200 font-semibold">Edit</span>
        </div>

        <div class="flex items-center gap-3">
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                Edit Head Track Record
            </h1>
            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300">
                #{{ $headtrack->id }}
            </span>
        </div>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Update the date or assigned head / officer in charge for this record.
        </p>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-950/40 px-5 py-4 text-red-800 dark:text-red-200 shadow-sm">
            <div class="flex items-start gap-3">
                <i class="material-icons text-red-500 mt-0.5">error_outline</i>
                <div>
                    <p class="text-sm font-semibold">Please fix the following errors:</p>
                    <ul class="mt-1.5 list-disc list-inside text-sm space-y-1 text-red-700 dark:text-red-300">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- Form Card --}}
    <div
        x-data="editRecordForm({
            initialDate: @js(old('date', $headtrack->date->format('Y-m-d'))),
            originalDate: @js($headtrack->date->format('Y-m-d')),
            initialHeadId: @js((string) old('employee_id', $headtrack->employee_id)),
            heads: @js($headOptions)
        })"
        class="rounded-2xl bg-white dark:bg-slate-800 border border-gray-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden"
    >
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/80 bg-gray-50/60 dark:bg-slate-800/80 flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400">
                <i class="material-icons text-xl">edit_calendar</i>
            </div>
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Update Record Details</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Existing availability logs will remain attached to this record</p>
            </div>
        </div>

        <form
            action="{{ route('headtrack.update', $headtrack) }}"
            method="POST"
            @submit="handleSubmit($event)"
            class="p-6 sm:p-8 space-y-6"
        >
            @csrf
            @method('PUT')

            {{-- Date Field --}}
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <label for="date" class="block text-sm font-semibold text-gray-700 dark:text-gray-200">
                        Date <span class="text-red-500">*</span>
                    </label>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="setDateOffset(0)"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300 hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-blue-500/20 dark:hover:text-blue-300 transition">
                            Today
                        </button>
                        <button type="button" x-show="date !== originalDate" x-cloak @click="date = originalDate"
                            class="px-2.5 py-1 rounded-lg text-xs font-medium bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 hover:bg-amber-100 transition">
                            Reset Date
                        </button>
                    </div>
                </div>
                <div class="relative">
                    <i class="material-icons text-lg text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">calendar_today</i>
                    <input
                        type="date"
                        name="date"
                        id="date"
                        x-model="date"
                        required
                        class="w-full rounded-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 pl-11 pr-4 py-2.5 text-sm text-gray-900 dark:text-white focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
                    >
                </div>
            </div>

            {{-- Searchable Head Picker --}}
            <div>
                <label for="head_search" class="block text-sm font-semibold text-gray-700 dark:text-gray-200 mb-2">
                    Head / Officer in Charge <span class="text-red-500">*</span>
                </label>

                <input type="hidden" name="employee_id" :value="selectedId">

                {{-- Selected Head Chip --}}
                <div
                    x-show="selectedHead"
                    x-cloak
                    class="mb-2.5 flex items-center justify-between gap-3 rounded-xl border border-blue-200 dark:border-blue-500/30 bg-blue-50/70 dark:bg-blue-500/10 px-3.5 py-2.5"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-600 text-white text-xs font-bold"
                             x-text="selectedHead?.initials || 'NA'"></div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="selectedHead?.name"></p>
                            <p class="text-xs text-gray-600 dark:text-gray-300 truncate">
                                <span x-text="selectedHead?.position"></span>
                                <template x-if="selectedHead?.scope">
                                    <span x-text="' · ' + selectedHead.scope"></span>
                                </template>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="selectedId = ''"
                        class="text-xs font-semibold text-blue-700 dark:text-blue-300 hover:underline shrink-0">
                        Change
                    </button>
                </div>

                {{-- Search Input --}}
                <div class="relative">
                    <i class="material-icons text-lg text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">search</i>
                    <input
                        type="text"
                        id="head_search"
                        x-model="search"
                        placeholder="Search by name, emp #, position, department, or division..."
                        class="w-full rounded-t-xl border border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/70 pl-10 pr-9 py-2.5 text-sm text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-slate-500 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition"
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

                {{-- Scrollable Head List --}}
                <div class="max-h-60 overflow-y-auto ht-scroll rounded-b-xl border border-t-0 border-gray-300 dark:border-slate-600 bg-white dark:bg-slate-900/40 divide-y divide-gray-100 dark:divide-slate-700/70">
                    <template x-for="item in filteredHeads" :key="item.id">
                        <button
                            type="button"
                            @click="selectedId = item.id; missingError = false"
                            :class="selectedId === item.id
                                ? 'bg-blue-50 dark:bg-blue-500/15'
                                : 'hover:bg-gray-50 dark:hover:bg-slate-700/50'"
                            class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left transition"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    :class="selectedId === item.id
                                        ? 'bg-blue-600 text-white'
                                        : 'bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-gray-300'"
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold transition"
                                    x-text="item.initials || 'NA'"
                                ></div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white truncate" x-text="item.name"></p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                        <span x-text="item.position"></span>
                                        <template x-if="item.scope">
                                            <span x-text="' · ' + item.scope"></span>
                                        </template>
                                    </p>
                                </div>
                            </div>
                            <i
                                x-show="selectedId === item.id"
                                class="material-icons text-xl text-blue-600 dark:text-blue-400 shrink-0"
                            >check_circle</i>
                        </button>
                    </template>

                    <div x-show="filteredHeads.length === 0" x-cloak class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        No matching head found.
                    </div>
                </div>

                <p x-show="missingError" x-cloak class="mt-2 text-xs font-medium text-red-600 dark:text-red-400 flex items-center gap-1">
                    <i class="material-icons text-sm">info</i>
                    Please select a head or officer in charge before saving.
                </p>
            </div>

            {{-- Form Actions --}}
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-700/80">
                <a href="{{ route('headtrack.show', $headtrack) }}"
                   class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl border border-gray-300 dark:border-slate-600 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-slate-700 transition">
                    Cancel
                </a>
                <button
                    type="submit"
                    :disabled="submitting"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-60 text-sm font-semibold text-white shadow-sm shadow-blue-600/20 transition"
                >
                    <i class="material-icons text-lg" x-text="submitting ? 'hourglass_top' : 'save'">save</i>
                    <span x-text="submitting ? 'Saving...' : 'Save Changes'">Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function editRecordForm({ initialDate, originalDate, initialHeadId, heads }) {
        return {
            date: initialDate,
            originalDate,
            selectedId: initialHeadId,
            heads,
            search: '',
            submitting: false,
            missingError: false,

            get filteredHeads() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.heads;
                return this.heads.filter((h) =>
                    h.name.toLowerCase().includes(q) ||
                    h.employee_number.toLowerCase().includes(q) ||
                    h.position.toLowerCase().includes(q) ||
                    h.department.toLowerCase().includes(q) ||
                    h.scope.toLowerCase().includes(q) ||
                    h.place.toLowerCase().includes(q)
                );
            },

            get selectedHead() {
                return this.heads.find((h) => h.id === this.selectedId) || null;
            },

            setDateOffset(days) {
                const d = new Date();
                d.setDate(d.getDate() + days);
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const dd = String(d.getDate()).padStart(2, '0');
                this.date = `${yyyy}-${mm}-${dd}`;
            },

            handleSubmit(event) {
                if (!this.selectedId) {
                    event.preventDefault();
                    this.missingError = true;
                    return;
                }
                this.submitting = true;
            },
        };
    }
</script>
@endpush
