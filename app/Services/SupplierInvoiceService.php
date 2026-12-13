<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\JournalEntry;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierInvoiceService
{
    private const GRNI_SUBTYPE = 'goods_received_not_invoiced';

    private const PAYABLES_SUBTYPE = 'accounts_payable';

    public function createDraft(User $actor, array $data): SupplierInvoice
    {
        $this->validateInvoiceInput($data);

        return DB::transaction(function () use ($actor, $data): SupplierInvoice {
            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($data['supplier_id']);

            if ($supplier->status !== 'active') {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Only active suppliers can receive new invoices.',
                ]);
            }

            $invoiceNumber = trim($data['invoice_number']);

            if (SupplierInvoice::query()
                ->where('supplier_id', $supplier->id)
                ->where('invoice_number', $invoiceNumber)
                ->exists()) {
                throw ValidationException::withMessages([
                    'invoice_number' => 'This invoice number already exists for this supplier.',
                ]);
            }

            $invoice = SupplierInvoice::query()->create([
                'supplier_id' => $supplier->id,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => '0.00',
                'total_amount' => '0.00',
                'paid_amount' => '0.00',
                'balance_due' => '0.00',
                'status' => SupplierInvoice::STATUS_DRAFT,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $subtotalCents = 0;

            foreach ($data['items'] as $line) {
                $receiptItem = GoodsReceiptItem::query()
                    ->with(['goodsReceipt.purchaseOrder'])
                    ->lockForUpdate()
                    ->findOrFail($line['goods_receipt_item_id']);

                $this->ensureReceiptItemBelongsToSupplier(
                    $receiptItem,
                    $supplier->id,
                );

                $this->ensureReceiptCanBeInvoiced($receiptItem);

                $quantityMilli = $this->toMilliunits($line['quantity']);
                $unitPriceCents = $this->toCents($line['unit_price']);

                if ($quantityMilli <= 0 || $unitPriceCents <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Invoice quantities and unit prices must be greater than zero.',
                    ]);
                }

                $receiptUnitPriceCents = $this->toCents($receiptItem->unit_cost);

                if ($unitPriceCents !== $receiptUnitPriceCents) {
                    throw ValidationException::withMessages([
                        'items' => "The invoice unit price for {$receiptItem->item_name} must match the accepted Goods Receipt unit cost. Price variance accounting is not configured yet.",
                    ]);
                }

                $this->ensureQuantityAvailable(
                    $receiptItem,
                    $quantityMilli,
                );

                $lineTotalCents = $this->calculateLineCents(
                    $quantityMilli,
                    $unitPriceCents,
                );

                $invoice->items()->create([
                    'goods_receipt_item_id' => $receiptItem->id,
                    'item_name' => $receiptItem->item_name,
                    'unit_name' => $receiptItem->unit_name,
                    'quantity' => $this->formatMilliunits($quantityMilli),
                    'unit_price' => $this->formatCents($unitPriceCents),
                    'line_total' => $this->formatCents($lineTotalCents),
                    'notes' => $line['notes'] ?? null,
                ]);

                $subtotalCents += $lineTotalCents;
            }

            if ($subtotalCents <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'The supplier invoice must have a positive total.',
                ]);
            }

            $amount = $this->formatCents($subtotalCents);

            $invoice->update([
                'subtotal' => $amount,
                'total_amount' => $amount,
                'balance_due' => $amount,
            ]);

            AuditEvent::record(
                'procurement.supplier_invoice.created',
                $invoice,
                [
                    'supplier_id' => $supplier->id,
                    'invoice_number' => $invoice->invoice_number,
                    'total_amount' => $amount,
                    'items_count' => $invoice->items()->count(),
                ],
                causer: $actor,
            );

            return $invoice->fresh(['supplier', 'items.goodsReceiptItem.goodsReceipt']);
        }, attempts: 5);
    }

    public function confirm(
        SupplierInvoice $supplierInvoice,
        User $actor,
    ): SupplierInvoice {
        return DB::transaction(function () use (
            $supplierInvoice,
            $actor,
        ): SupplierInvoice {
            $invoice = SupplierInvoice::query()
                ->lockForUpdate()
                ->with('items.goodsReceiptItem.goodsReceipt.purchaseOrder')
                ->findOrFail($supplierInvoice->id);

            if ($invoice->status !== SupplierInvoice::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft supplier invoices can be confirmed.',
                ]);
            }

            if ($invoice->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'An invoice without items cannot be confirmed.',
                ]);
            }

            if (JournalEntry::query()
                ->where('source_type', 'supplier_invoice')
                ->where('source_id', $invoice->id)
                ->lockForUpdate()
                ->exists()) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A Finance journal already exists for this supplier invoice.',
                ]);
            }

            $totalCents = 0;

            foreach ($invoice->items as $line) {
                $receiptItem = GoodsReceiptItem::query()
                    ->with(['goodsReceipt.purchaseOrder'])
                    ->lockForUpdate()
                    ->findOrFail($line->goods_receipt_item_id);

                $this->ensureReceiptItemBelongsToSupplier(
                    $receiptItem,
                    $invoice->supplier_id,
                );

                $this->ensureReceiptCanBeInvoiced($receiptItem);

                $quantityMilli = $this->toMilliunits($line->quantity);
                $unitPriceCents = $this->toCents($line->unit_price);

                if ($unitPriceCents !== $this->toCents($receiptItem->unit_cost)) {
                    throw ValidationException::withMessages([
                        'items' => "The unit price for {$line->item_name} no longer matches the Goods Receipt cost.",
                    ]);
                }

                $this->ensureQuantityAvailable(
                    $receiptItem,
                    $quantityMilli,
                    $invoice->id,
                );

                $calculatedLineCents = $this->calculateLineCents(
                    $quantityMilli,
                    $unitPriceCents,
                );

                if ($calculatedLineCents !== $this->toCents($line->line_total)) {
                    throw ValidationException::withMessages([
                        'items' => "The stored line total for {$line->item_name} is inconsistent.",
                    ]);
                }

                $totalCents += $calculatedLineCents;
            }

            if (
                $totalCents <= 0
                || $totalCents !== $this->toCents($invoice->total_amount)
                || $totalCents !== $this->toCents($invoice->subtotal)
            ) {
                throw ValidationException::withMessages([
                    'total_amount' => 'The invoice total does not match its verified goods receipt items.',
                ]);
            }

            $entryDate = Carbon::parse($invoice->invoice_date)->toDateString();

            $fiscalYear = $this->findOpenFiscalYear($entryDate);

            $grniAccount = $this->findRequiredAccount(
                self::GRNI_SUBTYPE,
                ChartOfAccount::TYPE_LIABILITY,
                'Goods Received Not Invoiced (GRNI)',
            );

            $payablesAccount = $this->findRequiredAccount(
                self::PAYABLES_SUBTYPE,
                ChartOfAccount::TYPE_LIABILITY,
                'Accounts Payable',
            );

            $amount = $this->formatCents($totalCents);

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $entryDate,
                'description' => 'Supplier invoice '.$invoice->invoice_number,
                'reference' => $invoice->invoice_number,
                'source_type' => 'supplier_invoice',
                'source_id' => $invoice->id,
                'lines' => [
                    [
                        'chart_of_account_id' => $grniAccount->id,
                        'description' => 'Clear goods received not invoiced - '.$invoice->invoice_number,
                        'debit' => $amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $payablesAccount->id,
                        'description' => 'Supplier liability - '.$invoice->invoice_number,
                        'debit' => '0.00',
                        'credit' => $amount,
                    ],
                ],
            ]);

            $invoice->update([
                'status' => SupplierInvoice::STATUS_CONFIRMED,
                'paid_amount' => '0.00',
                'balance_due' => $amount,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'procurement.supplier_invoice.confirmed',
                $invoice,
                [
                    'invoice_number' => $invoice->invoice_number,
                    'total_amount' => $amount,
                    'journal_entry_id' => $journal->id,
                ],
                causer: $actor,
            );

            return $invoice->fresh(['supplier', 'items', 'journalEntry']);
        }, attempts: 5);
    }

    private function validateInvoiceInput(array $data): void
    {
        validator($data, [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'invoice_number' => ['required', 'string', 'max:100'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.goods_receipt_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:goods_receipt_items,id',
            ],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0'],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();
    }

    private function ensureReceiptItemBelongsToSupplier(
        GoodsReceiptItem $item,
        int $supplierId,
    ): void {
        $receipt = $item->goodsReceipt;

        if (! $receipt || (int) $receipt->supplier_id !== $supplierId) {
            throw ValidationException::withMessages([
                'items' => 'A Goods Receipt item does not belong to the selected supplier.',
            ]);
        }

        if (
            $receipt->purchaseOrder
            && (int) $receipt->purchaseOrder->supplier_id !== $supplierId
        ) {
            throw ValidationException::withMessages([
                'items' => 'The Goods Receipt supplier does not match its Purchase Order supplier.',
            ]);
        }
    }

    private function ensureReceiptCanBeInvoiced(GoodsReceiptItem $item): void
    {
        $receipt = $item->goodsReceipt;

        if (
            ! $receipt
            || $receipt->status !== GoodsReceipt::STATUS_RECEIVED
            || $receipt->inspection_status === GoodsReceipt::INSPECTION_REJECTED
        ) {
            throw ValidationException::withMessages([
                'items' => "Goods Receipt item {$item->item_name} is not from a confirmed, accepted Goods Receipt.",
            ]);
        }

        if (
            $item->condition === GoodsReceiptItem::CONDITION_DAMAGED
            || $this->toMilliunits($item->received_quantity)
                <= $this->toMilliunits($item->damaged_quantity)
        ) {
            throw ValidationException::withMessages([
                'items' => "Damaged goods cannot be included in a supplier invoice: {$item->item_name}.",
            ]);
        }
    }

    private function ensureQuantityAvailable(
        GoodsReceiptItem $item,
        int $requestedMilli,
        ?int $currentInvoiceId = null,
    ): void {
        $acceptedMilli = $this->toMilliunits($item->received_quantity)
            - $this->toMilliunits($item->damaged_quantity);

        $alreadyInvoicedMilli = 0;

        $invoicedItems = $item->supplierInvoiceItems()
            ->whereHas('supplierInvoice', function ($query) use ($currentInvoiceId) {
                $query->whereIn('status', [
                    SupplierInvoice::STATUS_CONFIRMED,
                    SupplierInvoice::STATUS_PARTIALLY_PAID,
                    SupplierInvoice::STATUS_PAID,
                ]);

                if ($currentInvoiceId !== null) {
                    $query->where('id', '!=', $currentInvoiceId);
                }
            })
            ->get(['quantity']);

        foreach ($invoicedItems as $invoicedItem) {
            $alreadyInvoicedMilli += $this->toMilliunits($invoicedItem->quantity);
        }

        if ($requestedMilli > ($acceptedMilli - $alreadyInvoicedMilli)) {
            throw ValidationException::withMessages([
                'items' => "The requested invoice quantity for {$item->item_name} exceeds the accepted quantity that remains uninvoiced.",
            ]);
        }
    }

    private function findOpenFiscalYear(string $date): FiscalYear
    {
        $years = FiscalYear::query()
            ->where('status', FiscalYear::STATUS_OPEN)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->lockForUpdate()
            ->get();

        if ($years->count() !== 1) {
            throw ValidationException::withMessages([
                'fiscal_year_id' => 'Exactly one open fiscal year must contain the supplier invoice date.',
            ]);
        }

        return $years->first();
    }

    private function findRequiredAccount(
        string $subtype,
        string $accountType,
        string $label,
    ): ChartOfAccount {
        $accounts = ChartOfAccount::query()
            ->where('account_subtype', $subtype)
            ->where('account_type', $accountType)
            ->where('is_active', true)
            ->where('is_group', false)
            ->lockForUpdate()
            ->get();

        if ($accounts->count() !== 1 || ! $accounts->first()->isPostable()) {
            throw ValidationException::withMessages([
                'chart_of_accounts' => "Finance requires exactly one active, postable {$label} account with subtype '{$subtype}'.",
            ]);
        }

        return $accounts->first();
    }

    private function toMilliunits(string|int|float $quantity): int
    {
        $value = trim((string) $quantity);
        $negative = str_starts_with($value, '-');
        $value = ltrim($value, '+-');

        if (! preg_match('/^(\\d+)(?:\\.(\\d+))?$/', $value, $matches)) {
            throw new \InvalidArgumentException('Invalid quantity decimal value.');
        }

        $whole = (int) $matches[1];
        $fraction = str_pad($matches[2] ?? '', 4, '0');
        $milliunits = ($whole * 1000) + (int) substr($fraction, 0, 3);

        if ((int) $fraction[3] >= 5) {
            $milliunits++;
        }

        return $negative ? -$milliunits : $milliunits;
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function calculateLineCents(int $quantityMilli, int $unitPriceCents): int
    {
        return intdiv(($quantityMilli * $unitPriceCents) + 500, 1000);
    }

    private function formatMilliunits(int $quantity): string
    {
        return intdiv($quantity, 1000).'.'.str_pad(
            (string) ($quantity % 1000),
            3,
            '0',
            STR_PAD_LEFT,
        );
    }

    private function formatCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad(
            (string) ($amount % 100),
            2,
            '0',
            STR_PAD_LEFT,
        );
    }
}
