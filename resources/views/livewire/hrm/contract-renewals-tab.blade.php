<div class="hrm-module-panel space-y-5">
    <div><h3 class="text-base font-semibold">{{ __('Contract Renewals') }}</h3><p class="text-sm text-gray-500">{{ __('Renewal requests preserve the previous contract and create a replacement contract after approval.') }}</p></div>
    @can('Renew:HrmContract')<div class="hrm-available-contracts rounded-2xl border p-5"><h4 class="mb-3 text-sm font-semibold">{{ __('Contracts available for renewal') }}</h4><div class="flex flex-wrap gap-2">@forelse($contracts as $contract)<div class="flex items-center gap-3 rounded-lg bg-gray-50 px-3 py-2 text-sm dark:bg-gray-900"><span>{{ $contract->contract_number }} · {{ $contract->employee->full_name }} · {{ __(str($contract->status)->title()->toString()) }}</span><button wire:click="create({{ $contract->id }})" class="text-primary-600">{{ __('Request renewal') }}</button></div>@empty<span class="text-sm text-gray-500">{{ __('No contracts are currently available for renewal.') }}</span>@endforelse</div></div>@endcan
    @if($formOpen)<form wire:submit="save" class="hrm-data-form grid gap-4 rounded-xl border p-5 md:grid-cols-2"><div class="text-sm md:col-span-2">{{ __('Renewing contract') }}: {{ $contracts->firstWhere('id', $contractId)?->contract_number }}</div><label class="grid gap-1 text-sm">{{ __('New start date') }}<input type="date" wire:model="data.proposed_starts_on" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.proposed_starts_on')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('New end date') }}<input type="date" wire:model="data.proposed_ends_on" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.proposed_ends_on')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Contract type') }}<select wire:model="data.contract_type" class="rounded-lg border-gray-300 dark:bg-gray-900">@foreach(['permanent','fixed_term','temporary','probation','part_time','other'] as $type)<option value="{{ $type }}">{{ __(str($type)->replace('_',' ')->title()->toString()) }}</option>@endforeach</select>@error('data.contract_type')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Working hours per week') }}<input type="number" min="1" max="168" wire:model="data.working_hours_per_week" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.working_hours_per_week')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Probation period (days)') }}<input type="number" min="0" wire:model="data.probation_period_days" class="rounded-lg border-gray-300 dark:bg-gray-900">@error('data.probation_period_days')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-sm">{{ __('Benefits') }}<textarea wire:model="data.benefits" rows="3" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea>@error('data.benefits')<span class="text-danger-600">{{ $message }}</span>@enderror</label>@can('Update:HrmContractSalaryTerms')<fieldset class="grid gap-2 rounded border p-3"><legend class="text-sm font-medium">{{ __('Confidential salary terms') }}</legend><label class="grid gap-1 text-xs">{{ __('Base salary') }}<input type="number" min="0" step="0.01" wire:model="data.salary_terms.base_amount" class="rounded border-gray-300">@error('data.salary_terms.base_amount')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-xs">{{ __('Currency') }}<input maxlength="3" wire:model="data.salary_terms.currency" class="rounded border-gray-300">@error('data.salary_terms.currency')<span class="text-danger-600">{{ $message }}</span>@enderror</label><label class="grid gap-1 text-xs">{{ __('Salary reference') }}<input maxlength="120" wire:model="data.salary_terms.reference" class="rounded border-gray-300">@error('data.salary_terms.reference')<span class="text-danger-600">{{ $message }}</span>@enderror</label></fieldset>@endcan<label class="grid gap-1 text-sm md:col-span-2">{{ __('Reason for renewal') }}<textarea wire:model="data.reason" rows="3" class="rounded-lg border-gray-300 dark:bg-gray-900"></textarea>@error('data.reason')<span class="text-danger-600">{{ $message }}</span>@enderror</label><div class="flex gap-2 md:col-span-2"><button class="rounded-lg bg-primary-600 px-4 py-2 text-white">{{ __('Send for approval') }}</button><button type="button" wire:click="cancel" class="rounded-lg border px-4 py-2">{{ __('Cancel') }}</button></div></form>@endif
    <section x-data="{ filtersOpen: true }" class="hrm-filter-section space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <div><h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ __('Renewal Filters') }}</h4><p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('Search renewal requests and filter by status, contract type and proposed start date.') }}</p></div>
            <button type="button" @click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="hrm-renewal-filters"
                    class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                <span x-text="filtersOpen ? @js(__('Hide Filters')) : @js(__('Show Filters'))"></span>
                <svg class="h-4 w-4 transition-transform" :class="{ 'rotate-180': filtersOpen }" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 011.06 0L10 10.94l3.72-3.72a.75.75 0 111.06 1.06l-4.25 4.25a.75.75 0 01-1.06 0L5.22 8.28a.75.75 0 010-1.06z" clip-rule="evenodd"/></svg>
            </button>
        </div>
        <div id="hrm-renewal-filters" x-cloak x-show="filtersOpen" x-transition class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-3 dark:border-gray-700 dark:bg-gray-900">
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Search renewals') }}
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Renewal number, contract number or employee') }}" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Renewal status') }}
                <select wire:model.live="statusFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All statuses') }}</option><option value="pending_approval">{{ __('Pending approval') }}</option><option value="approved">{{ __('Approved') }}</option><option value="rejected">{{ __('Rejected') }}</option>
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Contract type') }}
                <select wire:model.live="contractTypeFilter" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
                    <option value="">{{ __('All contract types') }}</option>
                    @foreach(['permanent','fixed_term','temporary','probation','part_time','other'] as $type)
                        <option value="{{ $type }}">{{ __(str($type)->replace('_',' ')->title()->toString()) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Proposed start date from') }}
                <input type="date" wire:model.live="proposedStartFrom" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <label class="grid gap-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ __('Proposed start date to') }}
                <input type="date" wire:model.live="proposedStartTo" class="min-h-12 w-full rounded-xl border-gray-300 px-4 text-sm dark:border-gray-600 dark:bg-gray-950 dark:text-white">
            </label>
            <div class="flex items-end"><button type="button" wire:click="clearFilters" class="min-h-12 w-full rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">{{ __('Clear All Filters') }}</button></div>
        </div>
    </section>
    <div class="hrm-data-table overflow-x-auto rounded-2xl border"><table class="w-full min-w-[1200px] text-left text-sm"><thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900"><tr><th class="p-3">{{ __('Renewal') }}</th><th class="p-3">{{ __('Employee / previous contract') }}</th><th class="p-3">{{ __('Proposed term') }}</th><th class="p-3">{{ __('Status / decision') }}</th><th class="p-3">{{ __('New contract') }}</th><th class="p-3">{{ __('Actions') }}</th></tr></thead><tbody class="divide-y">
        @forelse($renewals as $renewal)<tr><td class="p-3">{{ $renewal->renewal_number }}<div class="text-xs text-gray-500">{{ $renewal->created_at?->format('Y-m-d') }} · {{ $renewal->reason }}</div></td><td class="p-3">{{ $renewal->contract->employee->full_name }}<div class="text-xs text-gray-500">{{ $renewal->contract->contract_number }}</div></td><td class="p-3">{{ $renewal->proposed_starts_on?->format('Y-m-d') }} → {{ $renewal->proposed_ends_on?->format('Y-m-d') ?? __('No end date') }}<div class="text-xs text-gray-500">{{ __(str($renewal->contract_type)->replace('_',' ')->title()->toString()) }}</div>@can('View:HrmContractSalaryTerms')@if($renewal->salary_terms)<div class="text-xs">{{ __('Salary') }}: {{ $renewal->salary_terms['base_amount'] ?? '—' }} {{ $renewal->salary_terms['currency'] ?? '' }}</div>@endif @endcan</td><td class="p-3">
    <span @class([
        'inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset',
        'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-400' => $renewal->status === 'pending_approval',
        'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-400' => $renewal->status === 'approved',
        'bg-danger-50 text-danger-700 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-400' => $renewal->status === 'rejected',
    ])>
        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
        {{ __(str($renewal->status)->replace('_', ' ')->title()->toString()) }}
    </span>
    <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
        @if($renewal->decider)
            {{ __('Decided by') }}: {{ $renewal->decider->name }}
        @endif
        @if($renewal->decided_at)
            <div>{{ $renewal->decided_at->format('Y-m-d H:i') }}</div>
        @endif
    </div>
</td><td class="p-3">{{ $renewal->replacementContract?->contract_number ?? '—' }}</td><td class="p-3"><div class="flex flex-wrap gap-2">@can('Approve:HrmContractRenewal')@if($renewal->status === 'pending_approval')<button wire:click="decide({{ $renewal->id }}, true)" class="text-success-600">{{ __('Approve') }}</button><button wire:click="decide({{ $renewal->id }}, false)" class="text-danger-600">{{ __('Reject') }}</button>@endif @endcan</div></td></tr>
        @empty<tr><td colspan="6" class="p-6 text-center text-gray-500">{{ __('No contract renewals found.') }}</td></tr>@endforelse
    </tbody></table></div>{{ $renewals->links() }}
</div>
