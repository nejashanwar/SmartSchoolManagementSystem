<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PurchaseOrderService
{
    public function createDraft(User $actor, array $data): PurchaseOrder
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): PurchaseOrder {
            // Serialize orders created from the same approved request.
            $request = PurchaseRequest::query()
                ->lockForUpdate()
                ->findOrFail($validated['purchase_request_id']);

            $this->ensureApprovedRequest($request);

            $supplier = Supplier::query()
                ->whereKey($validated['supplier_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $supplier) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Please select an active supplier.',
                ]);
            }

            $this->validateRequestItemQuantities(
                $request,
                $validated['items'],
            );

            $totals = $this->calculateTotals(
                $validated['items'],
                (float) ($validated['discount_amount'] ?? 0),
            );

            $order = PurchaseOrder::query()->create([
                'purchase_request_id' => $request->id,
                'supplier_id' => $supplier->id,
                'ordered_by' => $actor->id,
                'order_date' => $validated['order_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'status' => PurchaseOrder::STATUS_DRAFT,
                ...$totals,
                'delivery_address' => $validated['delivery_address'] ?? null,
                'delivery_instructions' => $validated['delivery_instructions'] ?? null,
                'payment_terms' => $validated['payment_terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->replaceItems($order, $request, $validated['items']);

            AuditEvent::record(
                'procurement.purchase_order.created',
                $order,
                [
                    'po_number' => $order->po_number,
                    'purchase_request_id' => $request->id,
                    'supplier_id' => $supplier->id,
                    'grand_total' => $order->grand_total,
                ],
                causer: $actor,
            );

            return $order->load([
                'purchaseRequest',
                'supplier',
                'orderedBy',
                'items.purchaseRequestItem',
                'items.measurementUnit',
            ]);
        }, attempts: 5);
    }

    public function updateDraft(
        PurchaseOrder $purchaseOrder,
        User $actor,
        array $data,
    ): PurchaseOrder {
        $validated = $this->validateData($data);

        return DB::transaction(function () use (
            $purchaseOrder,
            $actor,
            $validated,
        ): PurchaseOrder {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft purchase orders can be edited.',
                ]);
            }

            if ((int) $order->ordered_by !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'purchase_order' => 'Only the user who created this draft can edit it.',
                ]);
            }

            if ((int) $validated['purchase_request_id'] !== (int) $order->purchase_request_id) {
                throw ValidationException::withMessages([
                    'purchase_request_id' => 'The source purchase request cannot be changed.',
                ]);
            }

            $request = PurchaseRequest::query()
                ->lockForUpdate()
                ->findOrFail($order->purchase_request_id);

            $this->ensureApprovedRequest($request);

            $supplier = Supplier::query()
                ->whereKey($validated['supplier_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $supplier) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Please select an active supplier.',
                ]);
            }

            $this->validateRequestItemQuantities(
                $request,
                $validated['items'],
                $order->id,
            );

            $totals = $this->calculateTotals(
                $validated['items'],
                (float) ($validated['discount_amount'] ?? 0),
            );

            $order->update([
                'supplier_id' => $supplier->id,
                'order_date' => $validated['order_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                ...$totals,
                'delivery_address' => $validated['delivery_address'] ?? null,
                'delivery_instructions' => $validated['delivery_instructions'] ?? null,
                'payment_terms' => $validated['payment_terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $this->replaceItems($order, $request, $validated['items']);

            AuditEvent::record(
                'procurement.purchase_order.updated',
                $order,
                [
                    'po_number' => $order->po_number,
                    'supplier_id' => $supplier->id,
                    'grand_total' => $order->grand_total,
                ],
                causer: $actor,
            );

            return $order->fresh([
                'purchaseRequest',
                'supplier',
                'orderedBy',
                'items.purchaseRequestItem',
                'items.measurementUnit',
            ]);
        }, attempts: 5);
    }

    public function markOrdered(PurchaseOrder $purchaseOrder, User $actor): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $actor): PurchaseOrder {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft purchase orders can be marked as ordered.',
                ]);
            }

            if ((int) $order->ordered_by !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'purchase_order' => 'Only the creator can send this purchase order.',
                ]);
            }

            $supplier = Supplier::query()
                ->whereKey($order->supplier_id)
                ->where('status', 'active')
                ->exists();

            if (! $supplier) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'The Purchase Order must have a valid active supplier before it can be ordered.',
                ]);
            }

            $items = $order->items()
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'A purchase order must contain at least one item.',
                ]);
            }

            $expectedSubtotal = 0;
            $expectedTax = 0;

            foreach ($items as $index => $item) {
                $quantity = (float) $item->quantity;
                $unitPrice = (float) $item->unit_price;
                $taxRate = (float) $item->tax_rate;

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => 'Item quantity must be greater than zero.',
                    ]);
                }

                if ($unitPrice <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.unit_price" => 'Unit price must be greater than zero.',
                    ]);
                }

                if ($taxRate < 0 || $taxRate > 100) {
                    throw ValidationException::withMessages([
                        "items.{$index}.tax_rate" => 'Tax rate must be between 0 and 100.',
                    ]);
                }

                $lineSubtotal = round($quantity * $unitPrice, 2);
                $lineTax = round($lineSubtotal * $taxRate / 100, 2);
                $lineTotal = round($lineSubtotal + $lineTax, 2);

                if (
                    round((float) $item->line_subtotal, 2) !== $lineSubtotal
                    || round((float) $item->line_tax, 2) !== $lineTax
                    || round((float) $item->line_total, 2) !== $lineTotal
                ) {
                    throw ValidationException::withMessages([
                        "items.{$index}.unit_price" =>
                            'This item has inconsistent line totals. Edit and save the Purchase Order before ordering it.',
                    ]);
                }

                $expectedSubtotal += $lineSubtotal;
                $expectedTax += $lineTax;
            }

            $expectedSubtotal = round($expectedSubtotal, 2);
            $expectedTax = round($expectedTax, 2);
            $discount = round((float) $order->discount_amount, 2);

            if ($discount < 0 || $discount > $expectedSubtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Discount must be zero or greater and cannot exceed the subtotal.',
                ]);
            }

            $expectedGrandTotal = round(
                $expectedSubtotal - $discount + $expectedTax,
                2,
            );

            if (
                round((float) $order->subtotal, 2) !== $expectedSubtotal
                || round((float) $order->tax_amount, 2) !== $expectedTax
                || round((float) $order->grand_total, 2) !== $expectedGrandTotal
            ) {
                throw ValidationException::withMessages([
                    'grand_total' =>
                        'Purchase Order totals are inconsistent with its items. Edit and save the Purchase Order before ordering it.',
                ]);
            }

            $order->update([
                'status' => PurchaseOrder::STATUS_ORDERED,
                'ordered_at' => now(),
            ]);

            AuditEvent::record(
                'procurement.purchase_order.ordered',
                $order,
                ['po_number' => $order->po_number],
                causer: $actor,
            );

            return $order->fresh([
                'purchaseRequest',
                'supplier',
                'orderedBy',
                'items',
            ]);
        });
    }

    public function cancel(
        PurchaseOrder $purchaseOrder,
        User $actor,
        string $reason,
    ): PurchaseOrder {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 5000) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'A cancellation reason is required (maximum 5000 characters).',
            ]);
        }

        return DB::transaction(function () use (
            $purchaseOrder,
            $actor,
            $reason,
        ): PurchaseOrder {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($purchaseOrder->id);

            if (! in_array($order->status, [
                PurchaseOrder::STATUS_DRAFT,
                PurchaseOrder::STATUS_ORDERED,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft or ordered purchase orders can be cancelled.',
                ]);
            }

            if ($order->items()->where('quantity_received', '>', 0)->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'A purchase order with received items cannot be cancelled.',
                ]);
            }

            $order->update([
                'status' => PurchaseOrder::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            AuditEvent::record(
                'procurement.purchase_order.cancelled',
                $order,
                [
                    'po_number' => $order->po_number,
                    'reason' => $reason,
                ],
                causer: $actor,
            );

            return $order->fresh([
                'purchaseRequest',
                'supplier',
                'orderedBy',
                'items',
            ]);
        });
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'purchase_request_id' => ['required', 'integer', 'exists:purchase_requests,id'],
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => [
                'nullable',
                'date',
                'after_or_equal:order_date',
            ],
            'discount_amount' => [
                'nullable',
                'numeric',
                'gte:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'delivery_address' => ['nullable', 'string', 'max:5000'],
            'delivery_instructions' => ['nullable', 'string', 'max:5000'],
            'payment_terms' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],

            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.purchase_request_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:purchase_request_items,id',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:99999999999.999',
            ],
            'items.*.unit_price' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'items.*.tax_rate' => [
                'required',
                'numeric',
                'gte:0',
                'lte:100',
                'decimal:0,3',
            ],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();
    }

    private function ensureApprovedRequest(PurchaseRequest $request): void
    {
        if ($request->status !== PurchaseRequest::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'purchase_request_id' => 'A purchase order can only be created from an approved purchase request.',
            ]);
        }
    }

    private function validateRequestItemQuantities(
        PurchaseRequest $request,
        array $items,
        ?int $excludeOrderId = null,
    ): void {
        $requestItems = $request->items()
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $index => $data) {
            $requestItem = $requestItems->get((int) $data['purchase_request_item_id']);

            if (! $requestItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_request_item_id" =>
                        'This item does not belong to the selected approved purchase request.',
                ]);
            }

            $alreadyOrdered = PurchaseOrderItem::query()
                ->where('purchase_request_item_id', $requestItem->id)
                ->whereHas('purchaseOrder', function ($query) use ($excludeOrderId): void {
                    $query->where('status', '!=', PurchaseOrder::STATUS_CANCELLED);

                    if ($excludeOrderId !== null) {
                        $query->where('id', '!=', $excludeOrderId);
                    }
                })
                ->sum('quantity');

            $requested = (float) $requestItem->quantity;
            $remaining = round($requested - (float) $alreadyOrdered, 3);
            $requestedNow = (float) $data['quantity'];

            if ($requestedNow > $remaining + 0.000001) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => sprintf(
                        'Requested quantity is %s. Already ordered: %s. Remaining quantity: %s.',
                        number_format($requested, 3, '.', ''),
                        number_format((float) $alreadyOrdered, 3, '.', ''),
                        number_format(max(0, $remaining), 3, '.', ''),
                    ),
                ]);
            }
        }
    }

    private function calculateTotals(array $items, float $discount): array
    {
        $subtotal = 0.0;
        $taxTotal = 0.0;

        foreach ($items as $item) {
            $lineSubtotal = round(
                (float) $item['quantity'] * (float) $item['unit_price'],
                2,
            );

            $lineTax = round(
                $lineSubtotal * ((float) ($item['tax_rate'] ?? 0) / 100),
                2,
            );

            $subtotal += $lineSubtotal;
            $taxTotal += $lineTax;
        }

        $subtotal = round($subtotal, 2);
        $taxTotal = round($taxTotal, 2);
        $discount = round($discount, 2);

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount_amount' => 'Discount cannot exceed the subtotal.',
            ]);
        }

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $taxTotal,
            'grand_total' => round($subtotal - $discount + $taxTotal, 2),
        ];
    }

    private function replaceItems(
        PurchaseOrder $order,
        PurchaseRequest $request,
        array $items,
    ): void {
        $order->items()->delete();

        $requestItems = $request->items()
            ->with('measurementUnit')
            ->get()
            ->keyBy('id');

        foreach ($items as $data) {
            /** @var PurchaseRequestItem $requestItem */
            $requestItem = $requestItems->get((int) $data['purchase_request_item_id']);

            $quantity = (float) $data['quantity'];
            $unitPrice = (float) $data['unit_price'];
            $taxRate = (float) ($data['tax_rate'] ?? 0);

            $lineSubtotal = round($quantity * $unitPrice, 2);
            $lineTax = round($lineSubtotal * ($taxRate / 100), 2);

            $order->items()->create([
                'purchase_request_item_id' => $requestItem->id,
                'inventory_item_id' => $requestItem->inventory_item_id,
                'measurement_unit_id' => $requestItem->measurement_unit_id,
                'item_name' => $requestItem->item_name,
                'unit_name' => $requestItem->unit_name,
                'quantity' => $quantity,
                'quantity_received' => 0,
                'unit_price' => $unitPrice,
                'tax_rate' => $taxRate,
                'line_subtotal' => $lineSubtotal,
                'line_tax' => $lineTax,
                'line_total' => round($lineSubtotal + $lineTax, 2),
                'notes' => $data['notes'] ?? null,
            ]);
        }
    }
}
