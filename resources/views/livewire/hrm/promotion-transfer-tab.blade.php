<div class="space-y-5">
    <div class="grid gap-4 lg:grid-cols-2">
        @can('Create:HrmPromotion')
            <form wire:submit="createPromotion" class="grid gap-3 rounded-xl border p-4">
                <h3 class="font-semibold">{{ __('Create promotion') }}</h3>
                <select wire:model="promotion.employee_id" class="rounded border">
                    <option value="">{{ __('Select employee') }}</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->employee_number }} · {{ $employee->full_name }} · {{ $employee->position->title }}</option>
                    @endforeach
                </select>
                <select wire:model="promotion.new_position_id" class="rounded border">
                    <option value="">{{ __('New position') }}</option>
                    @foreach ($positions as $position)
                        <option value="{{ $position->id }}">{{ $position->title }} · {{ $position->department->name }}</option>
                    @endforeach
                </select>
                <input type="date" wire:model="promotion.effective_date" class="rounded border">
                <input wire:model="promotion.previous_salary_reference" placeholder="{{ __('Previous salary reference') }}" class="rounded border">
                <input wire:model="promotion.new_salary_reference" placeholder="{{ __('New salary reference') }}" class="rounded border">
                <textarea wire:model="promotion.reason" placeholder="{{ __('Reason') }}" class="rounded border"></textarea>
                <button class="rounded bg-primary-600 p-2 text-white">{{ __('Save promotion draft') }}</button>
                @error('promotion.*') <span class="text-danger-600">{{ $message }}</span> @enderror
            </form>
        @endcan

        @can('Create:HrmTransfer')
            <form wire:submit="createTransfer" class="grid gap-3 rounded-xl border p-4">
                <h3 class="font-semibold">{{ __('Create transfer') }}</h3>
                <select wire:model="transfer.employee_id" class="rounded border">
                    <option value="">{{ __('Select employee') }}</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->employee_number }} · {{ $employee->full_name }}</option>
                    @endforeach
                </select>
                <select wire:model="transfer.new_department_id" class="rounded border">
                    <option value="">{{ __('New department') }}</option>
                    @foreach ($departments as $department)
                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                    @endforeach
                </select>
                <select wire:model="transfer.new_position_id" class="rounded border">
                    <option value="">{{ __('New position') }}</option>
                    @foreach ($positions as $position)
                        <option value="{{ $position->id }}">{{ $position->title }} · {{ $position->department->name }}</option>
                    @endforeach
                </select>
                <input type="date" wire:model="transfer.effective_date" class="rounded border">
                <textarea wire:model="transfer.reason" placeholder="{{ __('Reason') }}" class="rounded border"></textarea>
                <button class="rounded bg-primary-600 p-2 text-white">{{ __('Save transfer draft') }}</button>
                @error('transfer.*') <span class="text-danger-600">{{ $message }}</span> @enderror
            </form>
        @endcan
    </div>

    <section class="space-y-2">
        <h3 class="font-semibold">{{ __('Promotion requests') }}</h3>
        @forelse ($promotions as $promotion)
            <article class="rounded-xl border p-3">
                <div class="flex flex-wrap justify-between gap-2">
                    <span>
                        {{ $promotion->reference_number }} · {{ $promotion->employee->full_name }} ·
                        {{ $promotion->previousPosition->title }} → {{ $promotion->newPosition->title }} ·
                        {{ $promotion->effective_date->format('Y-m-d') }} · {{ __(str($promotion->status)->title()->toString()) }}
                    </span>
                    <div class="flex gap-2">
                        @foreach (['submit' => 'Submit', 'review' => 'Review', 'approve' => 'Approve', 'effective' => 'Make effective'] as $action => $label)
                            @can(ucfirst($action).':HrmPromotion')
                                <button wire:click="act('promotion', {{ $promotion->id }}, '{{ $action }}')" class="text-primary-600">{{ __($label) }}</button>
                            @endcan
                        @endforeach
                    </div>
                </div>
                <p class="text-sm">{{ $promotion->reason }}</p>
            </article>
        @empty
            <p class="rounded border border-dashed p-4">{{ __('No promotion requests yet.') }}</p>
        @endforelse
        {{ $promotions->links() }}
    </section>

    <section class="space-y-2">
        <h3 class="font-semibold">{{ __('Transfer requests') }}</h3>
        @forelse ($transfers as $transfer)
            <article class="rounded-xl border p-3">
                <div class="flex flex-wrap justify-between gap-2">
                    <span>
                        {{ $transfer->reference_number }} · {{ $transfer->employee->full_name }} ·
                        {{ $transfer->previousDepartment->name }} / {{ $transfer->previousPosition->title }} →
                        {{ $transfer->newDepartment->name }} / {{ $transfer->newPosition->title }} ·
                        {{ $transfer->effective_date->format('Y-m-d') }} · {{ __(str($transfer->status)->title()->toString()) }}
                    </span>
                    <div class="flex gap-2">
                        @foreach (['submit' => 'Submit', 'review' => 'Review', 'approve' => 'Approve', 'effective' => 'Make effective'] as $action => $label)
                            @can(ucfirst($action).':HrmTransfer')
                                <button wire:click="act('transfer', {{ $transfer->id }}, '{{ $action }}')" class="text-primary-600">{{ __($label) }}</button>
                            @endcan
                        @endforeach
                        @if ($transfer->budget_review_required && ! $transfer->budget_review_approved && $transfer->status === 'reviewed')
                            @can('Approve:HrmTransferBudget')
                                <button wire:click="approveBudget({{ $transfer->id }})" class="text-warning-600">{{ __('Approve budget review') }}</button>
                            @endcan
                        @endif
                    </div>
                </div>
                <p class="text-sm">
                    {{ $transfer->reason }}
                    @if ($transfer->budget_review_required)
                        · {{ __('Finance budget approval') }}: {{ $transfer->budget_review_approved ? __('Approved') : __('Pending') }}
                    @endif
                </p>
            </article>
        @empty
            <p class="rounded border border-dashed p-4">{{ __('No transfer requests yet.') }}</p>
        @endforelse
        {{ $transfers->links() }}
    </section>
</div>
