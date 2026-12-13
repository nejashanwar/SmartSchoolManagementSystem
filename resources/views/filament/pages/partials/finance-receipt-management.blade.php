<section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
    <h2 class="text-lg font-bold">Issued Receipts</h2>
    <p class="mt-1 text-sm text-gray-500">Receipts are generated automatically only after the payment accounting journal is approved and posted. A saved or pending payment does not produce a receipt.</p>

 <details class="fm-details fm-collapsible-filter">
 <summary><span class="fm-collapse-title"><span class="fm-collapse-icon">⌕</span> Filter Receipts</span><span class="fm-collapse-action">Show filters <span class="fm-chevron">⌄</span></span></summary>
    <div class="mt-5 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
        <h3 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-200">Filter Receipts</h3>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium">Search</label>
                <input type="search" wire:model.live.debounce.300ms="receiptSearch" placeholder="Receipt, payer, payment or reference..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Payment Method</label>
                <select wire:model.live="receiptPaymentMethodFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
                    <option value="">All payment methods</option>
                    <option value="cash">Cash</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="mobile_money">Mobile Money</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Payment Status</label>
                <select wire:model.live="receiptPaymentStatusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
                    <option value="">All payment statuses</option>
                    <option value="draft">Draft</option>
                    <option value="pending_accounting">Pending Accounting</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Receipt Date From</label>
                <input type="date" wire:model.live="receiptDateFrom" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Receipt Date To</label>
                <input type="date" wire:model.live="receiptDateTo" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
        </div>
        <div class="mt-3 flex justify-end">
            <button type="button" wire:click="clearReceiptFilters" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold dark:border-gray-600 dark:bg-gray-900">Clear filters</button>
        </div>
    </div>


 </details>
    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-[650px] text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                <tr>
                    <th class="px-3 py-3">Receipt Number</th>
                    <th class="px-3 py-3">Date</th>
                    <th class="px-3 py-3">Received From</th>
                    <th class="px-3 py-3">Payment</th>
                    <th class="px-3 py-3">Allocated Invoices</th>
                    <th class="px-3 py-3 text-right">Amount</th>
                    <th class="px-3 py-3">Issued By</th>
                    <th class="px-3 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($this->receipts() as $receipt)
                    <tr>
                        <td class="px-3 py-3 font-semibold">{{ $receipt->receipt_number }}</td>
                        <td class="px-3 py-3">{{ $receipt->receipt_date->format('d M Y') }}</td>
                        <td class="px-3 py-3">{{ $receipt->received_from ?? '—' }}</td>
                        <td class="px-3 py-3">
                            <div class="font-medium">{{ $receipt->payment?->payment_number ?? '—' }}</div>
                            <div class="text-xs text-gray-500">{{ ucfirst(str_replace('_', ' ', $receipt->payment?->status ?? 'unknown')) }}</div>
                        </td>
                        <td class="px-3 py-3">
                            @forelse ($receipt->payment?->allocations ?? [] as $allocation)
                                <div class="mb-1">
                                    <span class="font-medium">{{ $allocation->invoice?->invoice_number ?? 'Invoice unavailable' }}</span>
                                    <span class="text-xs text-gray-500">— {{ number_format((float) $allocation->amount, 2) }} ETB</span>
                                </div>
                            @empty
                                —
                            @endforelse
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) ($receipt->payment?->amount ?? 0), 2) }} ETB</td>
                        <td class="px-3 py-3">{{ $receipt->issuer?->name ?? '—' }}</td>
                        <td class="px-3 py-3 text-right">
                            <a href="{{ route('admin.finance-receipts.print', $receipt) }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex items-center rounded-lg bg-primary-600 px-3 py-2 text-xs font-semibold text-white hover:bg-primary-700">
                                Print / PDF
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-8 text-center text-gray-500">No receipts have been issued. A receipt appears here after its payment journal is posted.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
