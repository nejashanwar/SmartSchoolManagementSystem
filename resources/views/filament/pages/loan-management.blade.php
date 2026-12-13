<x-filament-panels::page>
    


    <div id="finance-extension-ui" class="fm-wrap space-y-6">
        <div class="flex flex-wrap gap-2">
            <x-filament::button :color="$activeTab === 'registration' ? 'primary' : 'gray'" wire:click="setTab('registration')">
                Loan Registration
            </x-filament::button>

            <x-filament::button :color="$activeTab === 'disbursement' ? 'primary' : 'gray'" wire:click="setTab('disbursement')">
                Loan Disbursement
            </x-filament::button>

            <x-filament::button :color="$activeTab === 'repayment' ? 'primary' : 'gray'" wire:click="setTab('repayment')">
                Loan Repayment
            </x-filament::button>
        </div>

        <div class="rounded-xl border border-info-300 bg-info-50 p-4 text-sm text-info-900 dark:bg-info-950 dark:text-info-100">
            <strong>Accounting information:</strong>
            All loans use the shared Loans Payable liability account (2003). Loan proceeds are liabilities, not revenue. Disbursements and repayments affect posted accounting balances only after journal approval and posting.
        </div>

        @if ($activeTab === 'registration')

            {{-- LOAN_REGISTRATION_STAT_CARDS_V1 --}}
            @php($registrationStats = $this->loanRegistrationStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Total Loan Agreements</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($registrationStats['total_loans']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">All registered agreements</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Active Loans</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($registrationStats['active_loans']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Currently active agreements</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Draft Agreements</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($registrationStats['draft_loans']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Not yet activated</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Total Agreed Principal</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($registrationStats['total_principal'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Registered loan agreement amounts</div>
                </div>
            </div>

            <details class="fm-details fm-collapsible-form">
    <summary><span>Register Loan Agreement</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createLoanDraft" class="space-y-4 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="text-lg font-semibold">Register Loan Agreement</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium">Lender Name *</label>
                        <input wire:model="loanData.lender_name" required maxlength="180" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('loanData.lender_name') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Agreement Reference</label>
                        <input wire:model="loanData.agreement_reference" maxlength="100" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('loanData.agreement_reference') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Principal Amount (ETB) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="loanData.principal_amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('loanData.principal_amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Interest Type *</label>
                        <select wire:model="loanData.interest_type" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="none">No Interest</option>
                            <option value="fixed">Fixed Interest</option>
                            <option value="variable">Variable Interest</option>
                        </select>
                        @error('loanData.interest_type') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Interest Rate (%) *</label>
                        <input type="number" min="0" step="0.0001" wire:model="loanData.interest_rate" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('loanData.interest_rate') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Interest Calculation Method</label>
                        <select wire:model="loanData.interest_method" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="simple">Simple</option>
                            <option value="flat">Flat</option>
                            <option value="reducing_balance">Reducing Balance</option>
                        </select>
                        @error('loanData.interest_method') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Agreement Date *</label>
                        <input type="date" wire:model="loanData.agreement_date" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('loanData.agreement_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">First Repayment Date</label>
                        <input type="date" wire:model="loanData.first_repayment_date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('loanData.first_repayment_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Maturity Date</label>
                        <input type="date" wire:model="loanData.maturity_date" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('loanData.maturity_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Loan Terms</label>
                        <textarea wire:model="loanData.terms" rows="3" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('loanData.terms') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium">Notes</label>
                        <textarea wire:model="loanData.notes" rows="2" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('loanData.notes') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <x-filament::button type="button" color="gray" outlined wire:click="resetLoanForm">Clear</x-filament::button>
                    <x-filament::button type="submit">Save Loan Draft</x-filament::button>
                </div>
            </form>
</details>
        @endif

        @if ($activeTab === 'disbursement')

            {{-- LOAN_DISBURSEMENT_STAT_CARDS_V1 --}}
            @php($disbursementStats = $this->loanDisbursementStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Disbursement Records</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($disbursementStats['total_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">All recorded disbursements</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Confirmed Disbursements</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($disbursementStats['confirmed_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Accounting journals posted</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Awaiting Accounting</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($disbursementStats['pending_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Submitted, not yet posted</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Confirmed Amount</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($disbursementStats['confirmed_amount'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Posted disbursements only</div>
                </div>
            </div>

            <div class="rounded-xl border border-warning-300 bg-warning-50 p-4 text-sm text-warning-900 dark:bg-warning-950 dark:text-warning-100">
                A disbursement is the release of loan funds to the school. It debits Cash/Bank and credits Loans Payable. Pending and draft disbursements reserve the available loan principal; they do not yet increase the posted liability.
            </div>

            <details class="fm-details fm-collapsible-form">
    <summary><span>Record Loan Disbursement</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createDisbursementDraft" class="space-y-4 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="text-lg font-semibold">Record Loan Disbursement</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium">Active Loan *</label>
                        <select wire:model="disbursementData.loan_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select loan</option>
                            @foreach ($this->activeLoans() as $loan)
                                <option value="{{ $loan->id }}">{{ $loan->loan_number }} — {{ $loan->lender_name }} (ETB {{ number_format((float) $loan->principal_amount, 2) }})</option>
                            @endforeach
                        </select>
                        @error('disbursementData.loan_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Disbursement Date *</label>
                        <input type="date" wire:model="disbursementData.disbursement_date" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('disbursementData.disbursement_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Amount (ETB) *</label>
                        <input type="number" min="0.01" step="0.01" wire:model="disbursementData.amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('disbursementData.amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Cash / Bank Account *</label>
                        <select wire:model="disbursementData.cash_account_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select account</option>
                            @foreach ($this->cashAccounts() as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('disbursementData.cash_account_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Reference Number</label>
                        <input wire:model="disbursementData.reference_number" maxlength="100" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('disbursementData.reference_number') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Notes</label>
                        <textarea wire:model="disbursementData.notes" rows="2" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('disbursementData.notes') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <x-filament::button type="button" color="gray" outlined wire:click="resetDisbursementForm">Clear</x-filament::button>
                    <x-filament::button type="submit">Save Disbursement Draft</x-filament::button>
                </div>
            </form>
</details>
        @endif

        @if ($activeTab === 'repayment')

            {{-- LOAN_REPAYMENT_STAT_CARDS_V1 --}}
            @php($repaymentStats = $this->loanRepaymentStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Repayment Records</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($repaymentStats['total_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">All recorded repayments</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Confirmed Repayments</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($repaymentStats['confirmed_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Accounting journals posted</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Principal Repaid</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($repaymentStats['principal_repaid'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Posted principal repayments only</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Interest Paid</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($repaymentStats['interest_paid'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Posted interest payments only</div>
                </div>
            </div>

            <div class="rounded-xl border border-info-300 bg-info-50 p-4 text-sm text-info-900 dark:bg-info-950 dark:text-info-100">
                Enter principal and interest separately. Principal reduces Loans Payable; interest is charged to Interest Expense (5001). Other charges are currently disabled until a designated expense account is configured. The repayment total is principal plus interest.
            </div>

            <details class="fm-details fm-collapsible-form">
    <summary><span>Record Loan Repayment</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createRepaymentDraft" class="space-y-4 rounded-xl border bg-white p-5 dark:border-gray-700 dark:bg-gray-900">
                <h2 class="text-lg font-semibold">Record Loan Repayment</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm font-medium">Active Loan *</label>
                        <select wire:model="repaymentData.loan_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select loan</option>
                            @foreach ($this->activeLoans() as $loan)
                                <option value="{{ $loan->id }}">{{ $loan->loan_number }} — {{ $loan->lender_name }} ({{ $loan->interest_type }} interest)</option>
                            @endforeach
                        </select>
                        @error('repaymentData.loan_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Repayment Date *</label>
                        <input type="date" wire:model="repaymentData.repayment_date" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('repaymentData.repayment_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Principal Amount (ETB) *</label>
                        <input type="number" min="0" step="0.01" wire:model="repaymentData.principal_amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('repaymentData.principal_amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Interest Amount (ETB) *</label>
                        <input type="number" min="0" step="0.01" wire:model="repaymentData.interest_amount" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('repaymentData.interest_amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Other Charges (ETB)</label>
                        <input type="number" min="0" step="0.01" wire:model="repaymentData.other_charges" readonly class="mt-1 w-full rounded-lg border-gray-300 bg-gray-100 dark:border-gray-600 dark:bg-gray-800">
                        <p class="mt-1 text-xs text-gray-500">Currently fixed at zero because no other-charge expense account is configured.</p>
                        @error('repaymentData.other_charges') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Cash / Bank Account *</label>
                        <select wire:model="repaymentData.cash_account_id" required class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                            <option value="">Select account</option>
                            @foreach ($this->cashAccounts() as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('repaymentData.cash_account_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Reference Number</label>
                        <input wire:model="repaymentData.reference_number" maxlength="100" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800">
                        @error('repaymentData.reference_number') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-medium">Notes</label>
                        <textarea wire:model="repaymentData.notes" rows="2" class="mt-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-800"></textarea>
                        @error('repaymentData.notes') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <x-filament::button type="button" color="gray" outlined wire:click="resetRepaymentForm">Clear</x-filament::button>
                    <x-filament::button type="submit">Save Repayment Draft</x-filament::button>
                </div>
            </form>
</details>
        @endif

        <div class="overflow-x-auto rounded-xl border bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <h2 class="font-semibold">Loan Register & Transaction History</h2>
                <button type="button" wire:click="clearLoanFilters" class="rounded-lg border px-3 py-2 text-sm font-medium">Clear filters</button>
            </div>
 <details class="fm-details fm-collapsible-filter">
 <summary><span class="fm-collapse-title"><span class="fm-collapse-icon">⌕</span> Filter Loans</span><span class="fm-collapse-action">Show filters <span class="fm-chevron">⌄</span></span></summary>
            <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <input type="search" wire:model.live.debounce.300ms="loanSearch" placeholder="Search loan number or lender..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                <select wire:model.live="loanStatusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                    <option value="">All statuses</option>
                    <option value="draft">Draft</option>
                    <option value="active">Active</option>
                </select>
                <select wire:model.live="loanInterestFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                    <option value="">All interest types</option>
                    <option value="none">No Interest</option>
                    <option value="fixed">Fixed</option>
                    <option value="variable">Variable</option>
                </select>
            </div>


 </details>
            <table class="w-full min-w-[1200px] text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="p-2">Loan No.</th>
                        <th class="p-2">Lender</th>
                        <th class="p-2 text-right">Principal</th>
                        <th class="p-2 text-right">Disbursed</th>
                        <th class="p-2 text-right">Outstanding</th>
                        <th class="p-2">Interest</th>
                        <th class="p-2">Status</th>
                        <th class="p-2">Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($this->loans() as $loan)
                        <tr class="border-b dark:border-gray-700">
                            <td class="p-2">{{ $loan->loan_number }}</td>
                            <td class="p-2">
                                {{ $loan->lender_name }}
                                <div class="text-xs text-gray-500">{{ $loan->agreement_reference }}</div>
                            </td>
                            <td class="p-2 text-right">{{ number_format((float) $loan->principal_amount, 2) }}</td>
                            <td class="p-2 text-right">{{ number_format((float) $loan->total_disbursed, 2) }}</td>
                            <td class="p-2 text-right font-semibold">{{ number_format((float) $loan->outstanding_principal, 2) }}</td>
                            <td class="p-2">{{ str($loan->interest_type)->title() }} — {{ number_format((float) $loan->interest_rate, 4) }}%</td>
                            <td class="p-2">
                                <x-filament::badge :color="$loan->status === 'active' ? 'success' : 'gray'">
                                    {{ str($loan->status)->title() }}
                                </x-filament::badge>
                            </td>
                            <td class="p-2">
                                @if ($loan->status === 'draft')
                                    <x-filament::button size="sm" wire:click="activateLoan({{ $loan->id }})" wire:confirm="Activate this loan agreement?">
                                        Activate
                                    </x-filament::button>
                                @else
                                    <span class="text-success-600">Active</span>
                                @endif
                            </td>
                        </tr>

                        @if ($loan->disbursements->isNotEmpty() || $loan->repayments->isNotEmpty())
                            <tr class="bg-gray-50 dark:bg-gray-800">
                                <td colspan="8" class="p-3">
                                    <div class="grid grid-cols-1 gap-4">
                                        <div>
                                            <h3 class="mb-2 text-xs font-semibold uppercase text-gray-500">Disbursement History</h3>
                                            @forelse ($loan->disbursements as $item)
                                                <div class="mb-2 rounded-lg border bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                                                    <div class="flex flex-wrap justify-between gap-2">
                                                        <strong>{{ $item->disbursement_number }}</strong>
                                                        <span>ETB {{ number_format((float) $item->amount, 2) }}</span>
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        {{ $item->disbursement_date?->format('Y-m-d') }}
                                                        | {{ str($item->status)->replace('_', ' ')->title() }}
                                                        | {{ $item->cashAccount?->name }}
                                                    </div>
                                                    @if ($item->journalEntry)
                                                        <div class="text-xs text-gray-500">
                                                            Journal {{ $item->journalEntry->entry_number }} — {{ $item->journalEntry->status }}
                                                        </div>
                                                    @endif

                                                    @if ($item->status === 'draft')
                                                        <div class="mt-2">
                                                            <x-filament::button size="xs" wire:click="submitDisbursement({{ $item->id }})" wire:confirm="Create the disbursement journal draft? The posted loan balance will change only after accounting approval and posting.">
                                                                Submit to Accounting
                                                            </x-filament::button>
                                                        </div>
                                                    @elseif ($item->status === 'pending_accounting')
                                                        <span class="text-xs text-warning-600">Awaiting journal posting</span>
                                                    @elseif ($item->status === 'confirmed')
                                                        <span class="text-xs text-success-600">Posted and confirmed</span>
                                                    @endif
                                                </div>
                                            @empty
                                                <p class="text-xs text-gray-500">No disbursements recorded.</p>
                                            @endforelse
                                        </div>

                                        <div>
                                            <h3 class="mb-2 text-xs font-semibold uppercase text-gray-500">Repayment History</h3>
                                            @forelse ($loan->repayments as $item)
                                                <div class="mb-2 rounded-lg border bg-white p-3 dark:border-gray-700 dark:bg-gray-900">
                                                    <div class="flex flex-wrap justify-between gap-2">
                                                        <strong>{{ $item->repayment_number }}</strong>
                                                        <span>ETB {{ number_format((float) $item->total_amount, 2) }}</span>
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        {{ $item->repayment_date?->format('Y-m-d') }}
                                                        | Principal {{ number_format((float) $item->principal_amount, 2) }}
                                                        | Interest {{ number_format((float) $item->interest_amount, 2) }}
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        {{ str($item->status)->replace('_', ' ')->title() }}
                                                        | {{ $item->cashAccount?->name }}
                                                    </div>
                                                    @if ($item->journalEntry)
                                                        <div class="text-xs text-gray-500">
                                                            Journal {{ $item->journalEntry->entry_number }} — {{ $item->journalEntry->status }}
                                                        </div>
                                                    @endif

                                                    @if ($item->status === 'draft')
                                                        <div class="mt-2">
                                                            <x-filament::button size="xs" wire:click="submitRepayment({{ $item->id }})" wire:confirm="Create the repayment journal draft? Principal and interest will affect posted accounts only after approval and posting.">
                                                                Submit to Accounting
                                                            </x-filament::button>
                                                        </div>
                                                    @elseif ($item->status === 'pending_accounting')
                                                        <span class="text-xs text-warning-600">Awaiting journal posting</span>
                                                    @elseif ($item->status === 'confirmed')
                                                        <span class="text-xs text-success-600">Posted and confirmed</span>
                                                    @endif
                                                </div>
                                            @empty
                                                <p class="text-xs text-gray-500">No repayments recorded.</p>
                                            @endforelse
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="8" class="p-6 text-center text-gray-500">No loan agreements have been registered.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
