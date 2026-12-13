<x-filament-panels::page>
    


    @php
        $tabs = [
            'invoice-management' => 'Invoice Management',
            'receipt-management' => 'Receipt Management',
            'payment-collection' => 'Payment Collection',
            'outstanding-balances' => 'Outstanding Balances',
        ];
    @endphp

    <div id="finance-extension-ui" class="fm-wrap space-y-6">
        <div class="flex flex-wrap gap-2 border-b border-gray-200 pb-3 dark:border-gray-700">
            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    @class([
                        'rounded-lg px-4 py-2 text-sm font-semibold transition',
                        'bg-primary-600 text-white' => $activeTab === $key,
                        'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200' => $activeTab !== $key,
                    ])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

            @if ($activeTab === 'invoice-management')
            {{-- INVOICE_TAB_STAT_CARDS_V2 --}}
            @php($collectionStats = $this->collectionStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Posted Invoices</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($collectionStats['posted_invoice_count']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">ETB {{ number_format($collectionStats['posted_invoice_total'], 2) }} total value</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Issued / Unpaid Invoices</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($collectionStats['unpaid_invoice_count']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Posted invoices with outstanding balances</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Confirmed Payments</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($collectionStats['confirmed_payment_total'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format($collectionStats['confirmed_payment_count']) }} posted payments</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Outstanding Balance</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($collectionStats['outstanding_total'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Remaining balance on posted invoices</div>
                </div>
            </div>


            <div class="grid grid-cols-1 gap-6">
                <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900 xl:col-span-1">
                    <h2 class="text-lg font-bold">Create Invoice Draft</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        This module handles additional revenue invoices only. Tuition and registration remain in Fee Management.
                    </p>

                    <details class="fm-details fm-collapsible-form">
    <summary><span>Invoice Draft Form</span><span class="fm-details-hint">Click to expand or collapse</span></summary>
<form wire:submit="createInvoiceDraft" class="mt-5 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-sm font-medium">Invoice Category</label>
                            <select wire:model="invoiceData.invoice_type" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                                <option value="rental">Rental Income</option>
                                <option value="learning_materials">Learning Materials</option>
                                <option value="transport">Transport</option>
                                <option value="other_student_fees">Other Student Fees</option>
                            </select>
                            @error('invoiceData.invoice_type') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">Student (optional)</label>
                            <select wire:model="invoiceData.student_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                            @error('invoiceData.student_id') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                                <option value="">External customer / payer</option>
                                @foreach ($this->students() as $student)
                                    <option value="{{ $student->id }}">
                                        {{ $student->full_name }} — {{ $student->admission_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">Customer / Payer Name</label>
                            <input wire:model="invoiceData.customer_name" type="text" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800" placeholder="Required for external customers">
                            @error('invoiceData.customer_name') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">Customer Contact</label>
                            <input wire:model="invoiceData.customer_contact" type="text" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                            @error('invoiceData.customer_contact') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                        </div>

                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium">Invoice Date</label>
                                <input wire:model="invoiceData.invoice_date" type="date" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                            @error('invoiceData.invoice_date') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1 block text-sm font-medium">Due Date</label>
                                <input wire:model="invoiceData.due_date" type="date" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                            @error('invoiceData.due_date') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="border-t border-gray-200 pt-4 dark:border-gray-700">
                            <div class="mb-3 flex items-center justify-between">
                                <h3 class="font-semibold">Invoice Items</h3>
                                <button type="button" wire:click="addInvoiceItem" class="text-sm font-semibold text-primary-600">
                                    + Add Item
                                </button>
                            </div>

                            @foreach ($invoiceData['items'] as $index => $item)
                                <div wire:key="invoice-item-{{ $index }}" class="mb-4 space-y-3 rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm font-semibold">Item {{ $index + 1 }}</span>
                                        @if (count($invoiceData['items']) > 1)
                                            <button type="button" wire:click="removeInvoiceItem({{ $index }})" class="text-sm text-danger-600">
                                                Remove
                                            </button>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div class="sm:col-span-2">
                                            <label class="mb-1 block text-xs">Item Description</label>
                                            <input wire:model="invoiceData.items.{{ $index }}.description" type="text" placeholder="Item description" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                                            @error('invoiceData.items.' . $index . '.description') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:col-span-2">
                                        <div>
                                            <label class="mb-1 block text-xs">Quantity</label>
                                            <input wire:model="invoiceData.items.{{ $index }}.quantity" type="number" min="0.001" step="0.001" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                                    @error('invoiceData.items.' . $index . '.quantity') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs">Unit Price (ETB)</label>
                                            <input wire:model="invoiceData.items.{{ $index }}.unit_price" type="number" min="0.01" step="0.01" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                                    @error('invoiceData.items.' . $index . '.unit_price') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-xs">Cost Center (optional)</label>
                                        <select wire:model="invoiceData.items.{{ $index }}.cost_center_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                                    @error('invoiceData.items.' . $index . '.cost_center_id') <p class="text-sm text-danger-600">{{ $message }}</p> @enderror
                                            <option value="">No cost center</option>
                                            @foreach ($this->costCenters() as $center)
                                                <option value="{{ $center->id }}">{{ $center->code }} — {{ $center->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium">Notes</label>
                            <textarea wire:model="invoiceData.notes" rows="3" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800"></textarea>
                            @error('invoiceData.notes') <p class="mt-1 text-sm text-danger-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="rounded-lg bg-warning-50 p-3 text-sm text-warning-800 dark:bg-warning-950 dark:text-warning-200">
                            Discounts are disabled until a dedicated contra-revenue account is configured.
                        </div>

                        <button type="submit" wire:loading.attr="disabled" class="w-full rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-primary-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="createInvoiceDraft">Save Invoice Draft</span>
                            <span wire:loading wire:target="createInvoiceDraft">Saving...</span>
                        </button>
                    </form>
</details>
                </section>

                <section class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900 xl:col-span-2">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-bold">Finance Invoices</h2>
                            <p class="text-sm text-gray-500">Latest 100 invoices</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold dark:bg-gray-800">
                            {{ $this->invoices()->count() }} records
                        </span>
                    </div>

 <details class="fm-details fm-collapsible-filter">
 <summary><span class="fm-collapse-title"><span class="fm-collapse-icon">⌕</span> Filter Invoices</span><span class="fm-collapse-action">Show filters <span class="fm-chevron">⌄</span></span></summary>
                    <div class="mb-4 flex flex-wrap justify-end">
                        <button type="button" wire:click="clearInvoiceFilters" class="rounded-lg border px-3 py-2 text-sm font-medium">Clear filters</button>
                    </div>
                    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <input type="search" wire:model.live.debounce.300ms="invoiceSearch" placeholder="Search invoice number or customer..." class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                        <select wire:model.live="invoiceTypeFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                            <option value="">All invoice types</option>
                            <option value="rental">Rental Income</option>
                            <option value="learning_materials">Learning Materials</option>
                            <option value="transport">Transport</option>
                            <option value="other_student_fees">Other Student Fees</option>
                        </select>
                        <select wire:model.live="invoiceStatusFilter" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800">
                            <option value="">All statuses</option>
                            <option value="draft">Draft</option>
                            <option value="pending_accounting">Pending Accounting</option>
                            <option value="issued">Issued</option>
                            <option value="partially_paid">Partially Paid</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>

 </details>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-700">
                                <tr>
                                    <th class="px-3 py-3">Invoice</th>
                                    <th class="px-3 py-3">Customer</th>
                                    <th class="px-3 py-3">Date</th>
                                    <th class="px-3 py-3 text-right">Total</th>
                                    <th class="px-3 py-3">Status</th>
                                    <th class="px-3 py-3">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse ($this->invoices() as $invoice)
                                    <tr>
                                        <td class="px-3 py-3">
                                            <div class="font-semibold">{{ $invoice->invoice_number }}</div>
                                            <div class="text-xs text-gray-500">{{ str($invoice->invoice_type)->replace('_', ' ')->title() }}</div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div>{{ $invoice->customer_name ?: ($invoice->student?->full_name ?? "—") }}</div>
                                            @if ($invoice->student)
                                                <div class="text-xs text-gray-500">{{ $invoice->student->admission_number }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3">{{ $invoice->invoice_date->format('d M Y') }}</td>
                                        <td class="px-3 py-3 text-right font-semibold tabular-nums">
                                            {{ number_format((float) $invoice->total_amount, 2) }} ETB
                                        </td>
                                        <td class="px-3 py-3">
                                            <span @class([
                                                'rounded-full px-2.5 py-1 text-xs font-semibold',
                                                'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200' => $invoice->status === 'draft',
                                                'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200' => $invoice->status === 'issued',
                                                'bg-warning-100 text-warning-800 dark:bg-warning-950 dark:text-warning-200' => $invoice->status === 'pending_accounting',
                                                'bg-warning-100 text-warning-800 dark:bg-warning-950 dark:text-warning-200' => $invoice->status === 'partially_paid',
                                                'bg-success-100 text-success-800 dark:bg-success-950 dark:text-success-200' => $invoice->status === 'paid',
                                            ])>
                                                {{ str($invoice->status)->replace('_', ' ')->title() }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3">
                                            @if ($invoice->status === 'draft')
                                                <button
                                                    type="button"
                                                    wire:click="issueInvoice({{ $invoice->id }})"
                                                    wire:confirm="Issue this invoice and create its accounting journal draft?"
                                                    wire:loading.attr="disabled"
                                                    class="rounded-lg bg-primary-600 px-3 py-2 text-xs font-semibold text-white hover:bg-primary-700"
                                                >
                                                    Issue Invoice
                                                </button>
                                            @elseif ($invoice->journalEntry)
                                                <span class="text-xs text-gray-500">
                                                    JE: {{ $invoice->journalEntry->entry_number }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-3 py-10 text-center text-gray-500">
                                            No finance invoices have been created.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        @elseif ($activeTab === 'payment-collection')
            {{-- PAYMENT_TAB_STAT_CARDS_V1 --}}
            @php($paymentStats = $this->paymentStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Total Payment Records</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($paymentStats['total_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">All recorded payment entries</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Confirmed Payments</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($paymentStats['confirmed_amount'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ number_format($paymentStats['confirmed_records']) }} posted payments</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Awaiting Accounting</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($paymentStats['pending_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Pending journal posting</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Draft Payments</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($paymentStats['draft_records']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Not yet submitted</div>
                </div>
            </div>

            @include('filament.pages.partials.finance-payment-collection')
        @elseif ($activeTab === 'receipt-management')
            {{-- RECEIPT_TAB_STAT_CARDS_V1 --}}
            @php($receiptStats = $this->receiptStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Issued Receipts</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($receiptStats['receipt_count']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Receipts generated after posting</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Receipt Payment Value</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($receiptStats['receipt_amount'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Confirmed and posted payments</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Posted Payments</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($receiptStats['posted_payment_count']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Accounting entries posted</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Receipt Status</div>
                    <div class="mt-2 text-2xl font-extrabold">Journal Posted</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Receipts follow successful posting</div>
                </div>
            </div>

            @include('filament.pages.partials.finance-receipt-management')
        @elseif ($activeTab === 'outstanding-balances')
            {{-- OUTSTANDING_TAB_STAT_CARDS_V1 --}}
            @php($outstandingStats = $this->outstandingStatistics())
            <div class="fm-grid grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6">
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Outstanding Invoices</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($outstandingStats['invoice_count']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Posted invoices with unpaid balances</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Total Outstanding</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">ETB {{ number_format($outstandingStats['outstanding_total'], 2) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Remaining amount to collect</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Overdue Invoices</div>
                    <div class="mt-2 text-2xl font-extrabold tabular-nums">{{ number_format($outstandingStats['overdue_count']) }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Past due date with a balance</div>
                </div>
                <div class="fm-stat">
                    <div class="text-sm font-semibold text-gray-600 dark:text-gray-300">Collection Status</div>
                    <div class="mt-2 text-2xl font-extrabold">{{ $outstandingStats['invoice_count'] > 0 ? 'Balance Due' : 'Clear' }}</div>
                    <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">Based on posted invoices</div>
                </div>
            </div>

            @include('filament.pages.partials.finance-outstanding-balances')
        @endif
    </div>
</x-filament-panels::page>
