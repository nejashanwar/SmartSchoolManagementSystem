<div class="employee-management-ui space-y-6">

<style>
.employee-management-ui {
    --employee-brand: #172b4d;
    --employee-border: #dce3ec;
    --employee-muted: #64748b;
    color: #172033;
    width: 100%;
    min-width: 0;
    font-size: 14px;
}

.employee-management-ui h3 {
    color: var(--employee-brand);
    font-size: 1.2rem;
    font-weight: 750;
    letter-spacing: -.025em;
}

.employee-management-ui h4 {
    color: var(--employee-brand);
    font-size: 1rem;
    font-weight: 700;
}

.employee-management-ui .history-panel {
    border: 1px solid var(--employee-border);
    border-radius: 14px;
    background: #fff;
    padding: 1.25rem;
    box-shadow: 0 4px 18px rgba(23, 43, 77, .045);
}

.employee-management-ui label {
    display: grid;
    gap: .5rem;
    color: #334155;
    font-size: .85rem;
    font-weight: 650;
}

.employee-management-ui input,
.employee-management-ui select {
    width: 100%;
    min-height: 46px;
    padding: .7rem .9rem;
    border: 1px solid #cbd5e1;
    border-radius: 9px;
    background: #fff;
    color: #172033;
    font-size: .9rem;
}

.employee-management-ui input:focus,
.employee-management-ui select:focus {
    border-color: var(--employee-brand);
    outline: none;
    box-shadow: 0 0 0 3px rgba(23, 43, 77, .12);
}

.employee-management-ui button {
    min-height: 40px;
    border-radius: 9px;
    padding: .6rem 1rem;
    font-size: .85rem;
    font-weight: 700;
}

.employee-management-ui .history-primary {
    background: #172b4d;
    color: #fff;
    border: 1px solid #172b4d;
}

.employee-management-ui .history-secondary {
    background: #fff;
    color: #334155;
    border: 1px solid #cbd5e1;
}

.employee-management-ui .history-table-wrap {
    overflow-x: auto;
    border: 1px solid var(--employee-border);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 3px 14px rgba(23, 43, 77, .04);
}

.employee-management-ui table {
    width: 100%;
    min-width: 1250px;
    border-collapse: separate;
    border-spacing: 0;
    font-size: .83rem;
}

.employee-management-ui thead {
    background: #edf2f8;
}

.employee-management-ui thead th {
    padding: 1rem .9rem;
    color: #334967;
    font-size: .7rem;
    font-weight: 800;
    letter-spacing: .055em;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
    border-bottom: 1px solid #d8e1ec;
}

.employee-management-ui tbody td {
    padding: .95rem .9rem;
    color: #334155;
    line-height: 1.6;
    vertical-align: top;
    border-bottom: 1px solid #edf1f5;
}

.employee-management-ui tbody tr:hover {
    background: #f5f8fc;
}

.employee-management-ui tbody tr:last-child td {
    border-bottom: 0;
}

.employee-management-ui .history-value {
    display: block;
    min-width: 120px;
    max-width: 260px;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    border-radius: 8px;
    padding: .55rem .65rem;
    background: #f5f7fa;
    color: #475569;
}

.employee-management-ui .history-after {
    background: #eff6ff;
    color: #1e40af;
}

.employee-management-ui .history-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: .3rem .65rem;
    font-size: .7rem;
    font-weight: 750;
    white-space: nowrap;
}

.employee-management-ui .history-success {
    background: #dcfce7;
    color: #166534;
}

.employee-management-ui .history-failed {
    background: #fee2e2;
    color: #991b1b;
}

.employee-management-ui .history-neutral {
    background: #e2e8f0;
    color: #334155;
}

.employee-management-ui nav[role="navigation"] {
    padding: .75rem 0;
}

.employee-management-ui nav[role="navigation"] a,
.employee-management-ui nav[role="navigation"] span {
    border-radius: 8px;
}

.dark .employee-management-ui {
    color: #e2e8f0;
}

.dark .employee-management-ui h3,
.dark .employee-management-ui h4 {
    color: #e2eaf5;
}

.dark .employee-management-ui .history-panel,
.dark .employee-management-ui .history-table-wrap {
    border-color: #334155;
    background: #111c2d;
    box-shadow: none;
}

.dark .employee-management-ui label {
    color: #d3deeb;
}

.dark .employee-management-ui input,
.dark .employee-management-ui select {
    border-color: #475569;
    background: #0f172a;
    color: #e2e8f0;
}

.dark .employee-management-ui thead {
    background: #1b2a40;
}

.dark .employee-management-ui thead th {
    border-color: #334155;
    color: #cbd9eb;
}

.dark .employee-management-ui tbody td {
    border-color: #29384c;
    color: #d5deea;
}

.dark .employee-management-ui tbody tr:hover {
    background: #1a2a40;
}

.dark .employee-management-ui .history-value {
    background: #0b1422;
    color: #dbe5f1;
}

.dark .employee-management-ui .history-after {
    background: #172c4b;
    color: #bfdbfe;
}

.dark .employee-management-ui .history-neutral {
    background: #334155;
    color: #e2e8f0;
}

.dark .employee-management-ui .history-secondary {
    border-color: #475569;
    background: #1e293b;
    color: #e2e8f0;
}

@media (max-width: 640px) {
    .employee-management-ui .history-panel {
        padding: 1rem;
    }
}
</style>

    {{-- PAGE HEADER --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h3>{{ __('Employee History') }}</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                {{ __('A detailed audit trail of employee changes, including who made each change and the before and after values.') }}
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-gray-700 dark:bg-gray-900">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                {{ __('History Records') }}
            </p>
            <p class="mt-1 text-2xl font-extrabold text-gray-800 dark:text-white">
                {{ $history->total() }}
            </p>
        </div>
    </div>

    {{-- COLLAPSIBLE FILTERS --}}
    <section
        class="history-panel space-y-4"
        x-data="{ filtersOpen: true }"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4>{{ __('Employee History Filters') }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ __('Find history by employee, status or date range.') }}
                </p>
            </div>

            <button
                type="button"
                @click="filtersOpen = !filtersOpen"
                class="history-secondary inline-flex items-center gap-2"
            >
                <span x-show="filtersOpen">{{ __('Hide Filters') }}</span>
                <span x-show="!filtersOpen" x-cloak>{{ __('Show Filters') }}</span>
                <svg
                    class="h-4 w-4 transition-transform"
                    :class="filtersOpen ? 'rotate-180' : ''"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>

        <div x-show="filtersOpen" x-transition>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <label>
                    {{ __('Search employees') }}
                    <input
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        placeholder="{{ __('Name or employee number') }}"
                    >
                </label>

                <label>
                    {{ __('Employee') }}
                    <select wire:model.live="employeeId">
                        <option value="">{{ __('All employees') }}</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}">
                                {{ trim($employee->first_name.' '.$employee->middle_name.' '.$employee->last_name) }}
                                · {{ $employee->employee_number }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    {{ __('Status') }}
                    <select wire:model.live="statusFilter">
                        <option value="">{{ __('All statuses') }}</option>
                        <option value="success">{{ __('Success') }}</option>
                        <option value="failed">{{ __('Failed') }}</option>
                    </select>
                </label>

                <label>
                    {{ __('Date From') }}
                    <input type="date" wire:model.live="dateFrom">
                </label>

                <label>
                    {{ __('Date To') }}
                    <input type="date" wire:model.live="dateTo">
                </label>
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-4 dark:border-gray-700">
                <button
                    type="button"
                    wire:click="clearFilters"
                    class="history-secondary"
                >
                    {{ __('Clear Filters') }}
                </button>
            </div>
        </div>
    </section>

    {{-- EMPLOYEE HISTORY TABLE --}}
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4>{{ __('History Details') }}</h4>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    {{ __('Each changed field is displayed separately with its previous and current value.') }}
                </p>
            </div>

            <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">
                {{ __('Showing') }} {{ count($historyRows) }} {{ __('change rows on this page') }}
            </span>
        </div>

        <div class="history-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Date / Time') }}</th>
                        <th>{{ __('Employee') }}</th>
                        <th>{{ __('Action') }}</th>
                        <th>{{ __('Actor') }}</th>
                        <th>{{ __('Field') }}</th>
                        <th>{{ __('Before') }}</th>
                        <th>{{ __('After') }}</th>
                        <th>{{ __('Status') }}</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($historyRows as $row)
                        <tr>
                            <td class="whitespace-nowrap">
                                <span class="font-semibold text-gray-800 dark:text-gray-100">
                                    {{ $row['date']?->format('Y-m-d') ?? '—' }}
                                </span>
                                <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                    {{ $row['date']?->format('H:i:s') ?? '—' }}
                                </span>
                            </td>

                            <td>
                                <span class="block font-semibold text-gray-800 dark:text-gray-100">
                                    {{ $row['employee'] }}
                                </span>
                                <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                    {{ $row['employee_number'] }}
                                </span>
                            </td>

                            <td>
                                <span class="font-semibold text-gray-700 dark:text-gray-200">
                                    {{ __($row['action']) }}
                                </span>
                            </td>

                            <td>{{ $row['actor'] }}</td>

                            <td>
                                <span class="font-semibold text-gray-700 dark:text-gray-200">
                                    {{ __($row['field']) }}
                                </span>
                            </td>

                            <td>
                                <span class="history-value">
                                    {{ $row['before'] }}
                                </span>
                            </td>

                            <td>
                                <span class="history-value history-after">
                                    {{ $row['after'] }}
                                </span>
                            </td>

                            <td>
                                @php
                                    $statusClass = match (strtolower((string) $row['status'])) {
                                        'success' => 'history-success',
                                        'failed', 'error' => 'history-failed',
                                        default => 'history-neutral',
                                    };
                                @endphp

                                <span class="history-badge {{ $statusClass }}">
                                    {{ __(ucfirst((string) $row['status'])) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <div class="mx-auto max-w-md">
                                    <p class="text-base font-bold text-gray-700 dark:text-gray-200">
                                        {{ __('No employee history found') }}
                                    </p>
                                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                        {{ __('No history records match the selected filters, or no employee changes have been recorded yet.') }}
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $history->links() }}
        </div>
    </section>
</div>
