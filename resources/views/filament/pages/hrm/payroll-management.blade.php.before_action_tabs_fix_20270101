<x-filament-panels::page>
    <div class="payroll-workspace">
    @php
        $stats = $this->getDashboardStats();
        $periods = $this->getPeriods();
        $runs = $this->getRuns();
        $items = $this->getItems();
        $adjustments = $this->getAdjustments();
        $payments = $this->getPayments();
        $reconciliations = $this->getReconciliations();
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap gap-2">
            @foreach ([
                'dashboard' => 'Dashboard',
                'periods' => 'Payroll Periods',
                'processing' => 'Payroll Processing',
                'approvals' => 'Payroll Approvals',
                'adjustments' => 'Payroll Adjustments',
                'payments' => 'Salary Payments',
                'reconciliation' => 'Reconciliation',
                'payslips' => 'Employee Payslips',
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="selectTab('{{ $key }}')"
                    class="rounded-lg px-4 py-2 text-sm font-semibold transition
                    {{ $activeTab === $key
                        ? 'bg-primary-600 text-white'
                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- DASHBOARD --}}
        @if ($activeTab === 'dashboard')
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    'Total periods' => $stats['periods'],
                    'Draft periods' => $stats['draft_periods'],
                    'Payroll runs' => $stats['runs'],
                    'Awaiting approvals' => $stats['awaiting_approval'],
                    'Finance posted runs' => $stats['posted_runs'],
                    'Payroll employees' => $stats['employees'],
                    'Pending payments' => $stats['pending_payments'],
                    'Pending adjustments' => $stats['pending_adjustments'],
                    'Unresolved reconciliations' => $stats['unresolved_reconciliations'],
                ] as $label => $value)
                    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div class="text-sm text-gray-500">{{ $label }}</div>
                        <div class="mt-2 text-3xl font-bold text-gray-950 dark:text-white">{{ number_format($value) }}</div>
                    </div>
                @endforeach
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-lg font-bold">Latest Payroll Runs</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left">
                            <th class="p-2">Run</th><th class="p-2">Period</th><th class="p-2">Employees</th>
                            <th class="p-2">Gross</th><th class="p-2">Net</th><th class="p-2">Status</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($runs->take(8) as $run)
                            <tr class="border-b dark:border-gray-700">
                                <td class="p-2 font-semibold">{{ $run->run_number }}</td>
                                <td class="p-2">{{ $run->period?->name }}</td>
                                <td class="p-2">{{ $run->employee_count }}</td>
                                <td class="p-2">{{ number_format((float) $run->gross_total, 2) }}</td>
                                <td class="p-2">{{ number_format((float) $run->net_total, 2) }}</td>
                                <td class="p-2">{{ str($run->status)->replace('_', ' ')->title() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-4 text-center text-gray-500">No payroll runs found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- PERIODS --}}
        @if ($activeTab === 'periods')
            <div class="flex flex-col gap-6">
                <div class="payroll-form-panel w-full min-w-0 rounded-xl border bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3 border-b pb-3 dark:border-gray-700">
                        <div><h3 class="text-lg font-bold tracking-tight">Create Payroll Period</h3><p class="mt-1 text-sm text-gray-500">Define the payroll dates and link the Finance fiscal year.</p></div>
                        <button type="button" onclick="const f=this.closest('.payroll-form-panel').querySelector('.payroll-entry-form'); f.hidden=!f.hidden; this.querySelector('span').textContent=f.hidden?'Expand Form':'Hide Form';" class="payroll-form-toggle rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                            <span>Expand Form</span>
                        </button>
                    </div>
                    <form hidden wire:submit="createPeriod" class="payroll-entry-form mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium">Period name</label>
                            <input wire:model="periodName" required class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm font-medium">Finance fiscal year</label>
                            <select wire:model="fiscalYearId" required class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                <option value="">Select fiscal year</option>
                                @foreach ($this->getFiscalYears() as $year)
                                    <option value="{{ $year->id }}">{{ $year->name ?? $year->code ?? ('Fiscal Year '.$year->id) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-medium">Start date</label>
                            <input type="date" wire:model="periodStartsOn" required class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm font-medium">End date</label>
                            <input type="date" wire:model="periodEndsOn" required class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm font-medium">Payment due date</label>
                            <input type="date" wire:model="paymentDueOn" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm font-medium">Proration policy</label>
                            <select wire:model="prorationPolicy" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                <option value="none">No proration</option>
                                <option value="calendar_days">Calendar days</option>
                                <option value="working_days">Working days</option>
                                <option value="fixed_divisor">Fixed divisor</option>
                            </select>
                        </div>
                        @if ($prorationPolicy === 'fixed_divisor')
                            <div>
                                <label class="text-sm font-medium">Fixed divisor</label>
                                <input type="number" step="0.01" min="0.01" wire:model="fixedProrationDivisor" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            </div>
                        @endif
                        <button class="w-full rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white">Save period draft</button>
                    </form>
                    <p class="mt-3 text-xs text-gray-500">This screen creates draft periods. Opening and closing a period require a dedicated service workflow that is not currently available.</p>
                </div>

                <div class="w-full min-w-0 rounded-xl border bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b pb-3 dark:border-gray-700"><div><h3 class="text-lg font-bold tracking-tight">Payroll Period Register</h3><p class="mt-1 text-sm text-gray-500">Review created payroll periods, dates, budgets and statuses.</p></div><span class="text-xs text-gray-500">Latest 100 periods</span></div>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[760px] text-sm">
                            <thead><tr class="border-b bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:bg-gray-800">
                                <th class="p-2">Code</th><th class="p-2">Period</th><th class="p-2">Dates</th><th class="p-2">Budget</th><th class="p-2">Status</th>
                            </tr></thead>
                            <tbody>
                            @forelse ($periods as $period)
                                <tr class="border-b transition-colors hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800/60">
                                    <td class="p-2">{{ $period->code }}</td>
                                    <td class="p-2 font-semibold">{{ $period->name }}</td>
                                    <td class="p-2">{{ $period->starts_on?->format('d M Y') }} – {{ $period->ends_on?->format('d M Y') }}</td>
                                    <td class="p-2">{{ $period->budget?->status ?? 'No budget' }}</td>
                                    <td class="p-2">{{ str($period->status)->replace('_', ' ')->title() }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="p-4 text-center text-gray-500">No payroll periods found.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        {{-- PROCESSING --}}
        @if ($activeTab === 'processing')
            <div class="rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-lg font-bold">Calculate Payroll</h3>
                <div class="mt-3 flex flex-wrap items-end gap-3">
                    <div class="min-w-64 flex-1">
                        <label class="text-sm font-medium">Select payroll period</label>
                        <select wire:model="selectedPeriodId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                            <option value="">Select period</option>
                            @foreach ($periods as $period)
                                <option value="{{ $period->id }}">{{ $period->name }} — {{ $period->status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button wire:click="calculateSelectedPayroll" class="rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white">Calculate payroll</button>
                </div>
                <p class="mt-3 text-xs text-gray-500">Calculation requires an open period, approved Finance budget, and approved employee salary allocations. Existing service validations remain active.</p>
            </div>

            <div class="rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-lg font-bold">Payroll Runs</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left">
                            <th class="p-2">Run</th><th class="p-2">Period</th><th class="p-2">Employees</th>
                            <th class="p-2">Gross</th><th class="p-2">Deductions</th><th class="p-2">Net</th><th class="p-2">Status</th><th class="p-2">Finance</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($runs as $run)
                            <tr class="border-b dark:border-gray-700">
                                <td class="p-2 font-semibold">{{ $run->run_number }}</td>
                                <td class="p-2">{{ $run->period?->name }}</td>
                                <td class="p-2">{{ $run->employee_count }}</td>
                                <td class="p-2">{{ number_format((float) $run->gross_total, 2) }}</td>
                                <td class="p-2">{{ number_format((float) $run->deduction_total, 2) }}</td>
                                <td class="p-2">{{ number_format((float) $run->net_total, 2) }}</td>
                                <td class="p-2">{{ str($run->status)->replace('_', ' ')->title() }}</td>
                                <td class="p-2">
                                    @if ($run->status === 'approved')
                                        <button wire:click="createFinanceJournalForRun({{ $run->id }})" class="text-primary-600">Create journal</button>
                                    @elseif ($run->status === 'awaiting_finance_posting')
                                        <button wire:click="synchronizeFinanceStatus({{ $run->id }})" class="text-primary-600">Sync Finance</button>
                                    @else
                                        {{ $run->journalEntry?->status ?? '—' }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-4 text-center text-gray-500">No payroll runs found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- APPROVALS --}}
        @if ($activeTab === 'approvals')
            <div class="rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-lg font-bold">Payroll Approval Workflow</h3>
                <div class="mt-3 max-w-xl">
                    <label class="text-sm font-medium">Approval notes</label>
                    <textarea wire:model="approvalNotes" rows="2" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></textarea>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left">
                            <th class="p-2">Run</th><th class="p-2">Period</th><th class="p-2">Net total</th><th class="p-2">Status</th><th class="p-2">Action</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($runs as $run)
                            <tr class="border-b dark:border-gray-700">
                                <td class="p-2">{{ $run->run_number }}</td>
                                <td class="p-2">{{ $run->period?->name }}</td>
                                <td class="p-2">{{ number_format((float) $run->net_total, 2) }}</td>
                                <td class="p-2">{{ str($run->status)->replace('_', ' ')->title() }}</td>
                                <td class="p-2">
                                    @php
                                        $nextAction = match ($run->status) {
                                            'calculated' => 'hr_review',
                                            'hr_review' => 'finance_verify',
                                            'finance_verification' => 'management_review',
                                            'management_approval' => 'management_approve',
                                            default => null,
                                        };
                                        $nextLabel = match ($nextAction) {
                                            'hr_review' => 'HR review',
                                            'finance_verify' => 'Finance verify',
                                            'management_review' => 'Management review',
                                            'management_approve' => 'Management approve',
                                            default => null,
                                        };
                                    @endphp
                                    @if ($nextAction)
                                        <button wire:click="$set('selectedRunId', {{ $run->id }})" class="mr-2 text-primary-600">Select</button>
                                        <button wire:click="advanceSelectedRun('{{ $nextAction }}')" class="font-semibold text-primary-600">{{ $nextLabel }}</button>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-center text-gray-500">No payroll runs available.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="mt-3 text-xs text-gray-500">Each approval stage uses the existing service's permission and separate-reviewer checks.</p>
            </div>
        @endif

        {{-- ADJUSTMENTS --}}
        @if ($activeTab === 'adjustments')
            <div class="flex flex-col gap-6">
                <div class="payroll-form-panel w-full min-w-0 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-lg font-bold tracking-tight">Request Adjustment</h3>
                        <button type="button" onclick="const f=this.closest('.payroll-form-panel').querySelector('.payroll-entry-form'); f.hidden=!f.hidden; this.querySelector('span').textContent=f.hidden?'Expand Form':'Hide Form';" class="payroll-form-toggle rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                            <span>Expand Form</span>
                        </button>
                    </div>
                    <form hidden wire:submit="requestAdjustment" class="payroll-entry-form mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm">Original payroll run</label>
                            <select wire:model="selectedRunId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                <option value="">Select run</option>
                                @foreach ($runs as $run)
                                    <option value="{{ $run->id }}">{{ $run->run_number }} — {{ $run->status }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm">Payroll item</label>
                            <select wire:model="selectedItemId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                <option value="">Select employee item</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">
                                        {{ data_get($item->employee_snapshot, 'full_name', 'Employee '.$item->employee_id) }} — {{ $item->run?->run_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm">Apply to later period</label>
                            <select wire:model="adjustmentTargetPeriodId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                <option value="">Select target period</option>
                                @foreach ($periods as $period)
                                    <option value="{{ $period->id }}">{{ $period->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm">Adjustment type</label>
                            <select wire:model="adjustmentType" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                @foreach (['earning','arrears','deduction','recovery','correction','reversal'] as $type)
                                    <option value="{{ $type }}">{{ str($type)->replace('_', ' ')->title() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm">Amount</label>
                            <input type="number" step="0.01" wire:model="adjustmentAmount" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm">Reason</label>
                            <textarea wire:model="adjustmentReason" rows="3" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></textarea>
                        </div>
                        <button class="w-full rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white">Submit adjustment</button>
                    </form>
                </div>

                <div class="w-full min-w-0 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="text-lg font-bold tracking-tight">Adjustment Register & Approvals</h3>
                    <div class="mt-4 space-y-3">
                        @forelse ($adjustments as $adjustment)
                            <div class="rounded-lg border p-3 dark:border-gray-700">
                                <div class="flex flex-wrap justify-between gap-2">
                                    <strong>{{ str($adjustment->adjustment_type)->title() }} — {{ number_format((float) $adjustment->amount, 2) }}</strong>
                                    <span>{{ str($adjustment->status)->replace('_', ' ')->title() }}</span>
                                </div>
                                <div class="mt-1 text-sm text-gray-500">
                                    Run: {{ $adjustment->payrollRun?->run_number }} |
                                    Target: {{ $adjustment->applyToPeriod?->name }}
                                </div>
                                <p class="mt-2 text-sm">{{ $adjustment->reason }}</p>
                                <div class="mt-3 flex flex-wrap gap-3 text-sm">
                                    @if ($adjustment->status === 'submitted')
                                        <button wire:click="advanceAdjustment({{ $adjustment->id }}, 'hr_review')" class="text-primary-600">HR review</button>
                                    @elseif ($adjustment->status === 'hr_review')
                                        <button wire:click="advanceAdjustment({{ $adjustment->id }}, 'finance_review')" class="text-primary-600">Finance review</button>
                                    @elseif ($adjustment->status === 'finance_review')
                                        <button wire:click="advanceAdjustment({{ $adjustment->id }}, 'approve')" class="font-semibold text-primary-600">Approve</button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No adjustments found.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif

        {{-- PAYMENTS --}}
        @if ($activeTab === 'payments')
            <div class="flex flex-col gap-6">
                <div class="payroll-form-panel w-full min-w-0 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-lg font-bold tracking-tight">Create Employee Salary Payment</h3>
                        <button type="button" onclick="const f=this.closest('.payroll-form-panel').querySelector('.payroll-entry-form'); f.hidden=!f.hidden; this.querySelector('span').textContent=f.hidden?'Expand Form':'Hide Form';" class="payroll-form-toggle rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800">
                            <span>Expand Form</span>
                        </button>
                    </div>
                    <form hidden wire:submit="requestEmployeePayment" class="payroll-entry-form mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label class="text-sm">Employee payroll item</label>
                            <select wire:model="selectedItemId" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                <option value="">Select employee</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">
                                        {{ data_get($item->employee_snapshot, 'full_name', 'Employee '.$item->employee_id) }}
                                        — Outstanding {{ number_format((float) $item->outstanding_amount, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm">Payment amount</label>
                            <input type="number" step="0.01" min="0.01" wire:model="paymentAmount" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm">Payment method</label>
                            <select wire:model="paymentMethod" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                                <option value="bank_transfer">Bank transfer</option>
                                <option value="mobile_money">Mobile money</option>
                                <option value="cash">Cash</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-sm">Payment date</label>
                            <input type="date" wire:model="paymentDate" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm">Provider reference (bank/mobile)</label>
                            <input wire:model="providerReference" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                        </div>
                        <div>
                            <label class="text-sm">Notes</label>
                            <textarea wire:model="paymentNotes" rows="2" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></textarea>
                        </div>
                        <button class="w-full rounded-lg bg-primary-600 px-4 py-2 font-semibold text-white">Create payment request</button>
                    </form>
                </div>

                <div class="w-full min-w-0 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="text-lg font-bold tracking-tight">Employee Salary Payments</h3>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full min-w-[850px] text-sm">
                            <thead><tr class="border-b text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <th class="p-2">Reference</th><th class="p-2">Employee</th><th class="p-2">Date</th>
                                <th class="p-2">Method</th><th class="p-2">Amount</th><th class="p-2">Status</th><th class="p-2">Action</th>
                            </tr></thead>
                            <tbody>
                            @forelse ($payments as $payment)
                                <tr class="border-b transition-colors hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800/60">
                                    <td class="p-2">{{ $payment->reference_number }}</td>
                                    <td class="p-2">{{ data_get($payment->payrollItem?->employee_snapshot, 'full_name', 'Employee') }}</td>
                                    <td class="p-2">{{ $payment->payment_date?->format('d M Y') }}</td>
                                    <td class="p-2">{{ str($payment->payment_method)->replace('_', ' ')->title() }}</td>
                                    <td class="p-2">{{ number_format((float) $payment->amount, 2) }}</td>
                                    <td class="p-2">{{ str($payment->status)->title() }}</td>
                                    <td class="p-2">
                                        @if (in_array($payment->status, ['pending', 'processing'], true))
                                            <button wire:click="confirmPayment({{ $payment->id }})" class="text-primary-600">Confirm</button>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-4 text-center text-gray-500">No payments found.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 max-w-xl">
                        <label class="text-sm">Failure reason (required to mark a payment failed)</label>
                        <input wire:model="failureReason" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($payments->whereIn('status', ['pending', 'processing']) as $payment)
                            <button wire:click="failPayment({{ $payment->id }})" class="rounded-lg border border-danger-500 px-3 py-2 text-sm text-danger-600">
                                Mark {{ $payment->reference_number }} failed
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- RECONCILIATION --}}
        @if ($activeTab === 'reconciliation')
            <div class="rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-lg font-bold">Payroll Reconciliation</h3>
                <div class="mt-3 max-w-xl">
                    <label class="text-sm">Reconciliation notes (optional)</label>
                    <textarea wire:model="reconciliationReason" rows="2" class="w-full rounded-lg border-gray-300 dark:bg-gray-800"></textarea>
                </div>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left">
                            <th class="p-2">Run</th><th class="p-2">Period</th><th class="p-2">Net payroll</th>
                            <th class="p-2">Status</th><th class="p-2">Action</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($runs->whereIn('status', ['posted', 'closed']) as $run)
                            <tr class="border-b dark:border-gray-700">
                                <td class="p-2">{{ $run->run_number }}</td>
                                <td class="p-2">{{ $run->period?->name }}</td>
                                <td class="p-2">{{ number_format((float) $run->net_total, 2) }}</td>
                                <td class="p-2">{{ $run->status }}</td>
                                <td class="p-2"><button wire:click="reconcileRun({{ $run->id }})" class="text-primary-600">Reconcile</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-center text-gray-500">No Finance-posted payroll runs are ready for reconciliation.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h3 class="text-lg font-bold">Reconciliation Register</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="border-b text-left">
                            <th class="p-2">Run</th><th class="p-2">Approved payroll</th><th class="p-2">Journal</th>
                            <th class="p-2">Paid</th><th class="p-2">Outstanding</th><th class="p-2">Status</th>
                        </tr></thead>
                        <tbody>
                        @forelse ($reconciliations as $record)
                            <tr class="border-b dark:border-gray-700">
                                <td class="p-2">{{ $record->payrollRun?->run_number }}</td>
                                <td class="p-2">{{ number_format((float) $record->approved_payroll_amount, 2) }}</td>
                                <td class="p-2">{{ number_format((float) $record->journal_amount, 2) }}</td>
                                <td class="p-2">{{ number_format((float) $record->payment_amount, 2) }}</td>
                                <td class="p-2">{{ number_format((float) $record->outstanding_amount, 2) }}</td>
                                <td class="p-2">{{ str($record->status)->replace('_', ' ')->title() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-4 text-center text-gray-500">No reconciliation records found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4 max-w-xl">
                    <label class="text-sm">Resolution reason</label>
                    <input wire:model="resolutionReason" class="w-full rounded-lg border-gray-300 dark:bg-gray-800">
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($reconciliations->where('status', 'mismatch') as $record)
                        <button wire:click="resolveReconciliation({{ $record->id }})" class="rounded-lg border border-primary-500 px-3 py-2 text-sm text-primary-600">
                            Resolve mismatch #{{ $record->id }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- PAYSLIPS --}}
        @if ($activeTab === 'payslips')
            @php $payslip = $this->getSelectedPayslip(); @endphp

            @if ($payslip)
                <div class="rounded-xl border bg-white p-6 dark:border-gray-700 dark:bg-gray-900" id="employee-payslip">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-2xl font-bold">Employee Payslip</h2>
                            <p class="text-sm text-gray-500">{{ $payslip->run?->run_number }} — {{ $payslip->run?->period?->name }}</p>
                        </div>
                        <button type="button" onclick="window.print()" class="rounded-lg bg-primary-600 px-4 py-2 text-white print:hidden">Print payslip</button>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div><span class="text-sm text-gray-500">Employee name</span><div class="font-semibold">{{ data_get($payslip->employee_snapshot, 'full_name', '—') }}</div></div>
                        <div><span class="text-sm text-gray-500">Employee number</span><div class="font-semibold">{{ data_get($payslip->employee_snapshot, 'employee_number', '—') }}</div></div>
                        <div><span class="text-sm text-gray-500">Department</span><div class="font-semibold">{{ data_get($payslip->employee_snapshot, 'department', '—') }}</div></div>
                        <div><span class="text-sm text-gray-500">Position</span><div class="font-semibold">{{ data_get($payslip->employee_snapshot, 'position', '—') }}</div></div>
                    </div>

                    <div class="mt-6 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left"><th class="p-2">Earnings & deductions</th><th class="p-2 text-right">Amount</th></tr></thead>
                            <tbody>
                                <tr class="border-b"><td class="p-2">Basic salary</td><td class="p-2 text-right">{{ number_format((float) $payslip->basic_salary, 2) }}</td></tr>
                                <tr class="border-b"><td class="p-2">Total earnings</td><td class="p-2 text-right">{{ number_format((float) $payslip->total_earnings, 2) }}</td></tr>
                                <tr class="border-b font-semibold"><td class="p-2">Gross salary</td><td class="p-2 text-right">{{ number_format((float) $payslip->gross_salary, 2) }}</td></tr>
                                <tr class="border-b"><td class="p-2">Tax</td><td class="p-2 text-right">{{ number_format((float) $payslip->tax_amount, 2) }}</td></tr>
                                <tr class="border-b"><td class="p-2">Employee pension</td><td class="p-2 text-right">{{ number_format((float) $payslip->employee_pension_amount, 2) }}</td></tr>
                                <tr class="border-b"><td class="p-2">Other deductions</td><td class="p-2 text-right">{{ number_format((float) $payslip->other_deductions, 2) }}</td></tr>
                                <tr class="border-b font-semibold"><td class="p-2">Total deductions</td><td class="p-2 text-right">{{ number_format((float) $payslip->total_deductions, 2) }}</td></tr>
                                <tr class="border-b text-lg font-bold"><td class="p-2">Net salary</td><td class="p-2 text-right">{{ number_format((float) $payslip->net_salary, 2) }}</td></tr>
                                <tr class="border-b"><td class="p-2">Paid amount</td><td class="p-2 text-right">{{ number_format((float) $payslip->paid_amount, 2) }}</td></tr>
                                <tr class="border-b"><td class="p-2">Outstanding amount</td><td class="p-2 text-right">{{ number_format((float) $payslip->outstanding_amount, 2) }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 text-sm text-gray-500">Payment status: {{ str($payslip->payment_status)->replace('_', ' ')->title() }}</div>
                </div>
            @else
                <div class="rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                    <h3 class="text-lg font-bold">Select employee payslip</h3>
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="border-b text-left"><th class="p-2">Employee</th><th class="p-2">Payroll run</th><th class="p-2">Period</th><th class="p-2">Net salary</th><th class="p-2">Payment status</th><th class="p-2"></th></tr></thead>
                            <tbody>
                            @forelse ($items as $item)
                                <tr class="border-b dark:border-gray-700">
                                    <td class="p-2">{{ data_get($item->employee_snapshot, 'full_name', 'Employee '.$item->employee_id) }}</td>
                                    <td class="p-2">{{ $item->run?->run_number }}</td>
                                    <td class="p-2">{{ $item->run?->period?->name }}</td>
                                    <td class="p-2">{{ number_format((float) $item->net_salary, 2) }}</td>
                                    <td class="p-2">{{ str($item->payment_status)->replace('_', ' ')->title() }}</td>
                                    <td class="p-2"><button wire:click="showPayslip({{ $item->id }})" class="text-primary-600">View payslip</button></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-4 text-center text-gray-500">No payroll items available.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endif
    </div>


    <style>
        .payroll-workspace {
            width: 100%;
            max-width: 100%;
        }

        .payroll-workspace input,
        .payroll-workspace select,
        .payroll-workspace textarea {
            width: 100%;
            min-height: 40px;
            border-radius: 0.5rem;
            padding: 0.55rem 0.75rem;
        }

        .payroll-workspace textarea {
            min-height: 84px;
        }

        .payroll-workspace button {
            transition: background-color .15s ease, opacity .15s ease;
        }

        .payroll-workspace button:disabled {
            cursor: not-allowed;
            opacity: .55;
        }

        .payroll-workspace table th,
        .payroll-workspace table td {
            padding: .75rem;
            vertical-align: middle;
        }

        .payroll-workspace table th {
            white-space: nowrap;
        }

        @media (max-width: 1279px) {
            .payroll-workspace {
                overflow-x: auto;
            }
        }
    </style>

    </div>
</x-filament-panels::page>
