<div class="space-y-6 hrm-al-form-workspace">
    <section class="space-y-4"><div class="flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-base font-semibold">{{ __('Leave Types') }}</h3><p class="text-sm text-gray-500">{{ __('Configure paid rules, annual entitlement, accrual, carryover, weekends and holidays for each leave type.') }}</p></div>@can('Create:HrmLeaveType')<button wire:click="create" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Add leave type') }}</button>@endcan</div>
        <div class="hrm-al-filter-panel" x-data="{ filtersOpen: true }">
            <div class="hrm-al-filter-row">
                <div class="hrm-al-filter-fields" x-show="filtersOpen" x-transition x-cloak>
                    <label>{{ __('Search leave types') }}
                        <input type="search" wire:model.live.debounce.300ms="typeSearch" placeholder="{{ __('Search by name or code...') }}">
                    </label>
                    <label>{{ __('Status') }}
                        <select wire:model.live="typeStatusFilter">
                            <option value="">{{ __('All statuses') }}</option>
                            <option value="1">{{ __('Active') }}</option>
                            <option value="0">{{ __('Inactive') }}</option>
                        </select>
                    </label>
                </div>
                <div class="hrm-al-filter-actions">
                    <button x-show="filtersOpen" x-cloak type="button" wire:click="clearTypeFilters" class="hrm-al-clear-button">{{ __('Clear filters') }}</button>
                    <button type="button" class="hrm-al-toggle-button"
                        x-on:click="filtersOpen = !filtersOpen"
                        x-bind:aria-expanded="filtersOpen.toString()">
                        <span x-text="filtersOpen ? @js(__('Hide')) : @js(__('Expand'))"></span>
                        <span class="hrm-al-filter-chevron" x-bind:class="{ 'is-open': filtersOpen }" aria-hidden="true">⌄</span>
                    </button>
                </div>
            </div>
        </div>
        @if($formOpen)<form wire:submit="saveType" class="hrm-al-form grid gap-4 rounded-xl border p-4 md:grid-cols-2"><label class="grid gap-1 text-sm">{{ __('Code') }}<input wire:model="data.code" maxlength="40" class="rounded-lg border-gray-300 uppercase dark:bg-gray-900">@error('data.code')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Name') }}<input wire:model="data.name" maxlength="120" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.name')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Annual entitlement (days)') }}<input type="number" min="0" max="366" step="0.25" wire:model="data.annual_entitlement_days" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><label class="grid gap-1 text-sm">{{ __('Accrual per month (days)') }}<input type="number" min="0" max="31" step="0.01" wire:model="data.accrual_days_per_month" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><label class="grid gap-1 text-sm">{{ __('Carryover limit (days)') }}<input type="number" min="0" max="366" step="0.25" wire:model="data.carryover_limit_days" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><label class="grid gap-1 text-sm">{{ __('Minimum notice (days)') }}<input type="number" min="0" max="365" wire:model="data.minimum_notice_days" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><label class="grid gap-1 text-sm">{{ __('Maximum consecutive days') }}<input type="number" min="1" max="366" wire:model="data.maximum_consecutive_days" class="rounded-lg border-gray-300 dark:bg-gray-900"></label><div class="grid gap-2 rounded-lg bg-gray-50 p-3 text-sm dark:bg-gray-900"><label class="flex items-center gap-2"><input type="checkbox" wire:model="data.is_paid">{{ __('Paid leave') }}</label><label class="flex items-center gap-2"><input type="checkbox" wire:model="data.requires_document">{{ __('Supporting document required') }}</label><label class="flex items-center gap-2"><input type="checkbox" wire:model="data.exclude_weekends">{{ __('Exclude weekends when counting leave') }}</label><label class="flex items-center gap-2"><input type="checkbox" wire:model="data.exclude_holidays">{{ __('Exclude public holidays when counting leave') }}</label><label class="flex items-center gap-2"><input type="checkbox" wire:model="data.is_active">{{ __('Active') }}</label></div><label class="grid gap-1 text-sm md:col-span-2">{{ __('Description') }}<textarea wire:model="data.description" rows="3" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea></label><div class="flex gap-2 md:col-span-2"><button class="rounded-lg bg-primary-600 px-4 py-2 text-white">{{ __('Save leave type') }}</button><button type="button" wire:click="cancel" class="rounded-lg border px-4 py-2">{{ __('Cancel') }}</button></div></form>@endif
        <div class="overflow-x-auto rounded-xl border"><table class="hrm-al-table w-full min-w-[1000px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Leave type') }}</th><th class="p-3">{{ __('Policy') }}</th><th class="p-3">{{ __('Entitlement / accrual') }}</th><th class="p-3">{{ __('Requests') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3"></th></tr></thead><tbody class="divide-y">@forelse($leaveTypes as $leaveType)<tr><td class="p-3"><div class="font-medium">{{ $leaveType->name }}</div><div class="text-xs text-gray-500">{{ $leaveType->code }}</div></td><td class="p-3">{{ $leaveType->is_paid ? __('Paid') : __('Unpaid') }} · {{ $leaveType->exclude_weekends ? __('Excludes weekends') : __('Counts weekends') }}<div class="text-xs text-gray-500">{{ $leaveType->exclude_holidays ? __('Excludes holidays') : __('Counts holidays') }} · {{ $leaveType->requires_document ? __('Document required') : __('Document optional') }}</div></td><td class="p-3">{{ $leaveType->annual_entitlement_days ?? '—' }} / {{ $leaveType->accrual_days_per_month }}<div class="text-xs text-gray-500">{{ __('Carryover') }}: {{ $leaveType->carryover_limit_days }}</div></td><td class="p-3">{{ $leaveType->requests_count }}</td><td class="p-3">{{ $leaveType->is_active ? __('Active') : __('Inactive') }}</td><td class="p-3 text-right"><div class="flex justify-end gap-2">
        @can('Update:HrmLeaveType')
            <button wire:click="edit({{ $leaveType->id }})" class="text-primary-600">{{ __('Edit') }}</button>
            <button wire:click="toggleTypeStatus({{ $leaveType->id }})"
                class="{{ $leaveType->is_active ? 'text-warning-600' : 'text-success-600' }}">
                {{ $leaveType->is_active ? __('Deactivate') : __('Activate') }}
            </button>
        @endcan
    </div></td></tr>@empty<tr><td colspan="6" class="p-6 text-center text-gray-500">{{ __('No leave types configured.') }}</td></tr>@endforelse</tbody></table></div>
    </section>
    <section class="space-y-4 border-t pt-5"><div class="flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-base font-semibold">{{ __('Public holidays') }}</h3><p class="text-sm text-gray-500">{{ __('Active holidays are excluded when a leave type is configured to exclude holidays.') }}</p></div>@can('Create:HrmHoliday')<button wire:click="createHoliday" class="rounded-lg border px-4 py-2 text-sm">{{ __('Add holiday') }}</button>@endcan</div>
        <div class="hrm-al-filter-panel" x-data="{ filtersOpen: true }">
            <div class="hrm-al-filter-row">
                <div class="hrm-al-filter-fields" x-show="filtersOpen" x-transition x-cloak>
                    <label>{{ __('Search holidays') }}
                        <input type="search" wire:model.live.debounce.300ms="holidaySearch" placeholder="{{ __('Search holiday name...') }}">
                    </label>
                    <label>{{ __('Year') }}
                        <input type="number" min="2000" max="2200" wire:model.live="holidayYearFilter" placeholder="{{ __('All years') }}">
                    </label>
                    <label>{{ __('Status') }}
                        <select wire:model.live="holidayStatusFilter">
                            <option value="">{{ __('All statuses') }}</option>
                            <option value="1">{{ __('Active') }}</option>
                            <option value="0">{{ __('Inactive') }}</option>
                        </select>
                    </label>
                </div>
                <div class="hrm-al-filter-actions">
                    <button x-show="filtersOpen" x-cloak type="button" wire:click="clearHolidayFilters" class="hrm-al-clear-button">{{ __('Clear filters') }}</button>
                    <button type="button" class="hrm-al-toggle-button"
                        x-on:click="filtersOpen = !filtersOpen"
                        x-bind:aria-expanded="filtersOpen.toString()">
                        <span x-text="filtersOpen ? @js(__('Hide')) : @js(__('Expand'))"></span>
                        <span class="hrm-al-filter-chevron" x-bind:class="{ 'is-open': filtersOpen }" aria-hidden="true">⌄</span>
                    </button>
                </div>
            </div>
        </div>
        @if($holidayFormOpen)<form wire:submit="saveHoliday" class="hrm-al-form grid gap-3 rounded-xl border p-4 md:grid-cols-3"><label class="grid gap-1 text-sm">{{ __('Holiday name') }}<input wire:model="holidayData.name" maxlength="160" class="rounded border-gray-300 dark:bg-gray-900">@error('holidayData.name')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Holiday date') }}<input type="date" wire:model="holidayData.holiday_date" class="rounded border-gray-300 dark:bg-gray-900">@error('holidayData.holiday_date')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="flex items-center gap-2 pt-6 text-sm"><input type="checkbox" wire:model="holidayData.is_active">{{ __('Active') }}</label><div class="flex gap-2 md:col-span-3"><button class="rounded-lg bg-primary-600 px-4 py-2 text-sm text-white">{{ __('Save holiday') }}</button><button type="button" wire:click="cancel" class="rounded-lg border px-4 py-2 text-sm">{{ __('Cancel') }}</button></div></form>@endif
        <div class="overflow-x-auto rounded-xl border"><table class="hrm-al-table w-full min-w-[600px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Holiday') }}</th><th class="p-3">{{ __('Date') }}</th><th class="p-3">{{ __('Status') }}</th><th class="p-3"></th></tr></thead><tbody class="divide-y">@forelse($holidays as $holiday)<tr><td class="p-3">{{ $holiday->name }}</td><td class="p-3">{{ $holiday->holiday_date->format('Y-m-d') }}</td><td class="p-3">{{ $holiday->is_active ? __('Active') : __('Inactive') }}</td><td class="p-3 text-right"><div class="flex justify-end gap-3">
        @can('Update:HrmHoliday')
            <button wire:click="editHoliday({{ $holiday->id }})" class="text-primary-600">{{ __('Edit') }}</button>
        @endcan
        @can('Delete:HrmHoliday')
            <button wire:click="deleteHoliday({{ $holiday->id }})"
                wire:confirm="{{ __('Are you sure you want to delete this holiday?') }}"
                class="text-danger-600">{{ __('Delete') }}</button>
        @endcan
    </div></td></tr>@empty<tr><td colspan="4" class="p-5 text-center text-gray-500">{{ __('No holidays configured.') }}</td></tr>@endforelse</tbody></table></div>{{ $holidays->links() }}
    </section>
</div>
