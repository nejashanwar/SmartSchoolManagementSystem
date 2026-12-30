<section x-data="{ filtersOpen: true }" class="hrm-filter-section space-y-3">
    <div class="hrm-module-heading flex flex-wrap items-center justify-between gap-3 rounded-2xl border px-5 py-4">
        <div>
            <h3 class="text-base font-bold">{{ $filterTitle }}</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $filterDescription }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="toggleForms" aria-expanded="{{ $formsOpen ? 'true' : 'false' }}"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-800 transition hover:bg-blue-100 dark:border-blue-800 dark:bg-blue-950 dark:text-blue-200 dark:hover:bg-blue-900">
                {{ $formsOpen ? __('Hide forms') : __('Show forms') }}
            </button>
            <button type="button" @click="filtersOpen = ! filtersOpen" :aria-expanded="filtersOpen.toString()"
                aria-controls="{{ $filterId }}"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span x-text="filtersOpen ? @js(__('Hide filters')) : @js(__('Show filters'))"></span>
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>
    </div>

    <div id="{{ $filterId }}" x-cloak x-show="filtersOpen" x-transition
        class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 dark:border-gray-700 dark:bg-gray-900">
        <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
            {{ __('Search payroll records') }}
            <input type="search" wire:model.live.debounce.300ms="search"
                placeholder="{{ $searchPlaceholder }}"
                class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
        </label>
        <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">
            {{ __('Status') }}
            <select wire:model.live="statusFilter"
                class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                <option value="">{{ __('All statuses') }}</option>
                @foreach ($statusOptions as $status)
                    <option value="{{ $status }}">{{ __(str($status)->replace('_', ' ')->title()->toString()) }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end sm:col-span-2">
            <button type="button" wire:click="clearFilters"
                class="min-h-11 rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                {{ __('Clear filters') }}
            </button>
        </div>
    </div>
</section>
