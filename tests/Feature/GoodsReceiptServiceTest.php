<?php

namespace Tests\Feature;

use App\Services\ChartOfAccountService;

use App\Services\AccountingPeriodService;

use App\Models\JournalEntry;

use App\Models\FiscalYear;

use App\Models\ChartOfAccount;

use App\Models\GoodsReceipt;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\User;
use App\Services\GoodsReceiptService;
use App\Services\PurchaseOrderService;
use App\Services\PurchaseRequestService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GoodsReceiptServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeOrderedPurchaseOrder(float $quantity = 10): array
    {
        $actor = User::factory()->create();
        $approver = User::factory()->create();

        $this->actingAs($actor);

        // Every accepted Goods Receipt must create a Finance journal draft.
        $yearStart = now()->startOfYear()->toDateString();
        $yearEnd = now()->endOfYear()->toDateString();

        $fiscalYear = FiscalYear::query()->create([
            'name' => 'Goods Receipt Test FY ' . now()->year,
            'starts_on' => $yearStart,
            'ends_on' => $yearEnd,
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $actor->id,
        ]);

        app(AccountingPeriodService::class)
            ->generateForFiscalYear($fiscalYear, $actor);

        $accountService = app(ChartOfAccountService::class);

        $accountService->create($actor, [
            'name' => 'Goods Receipt Test Inventory Asset',
            'account_type' => ChartOfAccount::TYPE_ASSET,
            'account_subtype' => 'inventory_asset',
            'is_group' => false,
            'is_active' => true,
        ]);

        $accountService->create($actor, [
            'name' => 'Goods Receipt Test Goods Received Not Invoiced',
            'account_type' => ChartOfAccount::TYPE_LIABILITY,
            'account_subtype' => 'goods_received_not_invoiced',
            'is_group' => false,
            'is_active' => true,
        ]);

        $accountService->create($actor, [
            'name' => 'Goods Receipt Test Accounts Payable',
            'account_type' => ChartOfAccount::TYPE_LIABILITY,
            'account_subtype' => 'accounts_payable',
            'is_group' => false,
            'is_active' => true,
        ]);

        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'GR-CAT-01',
            'name' => 'Goods Receipt Test Category',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'GR-ITEM-01',
            'name' => 'Exercise Book',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'consumable',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        $store = Store::query()->create([
            'code' => 'GR-MAIN-01',
            'name' => 'Goods Receipt Main Store',
            'status' => 'active',
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Goods Receipt Supplier',
            'status' => 'active',
        ]);

        $request = app(PurchaseRequestService::class)->createDraft(
            $actor,
            [
                'request_date' => now()->toDateString(),
                'required_by' => now()->addDays(7)->toDateString(),
                'purpose' => 'Goods receipt service testing',
                'items' => [[
                    'inventory_item_id' => $item->id,
                    'measurement_unit_id' => $unit->id,
                    'quantity' => number_format($quantity, 3, '.', ''),
                    'estimated_unit_cost' => '10.00',
                ]],
            ],
        );

        $request = app(PurchaseRequestService::class)->submit(
            $request,
            $actor,
        );

        $request = app(PurchaseRequestService::class)->approve(
            $request,
            $approver,
        );

        $requestItem = $request->items()->firstOrFail();

        $order = app(PurchaseOrderService::class)->createDraft(
            $actor,
            [
                'purchase_request_id' => $request->id,
                'supplier_id' => $supplier->id,
                'order_date' => now()->toDateString(),
                'expected_delivery_date' => now()->addDays(5)->toDateString(),
                'discount_amount' => '0.00',
                'delivery_address' => 'Madrasa Ifaa Islaamaa',
                'payment_terms' => 'Payment after delivery',
                'items' => [[
                    'purchase_request_item_id' => $requestItem->id,
                    'quantity' => number_format($quantity, 3, '.', ''),
                    'unit_price' => '10.00',
                    'tax_rate' => '0.000',
                ]],
            ],
        );

        $order = app(PurchaseOrderService::class)->markOrdered(
            $order,
            $actor,
        );

        return compact(
            'actor',
            'approver',
            'unit',
            'category',
            'item',
            'store',
            'supplier',
            'request',
            'order',
        );
    }

    private function makeReceipt(
        array $context,
        string $inspectionStatus = GoodsReceipt::INSPECTION_PASSED,
        string $receivedQuantity = '10.000',
        string $damagedQuantity = '0.000',
    ): GoodsReceipt {
        $orderItem = $context['order']->items()->firstOrFail();

        return app(GoodsReceiptService::class)->createDraft(
            $context['actor'],
            [
                'purchase_order_id' => $context['order']->id,
                'store_id' => $context['store']->id,
                'receipt_date' => now()->toDateString(),
                'inspection_status' => $inspectionStatus,
                'inspection_notes' => 'Goods receipt test inspection',
                'delivery_note_number' => 'DN-TEST-001',
                'items' => [[
                    'purchase_order_item_id' => $orderItem->id,
                    'received_quantity' => $receivedQuantity,
                    'damaged_quantity' => $damagedQuantity,
                    'notes' => 'Goods receipt test item',
                ]],
            ],
        );
    }

    public function test_passed_goods_receipt_confirms_and_updates_stock_and_purchase_order(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PASSED,
            '10.000',
            '0.000',
        );

        $confirmed = app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        $this->assertSame(GoodsReceipt::STATUS_RECEIVED, $confirmed->status);
        $this->assertSame(
            GoodsReceipt::INSPECTION_PASSED,
            $confirmed->inspection_status,
        );
        $this->assertSame($context['actor']->id, $confirmed->confirmed_by);
        $this->assertNotNull($confirmed->confirmed_at);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $context['order']->id,
            'quantity_received' => '10.000',
        ]);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $context['order']->id,
            'status' => PurchaseOrder::STATUS_RECEIVED,
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $context['item']->id,
            'store_id' => $context['store']->id,
            'quantity_on_hand' => '10.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $context['item']->id,
            'movement_type' => StockMovementService::RECEIVE,
            'quantity' => '10.000',
            'to_store_id' => $context['store']->id,
            'reference_type' => $receipt->getMorphClass(),
            'reference_id' => $receipt->id,
        ]);

        // Finance must create exactly one balanced, unposted journal draft.
        $journal = JournalEntry::query()
            ->with('lines.account')
            ->where('source_type', 'goods_receipt')
            ->where('source_id', $receipt->id)
            ->firstOrFail();

        $this->assertSame(JournalEntry::STATUS_DRAFT, $journal->status);
        $this->assertSame($receipt->id, $journal->source_id);
        $this->assertSame('goods_receipt', $journal->source_type);
        $this->assertCount(2, $journal->lines);

        $debitLine = $journal->lines[0];
        $creditLine = $journal->lines[1];

        $this->assertSame(
            'inventory_asset',
            $debitLine->account->account_subtype,
        );
        $this->assertSame(
            'goods_received_not_invoiced',
            $creditLine->account->account_subtype,
        );

        $this->assertGreaterThan(0, (float) $debitLine->debit);
        $this->assertSame('0.00', $debitLine->credit);
        $this->assertSame('0.00', $creditLine->debit);
        $this->assertGreaterThan(0, (float) $creditLine->credit);
        $this->assertEquals(
            (float) $debitLine->debit,
            (float) $creditLine->credit,
        );

        $this->assertSame(
            1,
            JournalEntry::query()
                ->where('source_type', 'goods_receipt')
                ->where('source_id', $receipt->id)
                ->count(),
        );

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.goods_receipt.confirmed',
            'subject_type' => GoodsReceipt::class,
            'subject_id' => $receipt->id,
            'causer_id' => $context['actor']->id,
        ]);
    }

    public function test_pending_and_rejected_goods_receipts_cannot_be_confirmed(): void
    {
        $context = $this->makeOrderedPurchaseOrder();
        $service = app(GoodsReceiptService::class);

        foreach ([
            GoodsReceipt::INSPECTION_PENDING,
            GoodsReceipt::INSPECTION_REJECTED,
        ] as $inspectionStatus) {
            $receipt = $this->makeReceipt(
                $context,
                $inspectionStatus,
                '5.000',
                '0.000',
            );

            try {
                $service->confirmReceived($receipt, $context['actor']);
                $this->fail(
                    "A {$inspectionStatus} receipt must not be confirmed.",
                );
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(
                    'inspection_status',
                    $exception->errors(),
                );
            }

            $this->assertDatabaseHas('goods_receipts', [
                'id' => $receipt->id,
                'status' => GoodsReceipt::STATUS_DRAFT,
            ]);
        }

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $context['order']->id,
            'quantity_received' => '0.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);

        $this->assertDatabaseHas('purchase_orders', [
            'id' => $context['order']->id,
            'status' => PurchaseOrder::STATUS_ORDERED,
        ]);
    }

    public function test_partially_damaged_receipt_adds_only_good_quantity_to_stock(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PARTIAL,
            '10.000',
            '3.000',
        );

        app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        // All physically delivered goods count toward PO received quantity.
        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $context['order']->id,
            'quantity_received' => '10.000',
        ]);

        // Damaged goods must not enter usable stock.
        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $context['item']->id,
            'store_id' => $context['store']->id,
            'quantity_on_hand' => '7.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $context['item']->id,
            'movement_type' => StockMovementService::RECEIVE,
            'quantity' => '7.000',
            'to_store_id' => $context['store']->id,
        ]);

        $this->assertDatabaseHas('goods_receipt_items', [
            'goods_receipt_id' => $receipt->id,
            'received_quantity' => '10.000',
            'damaged_quantity' => '3.000',
            'condition' => 'partial',
        ]);
    }

    public function test_goods_receipt_cannot_receive_more_than_remaining_purchase_order_quantity(): void
    {
        $context = $this->makeOrderedPurchaseOrder(10);
        $orderItem = $context['order']->items()->firstOrFail();

        try {
            app(GoodsReceiptService::class)->createDraft(
                $context['actor'],
                [
                    'purchase_order_id' => $context['order']->id,
                    'store_id' => $context['store']->id,
                    'receipt_date' => now()->toDateString(),
                    'inspection_status' => GoodsReceipt::INSPECTION_PASSED,
                    'items' => [[
                        'purchase_order_item_id' => $orderItem->id,
                        'received_quantity' => '10.001',
                        'damaged_quantity' => '0.000',
                    ]],
                ],
            );

            $this->fail(
                'A goods receipt must not exceed the remaining PO quantity.',
            );
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'items.0.received_quantity',
                $exception->errors(),
            );
        }

        $this->assertDatabaseCount('goods_receipts', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_confirming_the_same_goods_receipt_twice_does_not_duplicate_stock(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PASSED,
            '10.000',
            '0.000',
        );

        $service = app(GoodsReceiptService::class);

        $service->confirmReceived($receipt, $context['actor']);

        try {
            $service->confirmReceived($receipt, $context['actor']);
            $this->fail('A confirmed receipt must not be confirmed again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $context['item']->id,
            'store_id' => $context['store']->id,
            'quantity_on_hand' => '10.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 1);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $context['order']->id,
            'quantity_received' => '10.000',
        ]);
    }

    public function test_inactive_store_prevents_confirmation_without_changing_stock_or_purchase_order(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PASSED,
            '5.000',
            '0.000',
        );

        $context['store']->update(['status' => 'inactive']);

        try {
            app(GoodsReceiptService::class)->confirmReceived(
                $receipt,
                $context['actor'],
            );

            $this->fail('A receipt for an inactive store must not be confirmed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('store_id', $exception->errors());
        }

        $this->assertDatabaseHas('goods_receipts', [
            'id' => $receipt->id,
            'status' => GoodsReceipt::STATUS_DRAFT,
        ]);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $context['order']->id,
            'quantity_received' => '0.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_inactive_inventory_item_prevents_confirmation_without_partial_stock_updates(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PASSED,
            '5.000',
            '0.000',
        );

        $context['item']->update(['is_active' => false]);

        try {
            app(GoodsReceiptService::class)->confirmReceived(
                $receipt,
                $context['actor'],
            );

            $this->fail('An inactive inventory item must not be received.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertDatabaseHas('goods_receipts', [
            'id' => $receipt->id,
            'status' => GoodsReceipt::STATUS_DRAFT,
        ]);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $context['order']->id,
            'quantity_received' => '0.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('stock_balances', 0);
    }

    public function test_goods_receipt_rejects_damaged_quantity_greater_than_received_quantity(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        try {
            app(GoodsReceiptService::class)->createDraft(
                $context['actor'],
                [
                    'purchase_order_id' => $context['order']->id,
                    'store_id' => $context['store']->id,
                    'receipt_date' => now()->toDateString(),
                    'inspection_status' => GoodsReceipt::INSPECTION_PARTIAL,
                    'items' => [[
                        'purchase_order_item_id' => $context['order']->items()->first()->id,
                        'received_quantity' => '5.000',
                        'damaged_quantity' => '5.001',
                    ]],
                ],
            );

            $this->fail(
                'Damaged quantity must not exceed received quantity.',
            );
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'items.0.damaged_quantity',
                $exception->errors(),
            );
        }

        $this->assertDatabaseCount('goods_receipts', 0);
    }


    public function test_passed_inspection_rejects_damaged_quantities(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        try {
            $this->makeReceipt(
                $context,
                GoodsReceipt::INSPECTION_PASSED,
                '10.000',
                '2.000',
            );

            $this->fail('Passed inspection must not contain damaged goods.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'inspection_status',
                $exception->errors(),
            );
        }

        $this->assertDatabaseCount('goods_receipts', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_partial_inspection_requires_both_good_and_damaged_goods(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        foreach (['0.000', '10.000'] as $damagedQuantity) {
            try {
                $this->makeReceipt(
                    $context,
                    GoodsReceipt::INSPECTION_PARTIAL,
                    '10.000',
                    $damagedQuantity,
                );

                $this->fail(
                    'Partial inspection must contain both good and damaged goods.',
                );
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(
                    'inspection_status',
                    $exception->errors(),
                );
            }
        }

        $this->assertDatabaseCount('goods_receipts', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_updating_draft_enforces_inspection_and_damage_consistency(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PENDING,
            '10.000',
            '0.000',
        );

        $orderItem = $context['order']->items()->firstOrFail();

        try {
            app(GoodsReceiptService::class)->updateDraft(
                $receipt,
                $context['actor'],
                [
                    'purchase_order_id' => $context['order']->id,
                    'store_id' => $context['store']->id,
                    'receipt_date' => now()->toDateString(),
                    'inspection_status' => GoodsReceipt::INSPECTION_PASSED,
                    'items' => [[
                        'purchase_order_item_id' => $orderItem->id,
                        'received_quantity' => '10.000',
                        'damaged_quantity' => '1.000',
                    ]],
                ],
            );

            $this->fail('Invalid inspection data must not update a draft receipt.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'inspection_status',
                $exception->errors(),
            );
        }

        $this->assertDatabaseHas('goods_receipts', [
            'id' => $receipt->id,
            'status' => GoodsReceipt::STATUS_DRAFT,
            'inspection_status' => GoodsReceipt::INSPECTION_PENDING,
        ]);

        $this->assertDatabaseHas('goods_receipt_items', [
            'goods_receipt_id' => $receipt->id,
            'damaged_quantity' => '0.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 0);
    }
    public function test_supplier_invoice_confirmation_creates_draft_grni_to_payables_journal(): void
{
    $context = $this->makeOrderedPurchaseOrder();

    $receipt = $this->makeReceipt($context);

    $receipt = app(GoodsReceiptService::class)->confirmReceived(
        $receipt,
        $context['actor'],
    );

    $receiptItem = $receipt->items()->firstOrFail();

    $invoice = app(\App\Services\SupplierInvoiceService::class)->createDraft(
        $context['actor'],
        [
            'supplier_id' => $context['supplier']->id,
            'invoice_number' => 'SUP-INV-TEST-001',
            'invoice_date' => now()->toDateString(),
            'items' => [[
                'goods_receipt_item_id' => $receiptItem->id,
                'quantity' => '10.000',
                'unit_price' => '10.00',
            ]],
        ],
    );

    $invoice = app(\App\Services\SupplierInvoiceService::class)->confirm(
        $invoice,
        $context['actor'],
    );

    $this->assertSame(
        \App\Models\SupplierInvoice::STATUS_CONFIRMED,
        $invoice->status,
    );

    $journal = \App\Models\JournalEntry::query()
        ->where('source_type', 'supplier_invoice')
        ->where('source_id', $invoice->id)
        ->firstOrFail();

    $this->assertSame('draft', $journal->status);
    $this->assertDatabaseCount('journal_entry_lines', 4);

    $lines = $journal->lines()->with('account')->get();

    $this->assertCount(2, $lines);
    $this->assertEquals('100.00', $lines->sum('debit'));
    $this->assertEquals('100.00', $lines->sum('credit'));

    $this->assertSame(
        'goods_received_not_invoiced',
        $lines->firstWhere('debit', '100.00')->account->account_subtype,
    );

    $this->assertSame(
        'accounts_payable',
        $lines->firstWhere('credit', '100.00')->account->account_subtype,
    );
}


    public function test_supplier_payment_confirmation_creates_draft_payables_to_cash_journal(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt($context);
        $receipt = app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        $receiptItem = $receipt->items()->firstOrFail();

        $invoice = app(\App\Services\SupplierInvoiceService::class)->createDraft(
            $context['actor'],
            [
                'supplier_id' => $context['supplier']->id,
                'invoice_number' => 'SUP-PAY-TEST-001',
                'invoice_date' => now()->toDateString(),
                'items' => [[
                    'goods_receipt_item_id' => $receiptItem->id,
                    'quantity' => '10.000',
                    'unit_price' => '10.00',
                ]],
            ],
        );

        $invoice = app(\App\Services\SupplierInvoiceService::class)->confirm(
            $invoice,
            $context['actor'],
        );

        $cashAccount = app(\App\Services\ChartOfAccountService::class)->create(
            $context['actor'],
            [
                'name' => 'Supplier Payment Test Cash on Hand',
                'account_type' => \App\Models\ChartOfAccount::TYPE_ASSET,
                'is_group' => false,
                'is_active' => true,
                'is_cash_account' => true,
            ],
        );

        $payment = app(\App\Services\SupplierPaymentService::class)->createDraft(
            $context['actor'],
            [
                'supplier_id' => $context['supplier']->id,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'cash',
                'chart_of_account_id' => $cashAccount->id,
                'amount' => '30.00',
                'allocations' => [[
                    'supplier_invoice_id' => $invoice->id,
                    'amount' => '30.00',
                ]],
            ],
        );

        $payment = app(\App\Services\SupplierPaymentService::class)->confirm(
            $payment,
            $context['actor'],
        );

        $this->assertSame(
            \App\Models\SupplierPayment::STATUS_CONFIRMED,
            $payment->status,
        );

        $invoice->refresh();

        $this->assertSame(
            \App\Models\SupplierInvoice::STATUS_PARTIALLY_PAID,
            $invoice->status,
        );
        $this->assertEquals('30.00', $invoice->paid_amount);
        $this->assertEquals('70.00', $invoice->balance_due);

        $journal = \App\Models\JournalEntry::query()
            ->where('source_type', 'supplier_payment')
            ->where('source_id', $payment->id)
            ->firstOrFail();

        $this->assertSame('draft', $journal->status);

        $lines = $journal->lines()->with('account')->get();

        $this->assertCount(2, $lines);
        $this->assertEquals('30.00', $lines->sum('debit'));
        $this->assertEquals('30.00', $lines->sum('credit'));

        $debitLine = $lines->firstWhere('debit', '30.00');
        $creditLine = $lines->firstWhere('credit', '30.00');

        $this->assertSame('accounts_payable', $debitLine->account->account_subtype);
        $this->assertSame($cashAccount->id, $creditLine->chart_of_account_id);
    }


    private function makeConfirmedSupplierInvoiceForPayment(
        array $context,
        string $invoiceNumber,
    ): \App\Models\SupplierInvoice {
        $receipt = $this->makeReceipt($context);
        $receipt = app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        return app(\App\Services\SupplierInvoiceService::class)->confirm(
            app(\App\Services\SupplierInvoiceService::class)->createDraft(
                $context['actor'],
                [
                    'supplier_id' => $context['supplier']->id,
                    'invoice_number' => $invoiceNumber,
                    'invoice_date' => now()->toDateString(),
                    'items' => [[
                        'goods_receipt_item_id' => $receipt->items()->firstOrFail()->id,
                        'quantity' => '10.000',
                        'unit_price' => '10.00',
                    ]],
                ],
            ),
            $context['actor'],
        );
    }

    public function test_supplier_payment_cannot_exceed_invoice_balance(): void
    {
        $context = $this->makeOrderedPurchaseOrder();
        $invoice = $this->makeConfirmedSupplierInvoiceForPayment(
            $context,
            'SUP-PAY-OVER-001',
        );

        $cash = app(\App\Services\ChartOfAccountService::class)->create(
            $context['actor'],
            [
                'name' => 'Payment Overbalance Test Cash',
                'account_type' => \App\Models\ChartOfAccount::TYPE_ASSET,
                'is_group' => false,
                'is_active' => true,
                'is_cash_account' => true,
            ],
        );

        try {
            app(\App\Services\SupplierPaymentService::class)->createDraft(
                $context['actor'],
                [
                    'supplier_id' => $context['supplier']->id,
                    'payment_date' => now()->toDateString(),
                    'payment_method' => 'cash',
                    'chart_of_account_id' => $cash->id,
                    'amount' => '101.00',
                    'allocations' => [[
                        'supplier_invoice_id' => $invoice->id,
                        'amount' => '101.00',
                    ]],
                ],
            );

            $this->fail('A supplier payment must not exceed the invoice balance.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('allocations', $exception->errors());
        }

        $this->assertDatabaseCount('supplier_payments', 0);
        $this->assertDatabaseCount('journal_entries', 2);
        $this->assertEquals('100.00', $invoice->fresh()->balance_due);
    }

    public function test_supplier_payment_rejects_non_cash_chart_account(): void
    {
        $context = $this->makeOrderedPurchaseOrder();
        $invoice = $this->makeConfirmedSupplierInvoiceForPayment(
            $context,
            'SUP-PAY-NONCASH-001',
        );

        $account = app(\App\Services\ChartOfAccountService::class)->create(
            $context['actor'],
            [
                'name' => 'Payment Test Non Cash Asset',
                'account_type' => \App\Models\ChartOfAccount::TYPE_ASSET,
                'is_group' => false,
                'is_active' => true,
                'is_cash_account' => false,
            ],
        );

        try {
            app(\App\Services\SupplierPaymentService::class)->createDraft(
                $context['actor'],
                [
                    'supplier_id' => $context['supplier']->id,
                    'payment_date' => now()->toDateString(),
                    'payment_method' => 'cash',
                    'chart_of_account_id' => $account->id,
                    'amount' => '30.00',
                    'allocations' => [[
                        'supplier_invoice_id' => $invoice->id,
                        'amount' => '30.00',
                    ]],
                ],
            );

            $this->fail('A non-cash account must not be used for supplier payment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('chart_of_account_id', $exception->errors());
        }

        $this->assertDatabaseCount('supplier_payments', 0);
        $this->assertEquals('100.00', $invoice->fresh()->balance_due);
    }

    public function test_confirming_supplier_payment_twice_does_not_duplicate_journal_or_allocation(): void
    {
        $context = $this->makeOrderedPurchaseOrder();
        $invoice = $this->makeConfirmedSupplierInvoiceForPayment(
            $context,
            'SUP-PAY-DUPLICATE-001',
        );

        $cash = app(\App\Services\ChartOfAccountService::class)->create(
            $context['actor'],
            [
                'name' => 'Payment Duplicate Test Cash',
                'account_type' => \App\Models\ChartOfAccount::TYPE_ASSET,
                'is_group' => false,
                'is_active' => true,
                'is_cash_account' => true,
            ],
        );

        $service = app(\App\Services\SupplierPaymentService::class);

        $payment = $service->createDraft(
            $context['actor'],
            [
                'supplier_id' => $context['supplier']->id,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'cash',
                'chart_of_account_id' => $cash->id,
                'amount' => '30.00',
                'allocations' => [[
                    'supplier_invoice_id' => $invoice->id,
                    'amount' => '30.00',
                ]],
            ],
        );

        $service->confirm($payment, $context['actor']);

        try {
            $service->confirm($payment, $context['actor']);
            $this->fail('A confirmed supplier payment must not be confirmed again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 3);
        $this->assertDatabaseCount('supplier_payment_allocations', 1);
        $this->assertEquals('30.00', $invoice->fresh()->paid_amount);
        $this->assertEquals('70.00', $invoice->fresh()->balance_due);
    }


    public function test_supplier_payment_rolls_back_when_finance_journal_creation_fails(): void
    {
        $context = $this->makeOrderedPurchaseOrder();
        $invoice = $this->makeConfirmedSupplierInvoiceForPayment(
            $context,
            'SUP-PAY-ROLLBACK-001',
        );

        $cash = app(\App\Services\ChartOfAccountService::class)->create(
            $context['actor'],
            [
                'name' => 'Payment Rollback Test Cash',
                'account_type' => \App\Models\ChartOfAccount::TYPE_ASSET,
                'is_group' => false,
                'is_active' => true,
                'is_cash_account' => true,
            ],
        );

        $payment = app(\App\Services\SupplierPaymentService::class)->createDraft(
            $context['actor'],
            [
                'supplier_id' => $context['supplier']->id,
                'payment_date' => now()->toDateString(),
                'payment_method' => 'cash',
                'chart_of_account_id' => $cash->id,
                'amount' => '30.00',
                'allocations' => [[
                    'supplier_invoice_id' => $invoice->id,
                    'amount' => '30.00',
                ]],
            ],
        );

        $journalService = \Mockery::mock(\App\Services\JournalEntryService::class);
        $journalService->shouldReceive('createDraft')
            ->once()
            ->andThrow(new \RuntimeException('Simulated journal creation failure.'));

        app()->instance(\App\Services\JournalEntryService::class, $journalService);

        try {
            app(\App\Services\SupplierPaymentService::class)->confirm(
                $payment,
                $context['actor'],
            );

            $this->fail('The simulated Finance journal failure should abort payment confirmation.');
        } catch (\RuntimeException $exception) {
            $this->assertSame(
                'Simulated journal creation failure.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(
            \App\Models\SupplierPayment::STATUS_DRAFT,
            $payment->fresh()->status,
        );

        $this->assertEquals('0.00', $invoice->fresh()->paid_amount);
        $this->assertEquals('100.00', $invoice->fresh()->balance_due);

        $this->assertDatabaseMissing('journal_entries', [
            'source_type' => 'supplier_payment',
            'source_id' => $payment->id,
        ]);

        $this->assertDatabaseCount('journal_entries', 2);
    }


    public function test_supplier_invoice_cannot_include_damaged_goods_quantity(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PARTIAL,
            '10.000',
            '3.000',
        );

        $receipt = app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        try {
            app(\App\Services\SupplierInvoiceService::class)->createDraft(
                $context['actor'],
                [
                    'supplier_id' => $context['supplier']->id,
                    'invoice_number' => 'SUP-DAMAGED-001',
                    'invoice_date' => now()->toDateString(),
                    'items' => [[
                        'goods_receipt_item_id' => $receipt->items()->firstOrFail()->id,
                        'quantity' => '8.000',
                        'unit_price' => '10.00',
                    ]],
                ],
            );

            $this->fail('Damaged goods quantity must not be invoiced.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertDatabaseCount('supplier_invoices', 0);
        $this->assertDatabaseHas('goods_receipt_items', [
            'goods_receipt_id' => $receipt->id,
            'received_quantity' => '10.000',
            'damaged_quantity' => '3.000',
        ]);
    }

    public function test_supplier_invoice_cannot_exceed_accepted_goods_quantity(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt(
            $context,
            GoodsReceipt::INSPECTION_PARTIAL,
            '10.000',
            '3.000',
        );

        $receipt = app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        try {
            app(\App\Services\SupplierInvoiceService::class)->createDraft(
                $context['actor'],
                [
                    'supplier_id' => $context['supplier']->id,
                    'invoice_number' => 'SUP-OVER-QTY-001',
                    'invoice_date' => now()->toDateString(),
                    'items' => [[
                        'goods_receipt_item_id' => $receipt->items()->firstOrFail()->id,
                        'quantity' => '7.001',
                        'unit_price' => '10.00',
                    ]],
                ],
            );

            $this->fail('Invoice quantity must not exceed the accepted quantity of 7.000.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items', $exception->errors());
        }

        $this->assertDatabaseCount('supplier_invoices', 0);
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_supplier_invoice_number_must_be_unique_per_supplier(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt($context);
        $receipt = app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        $data = [
            'supplier_id' => $context['supplier']->id,
            'invoice_number' => 'SUP-DUPLICATE-001',
            'invoice_date' => now()->toDateString(),
            'items' => [[
                'goods_receipt_item_id' => $receipt->items()->firstOrFail()->id,
                'quantity' => '10.000',
                'unit_price' => '10.00',
            ]],
        ];

        app(\App\Services\SupplierInvoiceService::class)->createDraft(
            $context['actor'],
            $data,
        );

        try {
            app(\App\Services\SupplierInvoiceService::class)->createDraft(
                $context['actor'],
                $data,
            );

            $this->fail('Duplicate supplier invoice numbers must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('invoice_number', $exception->errors());
        }

        $this->assertDatabaseCount('supplier_invoices', 1);
        $this->assertDatabaseCount('supplier_invoice_items', 1);
    }

    public function test_confirming_supplier_invoice_twice_does_not_duplicate_journal(): void
    {
        $context = $this->makeOrderedPurchaseOrder();

        $receipt = $this->makeReceipt($context);
        $receipt = app(GoodsReceiptService::class)->confirmReceived(
            $receipt,
            $context['actor'],
        );

        $service = app(\App\Services\SupplierInvoiceService::class);

        $invoice = $service->createDraft(
            $context['actor'],
            [
                'supplier_id' => $context['supplier']->id,
                'invoice_number' => 'SUP-CONFIRM-TWICE-001',
                'invoice_date' => now()->toDateString(),
                'items' => [[
                    'goods_receipt_item_id' => $receipt->items()->firstOrFail()->id,
                    'quantity' => '10.000',
                    'unit_price' => '10.00',
                ]],
            ],
        );

        $service->confirm($invoice, $context['actor']);

        try {
            $service->confirm($invoice, $context['actor']);

            $this->fail('A confirmed supplier invoice must not be confirmed again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseCount('journal_entries', 2);
        $this->assertDatabaseCount('journal_entry_lines', 4);
        $this->assertDatabaseHas('supplier_invoices', [
            'id' => $invoice->id,
            'status' => \App\Models\SupplierInvoice::STATUS_CONFIRMED,
            'total_amount' => '100.00',
            'balance_due' => '100.00',
        ]);

        $this->assertDatabaseCount('supplier_invoice_items', 1);
    }

}
