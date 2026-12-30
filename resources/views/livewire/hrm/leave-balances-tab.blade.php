<div class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3"><div><h3 class="text-base font-semibold">{{ __('Leave Balances') }}</h3><p class="text-sm text-gray-500">{{ __('Remaining balance is opening plus earned, less used and pending leave. Every change has a ledger entry.') }}</p></div>@can('Manage:HrmLeaveBalance')<button wire:click="create" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white">{{ __('Set opening balance') }}</button>@endcan</div>
    @if($formOpen)<form wire:submit="saveOpeningBalance" class="hrm-al-form grid gap-4 rounded-xl border p-4 md:grid-cols-2"><label class="grid gap-1 text-sm">{{ __('Employee') }}<select wire:model="data.employee_id" class="rounded border-gray-300 dark:bg-gray-900"><option value="">{{ __('Select an employee') }}</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->employee_number }} · {{ $employee->full_name }}</option>@endforeach</select>@error('data.employee_id')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Leave type') }}<select wire:model="data.leave_type_id" class="rounded border-gray-300 dark:bg-gray-900"><option value="">{{ __('Select leave type') }}</option>@foreach($leaveTypes as $type)<option value="{{ $type->id }}">{{ $type->name }}</option>@endforeach</select>@error('data.leave_type_id')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Balance year') }}<input type="number" min="2000" max="2200" wire:model="data.period_year" class="rounded border-gray-300 dark:bg-gray-900"></label><label class="grid gap-1 text-sm">{{ __('Opening balance (days)') }}<input type="number" min="0" step="0.25" wire:model="data.opening_balance" class="rounded border-gray-300 dark:bg-gray-900">@error('data.opening_balance')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm md:col-span-2">{{ __('Adjustment reason') }}<textarea wire:model="data.reason" rows="2" class="rounded border-gray-300 dark:bg-gray-900"></textarea>@error('data.reason')<span class="text-danger-600">{{ $message }}</span>@enderror</label><div class="flex gap-2 md:col-span-2"><button class="rounded bg-primary-600 px-4 py-2 text-white">{{ __('Save opening balance') }}</button><button type="button" wire:click="$set('formOpen', false)" class="rounded border px-4 py-2">{{ __('Cancel') }}</button></div></form>@endif
    @can('Accrue:HrmLeaveBalance')<form wire:submit="accrue" class="hrm-al-form hrm-al-accrual-form flex flex-wrap items-end gap-3 rounded-xl border bg-gray-50 p-4 dark:bg-gray-900"><div class="mr-auto"><h4 class="text-sm font-semibold">{{ __('Monthly accrual') }}</h4><p class="text-xs text-gray-500">{{ __('Accrual is idempotent and capped by each leave type annual entitlement.') }}</p></div><label class="grid gap-1 text-xs">{{ __('Year') }}<input type="number" min="2000" max="2200" wire:model="accrualYear" class="w-28 rounded border-gray-300"></label><label class="grid gap-1 text-xs">{{ __('Month') }}<input type="number" min="1" max="12" wire:model="accrualMonth" class="w-24 rounded border-gray-300"></label><button class="rounded-lg bg-primary-600 px-4 py-2 text-sm text-white">{{ __('Run monthly accrual') }}</button></form>@endcan
    <div class="hrm-al-filter-panel" x-data="{ filtersOpen: true }">
        <div class="hrm-al-filter-row">
            <div class="hrm-al-filter-fields" x-show="filtersOpen" x-transition x-cloak>
                <label>{{ __('Balance year') }}
                    <input type="number" min="2000" max="2200" wire:model.live.debounce.300ms="yearFilter">
                </label>
                <label>{{ __('Employee') }}
                    <select wire:model.live="employeeFilter">
                        <option value="">{{ __('All employees') }}</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}">{{ $employee->employee_number }} · {{ $employee->full_name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>{{ __('Leave type') }}
                    <select wire:model.live="typeFilter">
                        <option value="">{{ __('All paid leave types') }}</option>
                        @foreach($leaveTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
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
    <div class="overflow-x-auto rounded-xl border"><table class="hrm-al-table w-full min-w-[1150px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Employee') }}</th><th class="p-3">{{ __('Leave type / year') }}</th><th class="p-3">{{ __('Opening') }}</th><th class="p-3">{{ __('Earned') }}</th><th class="p-3">{{ __('Used') }}</th><th class="p-3">{{ __('Pending') }}</th><th class="p-3">{{ __('Remaining') }}</th><th class="p-3">{{ __('Recent transactions') }}</th><th class="p-3">{{ __('Actions') }}</th></tr></thead><tbody class="divide-y">@forelse($balances as $balance)<tr><td class="p-3">{{ $balance->employee->full_name }}<div class="text-xs text-gray-500">{{ $balance->employee->employee_number }} · {{ $balance->employee->department->name }}</div></td><td class="p-3">{{ $balance->leaveType->name }}<div class="text-xs text-gray-500">{{ $balance->period_year }}</div></td><td class="p-3">{{ $balance->opening_balance }}</td><td class="p-3">{{ $balance->earned_days }}</td><td class="p-3">{{ $balance->used_days }}</td><td class="p-3">{{ $balance->pending_days }}</td><td class="p-3 font-semibold">{{ $balance->remaining_days }}</td><td class="p-3">@foreach($balance->transactions as $transaction)<div class="text-xs">{{ __(str($transaction->transaction_type)->replace('_',' ')->title()->toString()) }}: {{ $transaction->amount_days }} · {{ $transaction->created_at->format('Y-m-d') }}</div>@endforeach</td><td class="p-3">
        @can('View:HrmLeaveBalance')
            <button wire:click="viewTransactions({{ $balance->id }})" class="text-primary-600">{{ __('View ledger') }}</button>
        @endcan
    </td></tr>@empty<tr><td colspan="9" class="p-6 text-center text-gray-500">{{ __('No leave balances found for the selected filters.') }}</td></tr>@endforelse</tbody></table></div>{{ $balances->links() }}

    @if($viewingBalanceId && $selectedBalance)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <section class="max-h-[85vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-white p-5 shadow-xl dark:bg-gray-900">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold">{{ __('Leave balance ledger') }}</h3>
                        <p class="text-sm text-gray-500">
                            {{ $selectedBalance->employee->full_name }} ·
                            {{ $selectedBalance->leaveType->name }} ·
                            {{ $selectedBalance->period_year }}
                        </p>
                    </div>
                    <button wire:click="closeTransactions" class="rounded-lg border px-3 py-2">{{ __('Close') }}</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="hrm-al-table w-full text-left text-sm">
                        <thead><tr>
                            <th class="p-3">{{ __('Date') }}</th>
                            <th class="p-3">{{ __('Transaction') }}</th>
                            <th class="p-3">{{ __('Days') }}</th>
                            <th class="p-3">{{ __('Notes') }}</th>
                        </tr></thead>
                        <tbody>
                            @forelse($selectedBalance->transactions as $transaction)
                                <tr>
                                    <td class="p-3">{{ $transaction->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="p-3">{{ __(str($transaction->transaction_type)->replace('_',' ')->title()->toString()) }}</td>
                                    <td class="p-3">{{ $transaction->amount_days }}</td>
                                    <td class="p-3">{{ $transaction->notes ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="p-4 text-center">{{ __('No transactions found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    @endif
</div>
