<div class="hrm-report-workspace space-y-6 print:space-y-3">
    <section x-data="{ filtersOpen: true }" class="hrm-report-filter-panel print:hidden">
        <header class="hrm-report-filter-heading">
            <div>
                <h3>{{ __('Report filters') }}</h3>
                <p>{{ __('Choose a date range, department, employee and status to update this report.') }}</p>
            </div>
            <button
                type="button"
                @click="filtersOpen = ! filtersOpen"
                :aria-expanded="filtersOpen.toString()"
                aria-controls="hrm-report-filters"
                class="hrm-report-toggle-button"
            >
                <span x-text="filtersOpen ? @js(__('Hide filters')) : @js(__('Show filters'))"></span>
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd"/>
                </svg>
            </button>
        </header>

        <form
            id="hrm-report-filters"
            x-cloak
            x-show="filtersOpen"
            x-transition
            class="hrm-report-filter-fields"
        >
            <label>
                {{ __('From') }}
                <input type="date" wire:model.live="from">
            </label>
            <label>
                {{ __('To') }}
                <input type="date" wire:model.live="to">
            </label>
            <label>
                {{ __('Department') }}
                <select wire:model.live="departmentId">
                    <option value="">{{ __('All departments') }}</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                {{ __('Employee') }}
                <select wire:model.live="employeeId">
                    <option value="">{{ __('All employees') }}</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->employee_number }} · {{ $employee->full_name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                {{ __('Status') }}
                <select wire:model.live="status">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach (['active', 'on_leave', 'separated', 'draft', 'submitted', 'under_review', 'shortlisted', 'selected', 'rejected', 'present', 'absent', 'late', 'approved', 'pending', 'paid', 'not_yet_paid', 'payment_pending', 'payment_failed', 'partially_paid', 'failed', 'reviewed', 'acknowledged', 'registered', 'attended', 'completed', 'in_progress'] as $statusOption)
                        <option value="{{ $statusOption }}">{{ __(str($statusOption)->replace('_', ' ')->title()->toString()) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="hrm-report-filter-actions">
                <button type="button" wire:click="clearFilters">{{ __('Clear filters') }}</button>
            </div>
        </form>
    </section>

    <header class="hrm-report-heading-card">
        <div>
            <h2>{{ __($report['title']) }}</h2>
            <p>{{ __('Generated at') }}: {{ $report['generated_at'] }} · {{ number_format(count($report['rows'])) }} {{ __('detail rows') }}</p>
        </div>
        <div class="hrm-report-heading-actions print:hidden">
            <button type="button" onclick="window.print()">{{ __('Print') }}</button>
            @if ($canExport)
                <button type="button" wire:click="exportPdf">{{ __('Export PDF') }}</button>
                <button type="button" wire:click="exportExcel" class="is-primary">{{ __('Export Excel') }}</button>
            @endif
        </div>
    </header>

    <section class="hrm-report-summary-grid grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($report['summary'] as [$label, $value])
            <article class="hrm-report-summary-card" style="--hrm-report-delay: {{ min($loop->index, 8) * 45 }}ms">
                <p>{{ __($label) }}</p>
                <strong>
                    @if (is_numeric($value) && str_contains(strtolower($label), 'salary'))
                        ETB {{ number_format((float) $value, 2) }}
                    @elseif (is_numeric($value) && str_contains(strtolower($label), 'percent'))
                        {{ number_format((float) $value, 2) }}%
                    @else
                        {{ $value }}
                    @endif
                </strong>
            </article>
        @endforeach
    </section>

    <section class="hrm-report-chart-grid grid gap-4 xl:grid-cols-2">
        @foreach ($reportCharts as $chart)
            <article class="hrm-report-chart-card">
                <header>
                    <div>
                        <h3>{{ $chart['title'] }}</h3>
                        <p>{{ $chart['description'] }}</p>
                    </div>
                    <span>{{ __(str($chart['type'])->title()->toString()) }}</span>
                </header>
                @if (count($chart['data']['labels']) > 0)
                    <div class="hrm-report-chart-canvas">
                        @livewire(
                            \App\Livewire\Hrm\Charts\HrmReportChart::class,
                            ['chartData' => $chart['data'], 'chartType' => $chart['type']],
                            key('hrm-report-chart-'.md5(json_encode($chart)))
                        )
                    </div>
                @else
                    <div class="hrm-report-chart-empty">{{ __('No chart data matches these filters.') }}</div>
                @endif
            </article>
        @endforeach
    </section>

    @foreach ($report['sections'] ?? [] as $section)
        <section class="hrm-report-section-card">
            <header>
                <h3>{{ $section['title'] }}</h3>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            @foreach ($section['columns'] as $column)
                                <th class="p-2">{{ __($column) }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($section['rows'] as $row)
                            <tr>
                                @foreach ($row as $cell)
                                    <td class="p-2">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($section['columns']) }}" class="p-3 text-gray-500">{{ __('No records match these filters.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach

    <section class="hrm-report-section-card">
        <header>
            <h3>{{ __('Detailed report records') }}</h3>
        </header>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr>
                        @foreach ($report['columns'] as $column)
                            <th class="p-2">{{ __($column) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($displayRows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="p-2">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['columns']) }}" class="p-5 text-center text-gray-500">{{ __('No records match these filters.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if (count($report['rows']) > count($displayRows))
            <p class="hrm-report-row-limit print:hidden">{{ __('Showing the first 200 rows. Exports include up to 5,000 rows.') }}</p>
        @endif
    </section>
</div>
