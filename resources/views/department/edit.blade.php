<x-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        <!-- Breadcrumb & Header -->
        <div class="flex items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-slate-400 mb-1">
                    <a href="{{ route('department.index') }}" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">Departments</a>
                    <span aria-hidden="true">/</span>
                    <span class="text-gray-700 dark:text-slate-200">Edit</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-gray-900 dark:text-white">Edit Department</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-slate-400">
                    Update details for <span class="font-medium text-gray-700 dark:text-slate-200">{{ $department->title }}</span>.
                </p>
            </div>
            <a
                href="{{ route('department.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-gray-700 dark:text-slate-200 hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors"
            >
                Back to List
            </a>
        </div>

        <!-- Form Card -->
        <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <form action="{{ route('department.update', $department) }}" method="POST" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="title" class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-slate-200">
                            Department Title <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="{{ old('title', $department->title) }}"
                            required
                            maxlength="255"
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
                            value="{{ old('acronym', $department->acronym) }}"
                            required
                            maxlength="10"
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
                        <option value="1" @selected((string) old('active', $department->active ? '1' : '0') === '1')>Active</option>
                        <option value="0" @selected((string) old('active', $department->active ? '1' : '0') === '0')>Inactive</option>
                    </select>
                    @error('active')
                        <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-slate-800">
                    <a
                        href="{{ route('department.index') }}"
                        class="px-4 py-2.5 text-sm font-semibold rounded-xl border border-gray-300 dark:border-slate-700 text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors"
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        class="px-5 py-2.5 text-sm font-semibold rounded-xl bg-blue-600 hover:bg-blue-700 text-white shadow-sm transition-colors"
                    >
                        Update Department
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layout>
