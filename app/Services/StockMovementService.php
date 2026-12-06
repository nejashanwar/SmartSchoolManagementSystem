<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\InventoryItem;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Store;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    public const RECEIVE = 'receive';
    public const ISSUE = 'issue';
    public const TRANSFER = 'transfer';
    public const RETURN_IN = 'return_in';
    public const RETURN_OUT = 'return_out';
    public const ADJUSTMENT_IN = 'adjustment_in';
    public const ADJUSTMENT_OUT = 'adjustment_out';

    private const TYPES = [
        self::RECEIVE,
        self::ISSUE,
        self::TRANSFER,
        self::RETURN_IN,
        self::RETURN_OUT,
        self::ADJUSTMENT_IN,
        self::ADJUSTMENT_OUT,
    ];

    public function handle(array $data): StockMovement
    {
        $validated = Validator::make($data, [
            'inventory_item_id' => ['required', 'integer', 'exists:inventory_items,id'],
            'movement_type' => ['required', 'string', Rule::in(self::TYPES)],
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:99999999999.999'],
            'unit_cost' => ['nullable', 'numeric', 'gte:0', 'decimal:0,2', 'max:999999999999.99'],
            'from_store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'to_store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'occurred_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'reference_type' => ['nullable', 'string', 'max:100'],
            'reference_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        $type = $validated['movement_type'];
        $fromStoreId = $validated['from_store_id'] ?? null;
        $toStoreId = $validated['to_store_id'] ?? null;

        $this->validateStoreDirections($type, $fromStoreId, $toStoreId);

        $quantityMilli = $this->toMilliunits($validated['quantity']);

        return DB::transaction(function () use (
            $validated,
            $type,
            $fromStoreId,
            $toStoreId,
            $quantityMilli,
        ): StockMovement {
            // Lock the item first so concurrent movements for this item are serialized.
            $item = InventoryItem::query()
                ->lockForUpdate()
                ->findOrFail($validated['inventory_item_id']);

            if (! $item->is_active) {
                throw ValidationException::withMessages([
                    'inventory_item_id' => 'This inventory item is inactive.',
                ]);
            }

            // Lock involved warehouses in ascending ID order to reduce deadlock risk.
            $lockedStores = collect([$fromStoreId, $toStoreId])
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->isEmpty()
                ? collect()
                : Store::query()
                    ->whereIn('id', collect([$fromStoreId, $toStoreId])->filter()->unique())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

            $fromStore = $fromStoreId ? $lockedStores->get($fromStoreId) : null;
            $toStore = $toStoreId ? $lockedStores->get($toStoreId) : null;

            if (($fromStoreId && ! $fromStore) || ($toStoreId && ! $toStore)) {
                throw ValidationException::withMessages([
                    'store' => 'The selected warehouse could not be found.',
                ]);
            }

            foreach ([$fromStore, $toStore] as $store) {
                if ($store && $store->status !== 'active') {
                    throw ValidationException::withMessages([
                        'store' => 'Stock movements can only use active warehouses.',
                    ]);
                }
            }

            if ($type === self::TRANSFER && $fromStoreId === $toStoreId) {
                throw ValidationException::withMessages([
                    'to_store_id' => 'The source and destination warehouses must be different.',
                ]);
            }

            if ($fromStore) {
                $sourceBalance = $this->lockedBalance($item, $fromStore);

                $available = $this->toMilliunits($sourceBalance->quantity_on_hand);

                if ($available < $quantityMilli) {
                    $availableText = number_format($available / 1000, 3, '.', ',');
                    $requestedText = number_format($quantityMilli / 1000, 3, '.', ',');

                    throw ValidationException::withMessages([
                        'quantity' => "Insufficient stock in the selected warehouse. Available: {$availableText}; requested: {$requestedText}. Reduce the quantity or receive more stock first.",
                    ]);
                }

                $sourceBalance->update([
                    'quantity_on_hand' => $this->fromMilliunits($available - $quantityMilli),
                ]);
            }

            if ($toStore) {
                $destinationBalance = $this->lockedBalance($item, $toStore);

                $available = $this->toMilliunits($destinationBalance->quantity_on_hand);

                $destinationBalance->update([
                    'quantity_on_hand' => $this->fromMilliunits($available + $quantityMilli),
                ]);
            }

            $movement = StockMovement::query()->create([
                'inventory_item_id' => $item->id,
                'movement_type' => $type,
                'quantity' => $this->fromMilliunits($quantityMilli),
                'unit_cost' => $validated['unit_cost'] ?? null,
                'from_store_id' => $fromStoreId,
                'to_store_id' => $toStoreId,
                'reference_type' => $validated['reference_type'] ?? null,
                'reference_id' => $validated['reference_id'] ?? null,
                'performed_by' => auth()->id(),
                'occurred_at' => isset($validated['occurred_at'])
                    ? CarbonImmutable::parse($validated['occurred_at'])
                    : now(),
                'notes' => $validated['notes'] ?? null,
            ]);

            AuditEvent::record('stock.movement.'.$type, $movement, [
                'inventory_item_id' => $item->id,
                'sku' => $item->sku,
                'quantity' => $this->fromMilliunits($quantityMilli),
                'from_store_id' => $fromStoreId,
                'to_store_id' => $toStoreId,
                'movement_type' => $type,
            ]);

            return $movement->load(['item', 'fromStore', 'toStore', 'performer']);
        });
    }

    private function validateStoreDirections(
        string $type,
        ?int $fromStoreId,
        ?int $toStoreId,
    ): void {
        $requiresSource = in_array($type, [
            self::ISSUE,
            self::TRANSFER,
            self::RETURN_OUT,
            self::ADJUSTMENT_OUT,
        ], true);

        $requiresDestination = in_array($type, [
            self::RECEIVE,
            self::TRANSFER,
            self::RETURN_IN,
            self::ADJUSTMENT_IN,
        ], true);

        if ($requiresSource && ! $fromStoreId) {
            throw ValidationException::withMessages([
                'from_store_id' => 'A source warehouse is required for this movement.',
            ]);
        }

        if (! $requiresSource && $fromStoreId) {
            throw ValidationException::withMessages([
                'from_store_id' => 'A source warehouse is not allowed for this movement type.',
            ]);
        }

        if ($requiresDestination && ! $toStoreId) {
            throw ValidationException::withMessages([
                'to_store_id' => 'A destination warehouse is required for this movement.',
            ]);
        }

        if (! $requiresDestination && $toStoreId) {
            throw ValidationException::withMessages([
                'to_store_id' => 'A destination warehouse is not allowed for this movement type.',
            ]);
        }
    }

    private function lockedBalance(InventoryItem $item, Store $store): StockBalance
    {
        $balance = StockBalance::query()
            ->where('inventory_item_id', $item->id)
            ->where('store_id', $store->id)
            ->lockForUpdate()
            ->first();

        if ($balance) {
            return $balance;
        }

        return StockBalance::query()->create([
            'inventory_item_id' => $item->id,
            'store_id' => $store->id,
            'quantity_on_hand' => '0.000',
        ]);
    }

    private function toMilliunits(string|int|float $quantity): int
    {
        return (int) round(((float) $quantity) * 1000);
    }

    private function fromMilliunits(int $quantity): string
    {
        return number_format($quantity / 1000, 3, '.', '');
    }
}
