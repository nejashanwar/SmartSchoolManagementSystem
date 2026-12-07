<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseOrderService;
use App\Services\PurchaseRequestService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseOrderServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeApprovedRequest(float $quantity = 20): array
    {
        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'PO-CAT-01',
            'name' => 'Purchase Order Test Category',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'PO-ITEM-01',
            'name' => 'Exercise Book',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'consumable',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        $requester = User::factory()->create();
        $approver = User::factory()->create();

        $request = app(PurchaseRequestService::class)->createDraft(
            $requester,
            [
                'request_date' => now()->toDateString(),
                'required_by' => now()->addDays(7)->toDateString(),
                'purpose' => 'School supplies',
                'items' => [[
                    'inventory_item_id' => $item->id,
                    'measurement_unit_id' => $unit->id,
                    'quantity' => number_format($quantity, 3, '.', ''),
                    'estimated_unit_cost' => '10.00',
                ]],
            ],
        );

        $request = app(PurchaseRequestService::class)->submit($request, $requester);
        $request = app(PurchaseRequestService::class)->approve($request, $approver);

        return compact('unit', 'item', 'request', 'requester', 'approver');
    }

    private function makeSupplier(string $name): Supplier
    {
        return Supplier::query()->create([
            'name' => $name,
            'status' => 'active',
        ]);
    }

    private function orderData(array $context, Supplier $supplier, array $items = []): array
    {
        $requestItem = $context['request']->items()->first();

        return [
            'purchase_request_id' => $context['request']->id,
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'expected_delivery_date' => now()->addDays(5)->toDateString(),
            'discount_amount' => '0.00',
            'delivery_address' => 'Madrasa Ifaa Islaamaa',
            'payment_terms' => 'Payment after delivery',
            'items' => $items ?: [[
                'purchase_request_item_id' => $requestItem->id,
                'quantity' => '5.000',
                'unit_price' => '20.00',
                'tax_rate' => '5.000',
            ]],
        ];
    }

    public function test_purchase_order_number_and_item_snapshots_are_generated(): void
    {
        $context = $this->makeApprovedRequest();
        $supplier = $this->makeSupplier('First Supplier');

        $order = app(PurchaseOrderService::class)->createDraft(
            $context['requester'],
            $this->orderData($context, $supplier),
        );

        $this->assertSame('PO-0001', $order->po_number);
        $this->assertSame(PurchaseOrder::STATUS_DRAFT, $order->status);
        $this->assertSame('100.00', $order->subtotal);
        $this->assertSame('5.00', $order->tax_amount);
        $this->assertSame('105.00', $order->grand_total);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $order->id,
            'item_name' => 'Exercise Book',
            'unit_name' => 'pc',
            'quantity' => '5.000',
            'quantity_received' => '0.000',
            'unit_price' => '20.00',
            'line_total' => '105.00',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.purchase_order.created',
            'subject_type' => PurchaseOrder::class,
            'subject_id' => $order->id,
        ]);
    }

    public function test_purchase_order_requires_an_approved_request(): void
    {
        $context = $this->makeApprovedRequest();
        $supplier = $this->makeSupplier('First Supplier');

        $request = PurchaseRequest::query()->findOrFail($context['request']->id);
        $request->update(['status' => PurchaseRequest::STATUS_PENDING_APPROVAL]);

        try {
            app(PurchaseOrderService::class)->createDraft(
                $context['requester'],
                $this->orderData($context, $supplier),
            );

            $this->fail('A pending request must not create a purchase order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('purchase_request_id', $exception->errors());
        }

        $this->assertDatabaseCount('purchase_orders', 0);
    }

    public function test_inactive_supplier_cannot_be_used(): void
    {
        $context = $this->makeApprovedRequest();
        $supplier = $this->makeSupplier('Inactive Supplier');
        $supplier->update(['status' => 'inactive']);

        try {
            app(PurchaseOrderService::class)->createDraft(
                $context['requester'],
                $this->orderData($context, $supplier),
            );

            $this->fail('An inactive supplier must not be accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('supplier_id', $exception->errors());
        }

        $this->assertDatabaseCount('purchase_orders', 0);
    }

    public function test_one_approved_request_can_be_split_between_suppliers(): void
    {
        $context = $this->makeApprovedRequest(20);
        $firstSupplier = $this->makeSupplier('Supplier One');
        $secondSupplier = $this->makeSupplier('Supplier Two');
        $service = app(PurchaseOrderService::class);

        $first = $service->createDraft(
            $context['requester'],
            $this->orderData($context, $firstSupplier, [[
                'purchase_request_item_id' => $context['request']->items()->first()->id,
                'quantity' => '8.000',
                'unit_price' => '10.00',
                'tax_rate' => '5.000',
            ]]),
        );

        $second = $service->createDraft(
            $context['requester'],
            $this->orderData($context, $secondSupplier, [[
                'purchase_request_item_id' => $context['request']->items()->first()->id,
                'quantity' => '12.000',
                'unit_price' => '11.00',
                'tax_rate' => '5.000',
            ]]),
        );

        $this->assertNotSame($first->supplier_id, $second->supplier_id);
        $this->assertSame('PO-0001', $first->po_number);
        $this->assertSame('PO-0002', $second->po_number);
        $this->assertDatabaseCount('purchase_orders', 2);
    }

    public function test_total_ordered_quantity_cannot_exceed_request_quantity(): void
    {
        $context = $this->makeApprovedRequest(10);
        $supplier = $this->makeSupplier('First Supplier');
        $service = app(PurchaseOrderService::class);

        $service->createDraft(
            $context['requester'],
            $this->orderData($context, $supplier, [[
                'purchase_request_item_id' => $context['request']->items()->first()->id,
                'quantity' => '7.000',
                'unit_price' => '10.00',
                'tax_rate' => '5.000',
            ]]),
        );

        try {
            $service->createDraft(
                $context['requester'],
                $this->orderData($context, $supplier, [[
                    'purchase_request_item_id' => $context['request']->items()->first()->id,
                    'quantity' => '4.000',
                    'unit_price' => '10.00',
                    'tax_rate' => '5.000',
                ]]),
            );

            $this->fail('The total ordered quantity must not exceed the request.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.quantity', $exception->errors());
        }

        $this->assertDatabaseCount('purchase_orders', 1);
    }

    public function test_discount_is_applied_and_cannot_exceed_subtotal(): void
    {
        $context = $this->makeApprovedRequest();
        $supplier = $this->makeSupplier('First Supplier');
        $data = $this->orderData($context, $supplier);
        $data['discount_amount'] = '10.00';

        $order = app(PurchaseOrderService::class)->createDraft(
            $context['requester'],
            $data,
        );

        $this->assertSame('10.00', $order->discount_amount);
        $this->assertSame('95.00', $order->grand_total);

        $data['discount_amount'] = '101.00';

        try {
            app(PurchaseOrderService::class)->createDraft(
                $context['requester'],
                $data,
            );

            $this->fail('Discount must not exceed subtotal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('discount_amount', $exception->errors());
        }
    }

    public function test_cancelled_order_releases_reserved_request_quantity(): void
    {
        $context = $this->makeApprovedRequest(10);
        $supplier = $this->makeSupplier('First Supplier');
        $service = app(PurchaseOrderService::class);

        $order = $service->createDraft(
            $context['requester'],
            $this->orderData($context, $supplier, [[
                'purchase_request_item_id' => $context['request']->items()->first()->id,
                'quantity' => '10.000',
                'unit_price' => '10.00',
                'tax_rate' => '5.000',
            ]]),
        );

        $cancelled = $service->cancel(
            $order,
            $context['requester'],
            'Supplier could not provide the goods.',
        );

        $this->assertSame(PurchaseOrder::STATUS_CANCELLED, $cancelled->status);

        $replacement = $service->createDraft(
            $context['requester'],
            $this->orderData($context, $supplier, [[
                'purchase_request_item_id' => $context['request']->items()->first()->id,
                'quantity' => '10.000',
                'unit_price' => '12.00',
                'tax_rate' => '5.000',
            ]]),
        );

        $this->assertSame(PurchaseOrder::STATUS_DRAFT, $replacement->status);
    }

    public function test_draft_can_be_marked_ordered_by_its_creator(): void
    {
        $context = $this->makeApprovedRequest();
        $supplier = $this->makeSupplier('First Supplier');
        $service = app(PurchaseOrderService::class);

        $order = $service->createDraft(
            $context['requester'],
            $this->orderData($context, $supplier),
        );

        $ordered = $service->markOrdered($order, $context['requester']);

        $this->assertSame(PurchaseOrder::STATUS_ORDERED, $ordered->status);
        $this->assertNotNull($ordered->ordered_at);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'procurement.purchase_order.ordered',
            'subject_id' => $order->id,
        ]);
    }
}
