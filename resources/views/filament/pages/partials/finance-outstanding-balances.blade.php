<section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-lg font-bold">Outstanding Invoice Balances</h2>
            <p class="text-sm text-gray-500">Only issued or partially paid invoices whose accounting journals are posted are included.</p>
        </div>
        <div class="rounded-lg bg-warning-50 px-4 py-2 text-sm font-semibold text-warning-800 dark:bg-warning-950 dark:text-warning-200">
            Total outstanding:
            {{ number_format((float) $this->outstandingTotal(), 2) }} ETB
        </div>
    </div>

 <details class="fm-details fm-collapsible-filter">
 <summary><span class="fm-collapse-title"><span class="fm-collapse-icon">⌕</span> Filter Outstanding Invoices</span><span class="fm-collapse-action">Show filters <span class="fm-chevron">⌄</span></span></summary>
    <div class="mb-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
        <h3 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-200">Filter Outstanding Invoices</h3>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-medium">Search</label>
                <input type="search" wire:model.live.debounce.300ms="outstandingSearch" placeholder="Invoice number or customer..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Invoice Category</label>
                <select wire:model.live="outstandingCategoryFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
                    <option value="">All categories</option>
                    <option value="rental">Rental Income</option>
                    <option value="learning_materials">Learning Materials</option>
                    <option value="transport">Transport</option>
                    <option value="other_student_fees">Other Student Fees</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Due Date Status</label>
                <select wire:model.live="outstandingDueStatusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
                    <option value="">All due dates</option>
                    <option value="overdue">Overdue</option>
                    <option value="due_today">Due Today</option>
                    <option value="upcoming">Upcoming</option>
                    <option value="no_due_date">No Due Date</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Invoice Date From</label>
                <input type="date" wire:model.live="outstandingInvoiceDateFrom" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Invoice Date To</label>
                <input type="date" wire:model.live="outstandingInvoiceDateTo" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Due Date From</label>
                <input type="date" wire:model.live="outstandingDueDateFrom" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
            <div>
                <label class="mb-1 block text-xs font-medium">Due Date To</label>
                <input type="date" wire:model.live="outstandingDueDateTo" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900">
            </div>
        </div>
        <div class="mt-3 flex justify-end">
            <button type="button" wire:click="clearOutstandingFilters" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold dark:border-gray-600 dark:bg-gray-900">Clear filters</button>
        </div>
    </div>

 </details>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                <tr>
                    <th class="px-3 py-3">Invoice</th>
                    <th class="px-3 py-3">Customer</th>
                    <th class="px-3 py-3">Invoice Date</th>
                    <th class="px-3 py-3">Due Date</th>
                    <th class="px-3 py-3 text-right">Total</th>
                    <th class="px-3 py-3 text-right">Paid</th>
                    <th class="px-3 py-3 text-right">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($this->outstandingInvoices() as $invoice)
                    <tr>
                        <td class="px-3 py-3 font-semibold">{{ $invoice->invoice_number }}</td>
                        <td class="px-3 py-3">{{ $invoice->customer_name ?: ($invoice->student?->full_name ?? '—') }}</td>
                        <td class="px-3 py-3">{{ $invoice->invoice_date->format('d M Y') }}</td>
                        <td class="px-3 py-3">{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $invoice->total_amount, 2) }}</td>
                        <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $invoice->paid_amount, 2) }}</td>
                        <td class="px-3 py-3 text-right font-semibold tabular-nums">
                            {{ number_format((float) $invoice->balance_due, 2) }} ETB
                            @if ($invoice->due_date && $invoice->due_date->isBefore(today()) && $invoice->balance_due > 0)
                                <div class="text-xs font-normal text-danger-600">Overdue</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-3 py-8 text-center text-gray-500">No outstanding finance invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
