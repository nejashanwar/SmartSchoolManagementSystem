<div class="space-y-4">
    @can('Create:HrmSeparation')
        <form wire:submit="create" class="grid gap-3 rounded-xl border p-4 md:grid-cols-3">
            <h3 class="font-semibold md:col-span-3">{{ __('Submit separation') }}</h3>
            <select wire:model="data.employee_id" class="rounded border">
                <option value="">{{ __('Select employee') }}</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}">{{ $employee->employee_number }} · {{ $employee->full_name }}</option>
                @endforeach
            </select>
            <select wire:model="data.separation_type" class="rounded border">
                @foreach (['resignation', 'retirement', 'contract_expiry', 'termination', 'death', 'other'] as $type)
                    <option value="{{ $type }}">{{ __(str($type)->replace('_', ' ')->title()->toString()) }}</option>
                @endforeach
            </select>
            <input type="date" wire:model="data.notice_date" class="rounded border">
            <input type="date" wire:model="data.last_working_date" class="rounded border">
            <textarea wire:model="data.reason" placeholder="{{ __('Reason') }}" class="rounded border md:col-span-2"></textarea>
            <textarea wire:model="data.exit_interview" placeholder="{{ __('Exit interview') }}" class="rounded border md:col-span-2"></textarea>
            <textarea wire:model="data.supporting_document_notes" placeholder="{{ __('Supporting document notes') }}" class="rounded border"></textarea>
            <button class="rounded bg-primary-600 p-2 text-white">{{ __('Submit separation') }}</button>
        </form>
    @endcan

    @forelse ($separations as $separation)
        <article class="space-y-3 rounded-xl border p-4">
            <header class="flex flex-wrap justify-between gap-2">
                <div>
                    <h3 class="font-semibold">
                        {{ $separation->reference_number }} · {{ $separation->employee->full_name }} ·
                        {{ __(str($separation->separation_type)->replace('_', ' ')->title()->toString()) }}
                    </h3>
                    <p class="text-sm">
                        {{ __('Last working date') }}: {{ $separation->last_working_date->format('Y-m-d') }} ·
                        {{ __(str($separation->status)->replace('_', ' ')->title()->toString()) }}
                    </p>
                </div>
                <div class="flex gap-2">
                    @if ($separation->status === 'submitted')
                        @can('Review:HrmSeparation')
                            <button wire:click="act({{ $separation->id }}, 'review')" class="text-primary-600">{{ __('Review') }}</button>
                        @endcan
                    @endif
                    @if ($separation->status === 'under_review')
                        @can('Approve:HrmSeparation')
                            <button wire:click="act({{ $separation->id }}, 'approve')" class="text-primary-600">{{ __('Approve separation') }}</button>
                        @endcan
                    @endif
                    @if ($separation->status === 'approved')
                        @can('Clear:HrmSeparation')
                            <button wire:click="act({{ $separation->id }}, 'start_clearance')" class="text-primary-600">{{ __('Start clearance') }}</button>
                        @endcan
                    @endif
                    @if ($separation->status === 'clearance')
                        @can('Settle:HrmSeparation')
                            <button wire:click="act({{ $separation->id }}, 'settle')" class="text-primary-600">{{ __('Approve final settlement') }}</button>
                        @endcan
                    @endif
                    @if ($separation->status === 'final_settlement')
                        @can('Complete:HrmSeparation')
                            <button wire:click="act({{ $separation->id }}, 'complete')" class="text-primary-600">{{ __('Complete separation') }}</button>
                        @endcan
                    @endif
                </div>
            </header>

            <p class="text-sm">{{ $separation->reason }}</p>

            @if ($separation->status === 'clearance')
                @can('Update:HrmSeparation')
                    <div class="grid gap-2 rounded bg-gray-50 p-3 md:grid-cols-4">
                        @foreach (['outstanding_salary', 'approved_unpaid_salary', 'approved_deductions', 'loan_balances', 'other_liabilities', 'currency'] as $field)
                            <label class="text-xs">
                                {{ __(str($field)->replace('_', ' ')->title()->toString()) }}
                                <input wire:model="settlement.{{ $separation->id }}.{{ $field }}" value="{{ $separation->$field }}" class="mt-1 w-full rounded border">
                            </label>
                        @endforeach
                        <strong class="self-end">
                            {{ __('Calculated final payment') }}: {{ number_format((float) $separation->final_payment, 2) }} {{ $separation->currency }}
                        </strong>
                        <button wire:click="saveSettlement({{ $separation->id }})" class="rounded border p-2">{{ __('Save settlement calculation') }}</button>
                    </div>
                @endcan
            @endif

            @if ($separation->status === 'final_settlement')
                <div class="space-y-2 rounded bg-gray-50 p-3">
                    <strong>
                        {{ __('Final settlement payments') }}:
                        {{ number_format((float) $separation->payments->where('status', 'confirmed')->sum('amount'), 2) }} /
                        {{ number_format((float) $separation->final_payment, 2) }} {{ $separation->currency }}
                    </strong>
                    @foreach ($separation->payments as $payment)
                        <p class="text-xs">
                            {{ $payment->payment_date->format('Y-m-d') }} · {{ $payment->reference_number }} ·
                            {{ number_format((float) $payment->amount, 2) }} {{ $payment->currency }}
                        </p>
                    @endforeach
                    @can('Confirm:HrmSeparationPayment')
                        @if ((float) $separation->payments->where('status', 'confirmed')->sum('amount') < (float) $separation->final_payment)
                            <div class="flex flex-wrap gap-2">
                                <input wire:model="payment.{{ $separation->id }}.reference_number" placeholder="{{ __('Payment reference') }}" class="rounded border">
                                <input type="date" wire:model="payment.{{ $separation->id }}.payment_date" class="rounded border">
                                <input type="number" min="0.01" step="0.01" wire:model="payment.{{ $separation->id }}.amount" placeholder="{{ __('Amount') }}" class="rounded border">
                                <button wire:click="recordPayment({{ $separation->id }})" class="rounded border px-3">{{ __('Record final payment') }}</button>
                            </div>
                        @endif
                    @endcan
                </div>
            @endif

            <div class="text-xs">
                {{ __('Clearance') }}:
                @foreach ($separation->clearances as $clearance)
                    <span class="mr-2">{{ __(str($clearance->clearance_type)->title()->toString()) }} — {{ __(str($clearance->status)->replace('_', ' ')->title()->toString()) }}</span>
                @endforeach
            </div>
        </article>
    @empty
        <p class="rounded border border-dashed p-5">{{ __('No separation requests yet.') }}</p>
    @endforelse
    {{ $separations->links() }}
</div>
