<x-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">
                    <a href="{{ route('division.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">Divisions</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-gray-700 dark:text-slate-200">Edit</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Edit Division</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                    Update details for <span class="font-medium text-gray-700 dark:text-slate-200">{{ $division->title }}</span>.
                </p>
            </div>
            <a
                href="{{ route('division.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
            >
                Back to List
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <form action="{{ route('division.update', $division) }}" method="POST" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                <div>
                    <label for="department_id" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Department <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="department_id"
                        name="department_id"
                        required
                        class="w-full px-3.5 py-2.5 text-sm rounded-xl border @error('department_id') border-red-500 ring-1 ring-red-500 @else border-gray-300 dark:border-slate-700 @enderror bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    >
                        <option value="">Select a department...</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $division->department_id) === (string) $department->id)>
                                {{ $department->acronym ? "{$department->acronym} — {$department->title}" : $department->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('department_id')
                        <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="title" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                            Division Title <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="{{ old('title', $division->title) }}"
                            required
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border @error('title') border-red-500 ring-1 ring-red-500 @else border-gray-300 dark:border-slate-700 @enderror bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                        >
                        @error('title')
                            <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="acronym" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                            Acronym <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="acronym"
                            name="acronym"
                            value="{{ old('acronym', $division->acronym) }}"
                            required
                            maxlength="50"
                            class="w-full px-3.5 py-2.5 text-sm rounded-xl border @error('acronym') border-red-500 ring-1 ring-red-500 @else border-gray-300 dark:border-slate-700 @enderror bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                        >
                        @error('acronym')
                            <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="active" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="active"
                        name="active"
                        required
                        class="w-full sm:w-56 px-3.5 py-2.5 text-sm rounded-xl border @error('active') border-red-500 ring-1 ring-red-500 @else border-gray-300 dark:border-slate-700 @enderror bg-gray-50 dark:bg-slate-800 text-gray-900 dark:text-white focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/40 focus:border-blue-500"
                    >
                        <option value="1" @selected((string) old('active', $division->active ? '1' : '0') === '1')>Active</option>
                        <option value="0" @selected((string) old('active', $division->active ? '1' : '0') === '0')>Inactive</option>
                    </select>
                    @error('active')
                        <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-800">
                    <a
                        href="{{ route('division.index') }}"
                        class="px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        class="px-5 py-2.5 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors"
                    >
                        Update Division
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layout>
