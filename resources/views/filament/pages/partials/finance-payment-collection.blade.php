<div class="grid grid-cols-1 gap-6">
    <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
        <h2 class="text-lg font-bold">Record Payment</h2>
        <p class="mt-1 text-sm text-gray-500">Record a payment and allocate it to one or more outstanding invoices. Invoice balances update only after its accounting journal is posted.</p>

        <details class="fm-details fm-collapsible-form">
    <summary><span>Invoice Allocations</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createPaymentDraft" class="mt-5 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="mb-1 block text-sm font-medium">Payment Date</label>
                <input type="date" wire:model="paymentData.payment_date" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                @error('paymentData.payment_date') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Payment Method</label>
                <select wire:model="paymentData.payment_method" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                @error('paymentData.payment_method') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="mobile_money">Mobile Money</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Cash / Bank Account</label>
                <select wire:model="paymentData.cash_account_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                @error('paymentData.cash_account_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                    <option value="">Select account</option>
                    @foreach ($this->cashAccounts() as $account)
                        <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Total Payment (ETB)</label>
                <input type="number" min="0.01" step="0.01" wire:model="paymentData.amount" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                @error('paymentData.amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium">Reference Number</label>
                <input type="text" wire:model="paymentData.reference_number" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                @error('paymentData.reference_number') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
            </div>
            </div>

            <div class="border-t border-gray-200 pt-4 dark:border-gray-700">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="font-semibold">Invoice Allocations</h3>
                    <button type="button" wire:click="addPaymentAllocation" class="text-sm font-semibold text-primary-600">+ Add Invoice</button>
                </div>

                @foreach ($paymentData['allocations'] as $index => $allocation)
                    <div wire:key="payment-allocation-{{ $index }}" class="mb-3 space-y-2 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold">Allocation {{ $index + 1 }}</span>
                            @if (count($paymentData['allocations']) > 1)
                                <button type="button" wire:click="removePaymentAllocation({{ $index }})" class="text-xs text-danger-600">Remove</button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <select wire:model="paymentData.allocations.{{ $index }}.finance_invoice_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        @error('paymentData.allocations.' . $index . '.finance_invoice_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                            <option value="">Select outstanding invoice</option>
                            @foreach ($this->outstandingInvoices() as $invoice)
                                <option value="{{ $invoice->id }}">
                                    {{ $invoice->invoice_number }} — {{ $invoice->customer_name }} — Balance: {{ number_format((float) $invoice->balance_due, 2) }} ETB
                                </option>
                            @endforeach
                        </select>

                        <input type="number" min="0.01" step="0.01" wire:model="paymentData.allocations.{{ $index }}.amount" placeholder="Allocation amount (ETB)" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        @error('paymentData.allocations.' . $index . '.amount') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="sm:col-span-2">
                <label class="mb-1 block text-sm font-medium">Notes</label>
                <textarea wire:model="paymentData.notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                </textarea>
                @error('paymentData.notes') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
            </div>

            <p class="rounded-lg bg-warning-50 p-3 text-xs text-warning-800 dark:bg-warning-950 dark:text-warning-200">
                Allocation total must exactly equal the payment amount. Draft and pending-accounting allocations reserve invoice balances. Invoice balances update and receipts are issued only after the payment journal is posted.
            </p>

            <button type="submit" wire:loading.attr="disabled" class="w-full rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
                <span wire:loading.remove wire:target="createPaymentDraft">Save Payment Draft</span>
                <span wire:loading wire:target="createPaymentDraft">Saving...</span>
            </button>
        </form>
</details>
    </section>

    <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
        <h2 class="mb-4 text-lg font-bold">Payment Records</h2>
        <details class="fm-details fm-collapsible-filter">
            <summary>
                <span class="fm-collapse-title">
                    <span class="fm-collapse-icon">⌕</span>
                    Payment Filters
                </span>
                <span class="fm-collapse-action">Show filters <span class="fm-chevron">⌄</span></span>
            </summary>
            <div class="mb-4 flex justify-end">
                <button type="button" wire:click="clearPaymentFilters" class="rounded-lg border px-3 py-2 text-sm font-medium">Clear filters</button>
            </div>
            <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
            <input type="search" wire:model.live.debounce.300ms="paymentSearch" placeholder="Search payment number or reference..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
            <select wire:model.live="paymentMethodFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                <option value="">All payment methods</option>
                <option value="cash">Cash</option>
                <option value="bank_transfer">Bank Transfer</option>
                <option value="mobile_money">Mobile Money</option>
            </select>
            <select wire:model.live="paymentStatusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                <option value="">All statuses</option>
                <option value="draft">Draft</option>
                <option value="pending_accounting">Pending Accounting</option>
                <option value="confirmed">Confirmed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            </div>
        </details>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-sm">
                <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                    <tr>
                        <th class="px-3 py-3">Payment</th>
                        <th class="px-3 py-3">Date</th>
                        <th class="px-3 py-3 text-right">Amount</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Receipt</th>
                        <th class="px-3 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse ($this->payments() as $payment)
                        <tr>
                            <td class="px-3 py-3 font-semibold">{{ $payment->payment_number }}</td>
                            <td class="px-3 py-3">{{ $payment->payment_date->format('d M Y') }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $payment->amount, 2) }} ETB</td>
                            <td class="px-3 py-3">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200' => $payment->status === 'draft',
                                    'bg-warning-100 text-warning-800 dark:bg-warning-950 dark:text-warning-200' => $payment->status === 'pending_accounting',
                                    'bg-success-100 text-success-800 dark:bg-success-950 dark:text-success-200' => $payment->status === 'confirmed',
                                    'bg-danger-100 text-danger-800 dark:bg-danger-950 dark:text-danger-200' => $payment->status === 'cancelled',
                                ])>
                                    {{ str($payment->status)->replace('_', ' ')->title() }}
                                </span>
                            </td>
                            <td class="px-3 py-3">{{ $payment->receipt?->receipt_number ?? '—' }}</td>
                            <td class="px-3 py-3">
                                @if ($payment->status === 'draft')
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" wire:click="confirmPayment({{ $payment->id }})" wire:confirm="Create the accounting journal draft for this payment? Invoice balances will remain unchanged until the journal is posted." wire:loading.attr="disabled" class="rounded-lg bg-primary-600 px-3 py-2 text-xs font-semibold text-white">
                                            Create Journal Draft
                                        </button>
                                        <button type="button" wire:click="cancelPayment({{ $payment->id }})" wire:confirm="Cancel this draft payment? Its invoice reservations will be released." wire:loading.attr="disabled" class="rounded-lg bg-danger-600 px-3 py-2 text-xs font-semibold text-white">
                                            Cancel Draft
                                        </button>
                                    </div>
                                @elseif ($payment->status === 'pending_accounting' && $payment->journalEntry)
                                    <div class="space-y-1">
                                        <span class="block text-xs font-semibold text-warning-700 dark:text-warning-300">Awaiting journal posting</span>
                                        <span class="block text-xs text-gray-500">JE: {{ $payment->journalEntry->entry_number }} · {{ str($payment->journalEntry->status)->replace('_', ' ')->title() }}</span>
                                    </div>
                                @elseif ($payment->status === 'confirmed' && $payment->journalEntry)
                                    <div class="space-y-1">
                                        <span class="block text-xs text-success-700 dark:text-success-300">Journal posted</span>
                                        <span class="block text-xs text-gray-500">JE: {{ $payment->journalEntry->entry_number }}</span>
                                    </div>
                                @elseif ($payment->status === 'cancelled')
                                    <span class="text-xs text-gray-500">Cancelled — reservation released; payment history retained</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-gray-500">No finance payments recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
