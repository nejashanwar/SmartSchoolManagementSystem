<div class="space-y-5 hrm-attendance-report">
    <div><h3 class="text-base font-semibold">{{ __('Staff Attendance Reports') }}</h3><p class="text-sm text-gray-500">{{ __('Daily, monthly, absence, late arrival and department summaries use staff attendance records only.') }}</p></div>
    <div class="hrm-al-filter-panel" x-data="{ filtersOpen: true }">
        <div class="hrm-al-filter-row">
            <div class="hrm-al-filter-fields" x-show="filtersOpen" x-transition x-cloak>
                <label>{{ __('Report') }}
                    <select wire:model.live="reportMode">
                        <option value="daily">{{ __('Daily attendance') }}</option>
                        <option value="monthly">{{ __('Monthly attendance') }}</option>
                        <option value="absences">{{ __('Absence report') }}</option>
                        <option value="late">{{ __('Late arrival report') }}</option>
                    </select>
                </label>
                @if($reportMode === 'daily')
                    <label>{{ __('Attendance date') }}
                        <input type="date" wire:model.live="reportDate">
                    </label>
                @else
                    <label>{{ __('Month') }}
                        <input type="month" wire:model.live="reportMonth">
                    </label>
                @endif
                <label>{{ __('Department') }}
                    <select wire:model.live="departmentId">
                        <option value="">{{ __('All departments') }}</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->id }}">{{ $department->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="hrm-al-filter-actions">
                <button x-show="filtersOpen" x-cloak type="button" wire:click="clearFilters" class="hrm-al-clear-button">{{ __('Clear filters') }}</button>
                <button type="button" class="hrm-al-toggle-button"
                    x-on:click="filtersOpen = !filtersOpen"
                    x-bind:aria-expanded="filtersOpen.toString()">
                    <span x-text="filtersOpen ? @js(__('Hide')) : @js(__('Expand'))"></span>
                    <span class="hrm-al-filter-chevron" x-bind:class="{ 'is-open': filtersOpen }" aria-hidden="true">⌄</span>
                </button>
            </div>
        </div>
    </div>
    <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-6">@foreach(['present','absent','late','half_day','excused','on_leave'] as $status)<div class="rounded-xl border p-4"><div class="text-xs text-gray-500">{{ __(str($status)->replace('_',' ')->title()->toString()) }}</div><div class="mt-1 text-2xl font-semibold">{{ $summary->get($status, 0) }}</div></div>@endforeach</div>
    <section class="space-y-3"><h4 class="text-sm font-semibold">{{ __('Department summary') }}</h4><div class="overflow-x-auto rounded-xl border"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Department') }}</th><th class="p-3">{{ __('Recorded') }}</th><th class="p-3">{{ __('Present') }}</th><th class="p-3">{{ __('Absent') }}</th><th class="p-3">{{ __('Late') }}</th><th class="p-3">{{ __('On leave') }}</th></tr></thead><tbody class="divide-y">@forelse($departmentSummaries as $department)<tr><td class="p-3">{{ $department->name }}</td><td class="p-3">{{ $department->recorded }}</td><td class="p-3">{{ $department->present_count }}</td><td class="p-3">{{ $department->absent_count }}</td><td class="p-3">{{ $department->late_count }}</td><td class="p-3">{{ $department->leave_count }}</td></tr>@empty<tr><td colspan="6" class="p-5 text-center text-gray-500">{{ __('No department attendance data for this period.') }}</td></tr>@endforelse</tbody></table></div></section>
    <section class="space-y-3"><h4 class="text-sm font-semibold">{{ __('Attendance details') }}</h4><div class="overflow-x-auto rounded-xl border"><table class="w-full min-w-[1000px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Date / session') }}</th><th class="p-3">{{ __('Employee') }}</th><th class="p-3">{{ __('Department') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3">{{ __('Check-in') }}</th><th class="p-3">{{ __('Check-out') }}</th><th class="p-3">{{ __('Approved by') }}</th></tr></thead><tbody class="divide-y">@forelse($records as $record)<tr><td class="p-3">{{ $record->attendance_date->format('Y-m-d') }}<div class="text-xs text-gray-500">{{ $record->session->name }} · {{ $record->session->shift_code }}</div></td><td class="p-3">{{ $record->employee->full_name }}<div class="text-xs text-gray-500">{{ $record->employee->employee_number }}</div></td><td class="p-3">{{ $record->employee->department->name }}</td><td class="p-3">{{ __(str($record->status)->replace('_',' ')->title()->toString()) }}</td><td class="p-3">{{ $record->check_in_at?->format('H:i') ?? '—' }}</td><td class="p-3">{{ $record->check_out_at?->format('H:i') ?? '—' }}</td><td class="p-3">{{ $record->approver?->name }}</td></tr>@empty<tr><td colspan="7" class="p-5 text-center text-gray-500">{{ __('No attendance records found.') }}</td></tr>@endforelse</tbody></table></div>{{ $records->links() }}</section>
</div>
