<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AuditEvent;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GoodsReceiptService
{
    public function __construct(
        private readonly StockMovementService $stockMovementService,
        private readonly GoodsReceiptFinanceIntegrationService $financeIntegrationService,
    ) {}

    public function createDraft(User $actor, array $data): GoodsReceipt
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): GoodsReceipt {
            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($validated['purchase_order_id']);

            $this->ensureReceivableOrder($order);

            $store = Store::query()
                ->whereKey($validated['store_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $store) {
                throw ValidationException::withMessages([
                    'store_id' => 'Please select an active store.',
                ]);
            }

            $this->validateOrderItems($order, $validated['items']);

            $receipt = GoodsReceipt::query()->create([
                'purchase_order_id' => $order->id,
                'supplier_id' => $order->supplier_id,
                'store_id' => $store->id,
                'receipt_date' => $validated['receipt_date'],
                'delivery_note_number' => $validated['delivery_note_number'] ?? null,
                'inspection_status' => $validated['inspection_status'] ?? GoodsReceipt::INSPECTION_PENDING,
                'inspection_notes' => $validated['inspection_notes'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => GoodsReceipt::STATUS_DRAFT,
                'created_by' => $actor->id,
                'received_by' => $validated['received_by'] ?? $actor->id,
            ]);

            $this->replaceItems($receipt, $order, $validated['items']);

            AuditEvent::record(
                'procurement.goods_receipt.created',
                $receipt,
                [
                    'receipt_number' => $receipt->receipt_number,
                    'purchase_order_id' => $order->id,
                    'store_id' => $store->id,
                    'item_count' => count($validated['items']),
                ],
                causer: $actor,
            );

            return $receipt->load([
                'purchaseOrder',
                'supplier',
                'store',
                'creator',
                'receiver',
                'items.purchaseOrderItem',
                'items.inventoryItem',
            ]);
        }, attempts: 5);
    }

    public function updateDraft(
        GoodsReceipt $goodsReceipt,
        User $actor,
        array $data,
    ): GoodsReceipt {
        $validated = $this->validateData($data);

        return DB::transaction(function () use (
            $goodsReceipt,
            $actor,
            $validated,
        ): GoodsReceipt {
            $receipt = GoodsReceipt::query()
                ->lockForUpdate()
                ->findOrFail($goodsReceipt->id);

            $this->ensureEditableDraft($receipt, $actor);

            if ((int) $validated['purchase_order_id'] !== (int) $receipt->purchase_order_id) {
                throw ValidationException::withMessages([
                    'purchase_order_id' => 'The Purchase Order of this receipt cannot be changed.',
                ]);
            }

            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($receipt->purchase_order_id);

            $this->ensureReceivableOrder($order);

            $store = Store::query()
                ->whereKey($validated['store_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $store) {
                throw ValidationException::withMessages([
                    'store_id' => 'Please select an active store.',
                ]);
            }

            $this->validateOrderItems($order, $validated['items'], (int) $receipt->id);

            $receipt->update([
                'store_id' => $store->id,
                'receipt_date' => $validated['receipt_date'],
                'delivery_note_number' => $validated['delivery_note_number'] ?? null,
                'inspection_status' => $validated['inspection_status'] ?? GoodsReceipt::INSPECTION_PENDING,
                'inspection_notes' => $validated['inspection_notes'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'received_by' => $validated['received_by'] ?? $actor->id,
            ]);

            $receipt->items()->delete();

            $this->replaceItems($receipt, $order, $validated['items']);

            AuditEvent::record(
                'procurement.goods_receipt.updated',
                $receipt,
                [
                    'receipt_number' => $receipt->receipt_number,
                    'store_id' => $store->id,
                    'item_count' => count($validated['items']),
                ],
                causer: $actor,
            );

            return $receipt->fresh([
                'purchaseOrder',
                'supplier',
                'store',
                'creator',
                'receiver',
                'items.purchaseOrderItem',
                'items.inventoryItem',
            ]);
        }, attempts: 5);
    }

    public function confirmReceived(
        GoodsReceipt $goodsReceipt,
        User $actor,
    ): GoodsReceipt {
        return DB::transaction(function () use ($goodsReceipt, $actor): GoodsReceipt {
            $receipt = GoodsReceipt::query()
                ->lockForUpdate()
                ->findOrFail($goodsReceipt->id);

            if ($receipt->status !== GoodsReceipt::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft goods receipts can be confirmed. This receipt may already have been confirmed.',
                ]);
            }

            if (! in_array($receipt->inspection_status, [
                GoodsReceipt::INSPECTION_PASSED,
                GoodsReceipt::INSPECTION_PARTIAL,
            ], true)) {
                throw ValidationException::withMessages([
                    'inspection_status' => 'This goods receipt cannot be confirmed until inspection is completed. Select Passed or Partially Accepted.',
                ]);
            }

            if ((int) auth()->id() !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'confirmed_by' => 'The authenticated user must match the confirming user.',
                ]);
            }

            $order = PurchaseOrder::query()
                ->lockForUpdate()
                ->findOrFail($receipt->purchase_order_id);

            $this->ensureReceivableOrder($order);

            $store = Store::query()
                ->whereKey($receipt->store_id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (! $store) {
                throw ValidationException::withMessages([
                    'store_id' => 'The selected store is inactive or unavailable.',
                ]);
            }

            if ((int) $receipt->supplier_id !== (int) $order->supplier_id) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'The receipt supplier does not match the Purchase Order supplier.',
                ]);
            }

            $receiptItems = $receipt->items()
                ->orderBy('purchase_order_item_id')
                ->get();

            if ($receiptItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'A goods receipt must contain at least one item.',
                ]);
            }

            $orderItems = $order->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Validate every line before making any stock or PO changes.
            foreach ($receiptItems as $line) {
                $orderItem = $orderItems->get($line->purchase_order_item_id);

                if (! $orderItem) {
                    throw ValidationException::withMessages([
                        'items' => "Receipt item {$line->item_name} does not belong to this Purchase Order.",
                    ]);
                }

                $received = $this->toMilliunits($line->received_quantity);
                $damaged = $this->toMilliunits($line->damaged_quantity);
                $ordered = $this->toMilliunits($orderItem->quantity);
                $previouslyReceived = $this->toMilliunits($orderItem->quantity_received);

                if ($received <= 0 || $damaged < 0 || $damaged > $received) {
                    throw ValidationException::withMessages([
                        'items' => "Invalid received or damaged quantity for {$line->item_name}.",
                    ]);
                }

                if ($previouslyReceived + $received > $ordered) {
                    throw ValidationException::withMessages([
                        'items' => "Received quantity exceeds the remaining Purchase Order quantity for {$line->item_name}.",
                    ]);
                }

                $goodQuantity = $received - $damaged;

                if ($goodQuantity > 0) {
                    if ($line->inventory_item_id === null) {
                        throw ValidationException::withMessages([
                            'items' => "The accepted quantity of {$line->item_name} has no inventory item mapping. Configure its inventory and accounting treatment before confirming this receipt.",
                        ]);
                    }

                    $inventoryItem = InventoryItem::query()
                        ->whereKey($line->inventory_item_id)
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->first();

                    if (! $inventoryItem) {
                        throw ValidationException::withMessages([
                            'items' => "Inventory item {$line->item_name} is inactive or unavailable.",
                        ]);
                    }

                    if (! in_array($inventoryItem->item_type, ['consumable', 'non_consumable'], true)) {
                        throw ValidationException::withMessages([
                            'items' => "The item {$line->item_name} has an unsupported inventory item type.",
                        ]);
                    }

                    if (
                        $inventoryItem->item_type === 'non_consumable'
                        && ($goodQuantity % 1000) !== 0
                    ) {
                        throw ValidationException::withMessages([
                            'items' => "The accepted quantity of fixed asset {$line->item_name} must be a whole number because each unit receives its own asset tag.",
                        ]);
                    }
                }
            }

            // All receipt lines passed validation; now apply stock and PO changes.
            foreach ($receiptItems as $line) {
                $orderItem = $orderItems->get($line->purchase_order_item_id);

                if (! $orderItem) {
                    throw ValidationException::withMessages([
                        'items' => "Receipt item {$line->item_name} does not belong to this Purchase Order.",
                    ]);
                }

                $received = $this->toMilliunits($line->received_quantity);
                $damaged = $this->toMilliunits($line->damaged_quantity);
                $ordered = $this->toMilliunits($orderItem->quantity);
                $previouslyReceived = $this->toMilliunits($orderItem->quantity_received);

                if ($received <= 0 || $damaged < 0 || $damaged > $received) {
                    throw ValidationException::withMessages([
                        'items' => "Invalid received or damaged quantity for {$line->item_name}.",
                    ]);
                }

                if ($previouslyReceived + $received > $ordered) {
                    $remaining = max(0, $ordered - $previouslyReceived);

                    throw ValidationException::withMessages([
                        'items' => sprintf(
                            '%s: received quantity exceeds the remaining Purchase Order quantity. Remaining: %s.',
                            $line->item_name,
                            $this->formatMilliunits($remaining),
                        ),
                    ]);
                }

                $goodQuantity = $received - $damaged;

                if ($line->inventory_item_id !== null) {
                    $inventoryItem = InventoryItem::query()
                        ->whereKey($line->inventory_item_id)
                        ->where('is_active', true)
                        ->first();

                    if (! $inventoryItem) {
                        throw ValidationException::withMessages([
                            'items' => "Inventory item {$line->item_name} is inactive or unavailable.",
                        ]);
                    }

                    if ($goodQuantity > 0) {
                        if ($inventoryItem->item_type === 'consumable') {
                            $this->stockMovementService->handle([
                                'inventory_item_id' => $inventoryItem->id,
                                'movement_type' => StockMovementService::RECEIVE,
                                'quantity' => $this->formatMilliunits($goodQuantity),
                                'unit_cost' => $line->unit_cost,
                                'to_store_id' => $store->id,
                                'occurred_at' => $receipt->receipt_date->toDateString(),
                                'reference_type' => $receipt->getMorphClass(),
                                'reference_id' => $receipt->id,
                                'notes' => "Goods Receipt {$receipt->receipt_number}",
                            ]);
                        } elseif ($inventoryItem->item_type === 'non_consumable') {
                            $assetQuantity = intdiv($goodQuantity, 1000);

                            for ($unit = 0; $unit < $assetQuantity; $unit++) {
                                Asset::query()->create([
                                    'inventory_item_id' => $inventoryItem->id,
                                    'store_id' => $store->id,
                                    'purchase_date' => $receipt->receipt_date->toDateString(),
                                    'purchase_cost' => $line->unit_cost,
                                    'status' => Asset::STATUS_AVAILABLE,
                                    'condition' => Asset::CONDITION_NEW,
                                    'notes' => "Received through Goods Receipt {$receipt->receipt_number}",
                                    'created_by' => $actor->id,
                                ]);
                            }
                        } else {
                            throw ValidationException::withMessages([
                                'items' => "The item {$line->item_name} has an unsupported inventory item type.",
                            ]);
                        }
                    }
                }

                // PO quantity counts all physically received goods, including damaged goods.
                $orderItem->update([
                    'quantity_received' => $this->formatMilliunits(
                        $previouslyReceived + $received,
                    ),
                ]);
            }

            $allOrderItems = $order->items()->get();

            $allFullyReceived = $allOrderItems->isNotEmpty()
                && $allOrderItems->every(
                    fn (PurchaseOrderItem $item): bool =>
                        $this->toMilliunits($item->quantity_received)
                        >= $this->toMilliunits($item->quantity),
                );

            $anyReceived = $allOrderItems->contains(
                fn (PurchaseOrderItem $item): bool =>
                    $this->toMilliunits($item->quantity_received) > 0,
            );

            $order->update([
                'status' => $allFullyReceived
                    ? PurchaseOrder::STATUS_RECEIVED
                    : ($anyReceived
                        ? PurchaseOrder::STATUS_PARTIALLY_RECEIVED
                        : PurchaseOrder::STATUS_ORDERED),
            ]);

            // Create the Finance journal inside this same transaction.
            // If accounting fails, stock and Purchase Order changes roll back too.
            $this->financeIntegrationService->recordConfirmedReceipt(
                $receipt,
                $actor,
                $receiptItems->load('inventoryItem'),
            );

            $receipt->update([
                'status' => GoodsReceipt::STATUS_RECEIVED,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'procurement.goods_receipt.confirmed',
                $receipt,
                [
                    'receipt_number' => $receipt->receipt_number,
                    'purchase_order_id' => $order->id,
                    'store_id' => $store->id,
                    'received_quantity' => $receiptItems->sum('received_quantity'),
                    'damaged_quantity' => $receiptItems->sum('damaged_quantity'),
                ],
                causer: $actor,
            );

            return $receipt->fresh([
                'purchaseOrder',
                'supplier',
                'store',
                'creator',
                'receiver',
                'confirmer',
                'items.purchaseOrderItem',
                'items.inventoryItem',
            ]);
        }, attempts: 5);
    }

    public function deleteDraft(
        GoodsReceipt $goodsReceipt,
        User $actor,
    ): void {
        DB::transaction(function () use ($goodsReceipt, $actor): void {
            $receipt = GoodsReceipt::query()
                ->lockForUpdate()
                ->findOrFail($goodsReceipt->id);

            $this->ensureEditableDraft($receipt, $actor);

            $receiptNumber = $receipt->receipt_number;
            $receipt->delete();

            AuditEvent::record(
                'procurement.goods_receipt.deleted',
                null,
                ['receipt_number' => $receiptNumber],
                causer: $actor,
            );
        }, attempts: 5);
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'purchase_order_id' => [
                'required',
                'integer',
                'exists:purchase_orders,id',
            ],
            'store_id' => [
                'required',
                'integer',
                'exists:stores,id',
            ],
            'receipt_date' => ['required', 'date'],
            'delivery_note_number' => ['nullable', 'string', 'max:100'],
            'inspection_status' => [
                'nullable',
                'string',
                Rule::in([
                    GoodsReceipt::INSPECTION_PENDING,
                    GoodsReceipt::INSPECTION_PASSED,
                    GoodsReceipt::INSPECTION_PARTIAL,
                    GoodsReceipt::INSPECTION_REJECTED,
                ]),
            ],
            'inspection_notes' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'received_by' => ['nullable', 'integer', 'exists:users,id'],

            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.purchase_order_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:purchase_order_items,id',
            ],
            'items.*.received_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:99999999999.999',
            ],
            'items.*.damaged_quantity' => [
                'nullable',
                'numeric',
                'gte:0',
                'decimal:0,3',
                'max:99999999999.999',
            ],
            'items.*.notes' => ['nullable', 'string', 'max:5000'],
        ])->after(function ($validator) use ($data): void {
            $totalGood = 0;
            $totalDamaged = 0;

            foreach (($data['items'] ?? []) as $index => $item) {
                $received = $this->toMilliunits($item['received_quantity'] ?? 0);
                $damaged = $this->toMilliunits($item['damaged_quantity'] ?? 0);

                if ($damaged > $received) {
                    $validator->errors()->add(
                        "items.{$index}.damaged_quantity",
                        'Damaged quantity cannot exceed received quantity.',
                    );
                }

                $totalDamaged += $damaged;
                $totalGood += max(0, $received - $damaged);
            }

            $inspectionStatus = $data['inspection_status']
                ?? GoodsReceipt::INSPECTION_PENDING;

            if (
                $inspectionStatus === GoodsReceipt::INSPECTION_PASSED
                && $totalDamaged > 0
            ) {
                $validator->errors()->add(
                    'inspection_status',
                    'A passed inspection cannot contain damaged goods. Use Partial when some goods are damaged.',
                );
            }

            if (
                $inspectionStatus === GoodsReceipt::INSPECTION_PARTIAL
                && ($totalDamaged === 0 || $totalGood === 0)
            ) {
                $validator->errors()->add(
                    'inspection_status',
                    'A partial inspection must contain both accepted goods and damaged goods.',
                );
            }
        })->validate();
    }

    private function ensureReceivableOrder(PurchaseOrder $order): void
    {
        if (! in_array($order->status, [
            PurchaseOrder::STATUS_ORDERED,
            PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
        ], true)) {
            throw ValidationException::withMessages([
                'purchase_order_id' => 'Goods can only be received against an ordered or partially received Purchase Order.',
            ]);
        }
    }

    private function ensureEditableDraft(
        GoodsReceipt $receipt,
        User $actor,
    ): void {
        if ($receipt->status !== GoodsReceipt::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => 'Only draft goods receipts can be edited or deleted.',
            ]);
        }

        if ((int) $receipt->created_by !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'goods_receipt' => 'Only the user who created this draft can edit or delete it.',
            ]);
        }
    }

    private function validateOrderItems(
        PurchaseOrder $order,
        array $items,
        ?int $excludeReceiptId = null,
    ): void {
        $orderItems = $order->items()
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $index => $data) {
            $orderItem = $orderItems->get((int) $data['purchase_order_item_id']);

            if (! $orderItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_order_item_id" =>
                        'This item does not belong to the selected Purchase Order.',
                ]);
            }

            $received = $this->toMilliunits($data['received_quantity']);
            $damaged = $this->toMilliunits($data['damaged_quantity'] ?? 0);
            $ordered = $this->toMilliunits($orderItem->quantity);
            $previouslyReceived = $this->toMilliunits($orderItem->quantity_received);

            // Reserve quantities already entered in other draft receipts.
            $draftReserved = DB::table('goods_receipt_items as gri')
                ->join('goods_receipts as gr', 'gr.id', '=', 'gri.goods_receipt_id')
                ->where('gr.purchase_order_id', $order->id)
                ->where('gr.status', GoodsReceipt::STATUS_DRAFT)
                ->where('gri.purchase_order_item_id', $orderItem->id)
                ->when(
                    $excludeReceiptId !== null,
                    fn ($query) => $query->where('gr.id', '!=', $excludeReceiptId),
                )
                ->sum('gri.received_quantity');

            $reserved = $this->toMilliunits($draftReserved);
            $remaining = max(0, $ordered - $previouslyReceived - $reserved);

            if ($damaged > $received) {
                throw ValidationException::withMessages([
                    "items.{$index}.damaged_quantity" =>
                        'Damaged quantity cannot exceed received quantity.',
                ]);
            }

            if ($received > $remaining) {
                throw ValidationException::withMessages([
                    "items.{$index}.received_quantity" => sprintf(
                        'Received quantity exceeds the available quantity after confirmed and other draft receipts. Remaining: %s.',
                        $this->formatMilliunits($remaining),
                    ),
                ]);
            }

            if ((float) $orderItem->unit_price <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_order_item_id" =>
                        'This Purchase Order item has no valid unit price. Correct the Purchase Order before receiving goods.',
                ]);
            }

            if ($orderItem->inventory_item_id !== null) {
                $active = InventoryItem::query()
                    ->whereKey($orderItem->inventory_item_id)
                    ->where('is_active', true)
                    ->exists();

                if (! $active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.purchase_order_item_id" =>
                            'This inventory item is inactive.',
                    ]);
                }
            }
        }
    }

    private function replaceItems(
        GoodsReceipt $receipt,
        PurchaseOrder $order,
        array $items,
    ): void {
        $orderItems = $order->items()
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($items as $index => $data) {
            $orderItem = $orderItems->get((int) $data['purchase_order_item_id']);

            if (! $orderItem) {
                throw ValidationException::withMessages([
                    "items.{$index}.purchase_order_item_id" =>
                        'This item does not belong to the selected Purchase Order.',
                ]);
            }

            $received = $this->toMilliunits($data['received_quantity']);
            $damaged = $this->toMilliunits($data['damaged_quantity'] ?? 0);

            $condition = match (true) {
                $damaged === 0 => GoodsReceiptItem::CONDITION_GOOD,
                $damaged === $received => GoodsReceiptItem::CONDITION_DAMAGED,
                default => GoodsReceiptItem::CONDITION_PARTIAL,
            };

            GoodsReceiptItem::query()->create([
                'goods_receipt_id' => $receipt->id,
                'purchase_order_item_id' => $orderItem->id,
                'inventory_item_id' => $orderItem->inventory_item_id,
                'item_name' => $orderItem->item_name,
                'unit_name' => $orderItem->unit_name,
                'ordered_quantity' => $orderItem->quantity,
                'previously_received_quantity' => $orderItem->quantity_received,
                'received_quantity' => $this->formatMilliunits($received),
                'damaged_quantity' => $this->formatMilliunits($damaged),
                'unit_cost' => $orderItem->unit_price,
                'condition' => $condition,
                'notes' => $data['notes'] ?? null,
            ]);
        }
    }

    private function toMilliunits(string|int|float $quantity): int
    {
        return (int) round((float) $quantity * 1000);
    }

    private function formatMilliunits(int $quantity): string
    {
        return number_format($quantity / 1000, 3, '.', '');
    }
}
