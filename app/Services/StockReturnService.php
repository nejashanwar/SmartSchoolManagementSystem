<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\StockReturn;
use App\Models\StockReturnItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockReturnService
{
    public const CONDITION_GOOD = 'good';
    public const CONDITION_DAMAGED = 'damaged';

    public function __construct(
        private readonly CodeGenerator $codeGenerator,
        private readonly StockMovementService $stockMovementService,
    ) {}

    public function record(
        Distribution $distribution,
        User $actor,
        array $data,
    ): StockReturn {
        if ((int) auth()->id() !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'received_by' => 'The authenticated user must match the receiving user.',
            ]);
        }

        $validated = Validator::make($data, [
            'returned_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.distribution_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:distribution_items,id',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:99999999999.999',
            ],
            'items.*.condition' => [
                'required',
                'string',
                Rule::in([
                    self::CONDITION_GOOD,
                    self::CONDITION_DAMAGED,
                ]),
            ],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ])->validate();

        return DB::transaction(function () use (
            $distribution,
            $actor,
            $validated,
        ): StockReturn {
            $record = Distribution::query()
                ->lockForUpdate()
                ->findOrFail($distribution->id);

            if ($record->status !== 'issued') {
                throw ValidationException::withMessages([
                    'distribution' => 'Items can only be returned from an issued distribution.',
                ]);
            }

            $lines = collect($validated['items'])
                ->sortBy('distribution_item_id')
                ->values();

            $distributionItems = DistributionItem::query()
                ->where('distribution_id', $record->id)
                ->whereIn(
                    'id',
                    $lines->pluck('distribution_item_id')->all(),
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($distributionItems->count() !== $lines->count()) {
                throw ValidationException::withMessages([
                    'items' => 'One or more selected items do not belong to this distribution.',
                ]);
            }

            /*
             * Validate every return line before creating the return record
             * or applying any stock movement.
             */
            foreach ($lines as $index => $line) {
                $distributionItem = $distributionItems->get(
                    (int) $line['distribution_item_id'],
                );

                $issuedMilli = $this->toMilliunits(
                    $distributionItem->quantity,
                );

                $previouslyReturnedMilli = $this->toMilliunits(
                    StockReturnItem::query()
                        ->where('distribution_item_id', $distributionItem->id)
                        ->sum('quantity'),
                );

                $currentReturnMilli = $this->toMilliunits(
                    $line['quantity'],
                );

                if (
                    $previouslyReturnedMilli + $currentReturnMilli
                    > $issuedMilli
                ) {
                    $remainingMilli = max(
                        0,
                        $issuedMilli - $previouslyReturnedMilli,
                    );

                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => sprintf(
                            '%s: return quantity exceeds the remaining issued quantity. Remaining: %s.',
                            $distributionItem->item_name,
                            $this->formatMilliunits($remainingMilli),
                        ),
                    ]);
                }
            }

            $returnedAt = $validated['returned_at'] ?? now();

            $stockReturn = StockReturn::query()->create([
                'return_number' => $this->codeGenerator->generate(
                    new StockReturn,
                    'return_number',
                    'RTN',
                ),
                'distribution_id' => $record->id,
                'returned_at' => $returnedAt,
                'received_by' => $actor->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $distributionItem = $distributionItems->get(
                    (int) $line['distribution_item_id'],
                );

                $returnItem = StockReturnItem::query()->create([
                    'stock_return_id' => $stockReturn->id,
                    'distribution_item_id' => $distributionItem->id,
                    'quantity' => $line['quantity'],
                    'condition' => $line['condition'],
                    'notes' => $line['notes'] ?? null,
                ]);

                if ($line['condition'] === self::CONDITION_GOOD) {
                    $this->stockMovementService->handle([
                        'inventory_item_id' => $distributionItem->inventory_item_id,
                        'movement_type' => StockMovementService::RETURN_IN,
                        'quantity' => $line['quantity'],
                        'unit_cost' => $distributionItem->unit_cost,
                        'to_store_id' => $record->store_id,
                        'occurred_at' => $returnedAt,
                        'reference_type' => 'stock_return_item',
                        'reference_id' => $returnItem->id,
                        'notes' => 'Good item returned from distribution '
                            .$record->distribution_number,
                    ]);
                }
            }

            AuditEvent::record(
                'distribution.returned',
                $stockReturn,
                [
                    'return_number' => $stockReturn->return_number,
                    'distribution_number' => $record->distribution_number,
                    'distribution_id' => $record->id,
                    'line_count' => $lines->count(),
                    'good_quantity' => $lines
                        ->where('condition', self::CONDITION_GOOD)
                        ->sum(fn (array $line): float => (float) $line['quantity']),
                    'damaged_quantity' => $lines
                        ->where('condition', self::CONDITION_DAMAGED)
                        ->sum(fn (array $line): float => (float) $line['quantity']),
                ],
                causer: $actor,
            );

            return $stockReturn->load([
                'distribution',
                'receiver',
                'items.distributionItem.inventoryItem',
            ]);
        }, attempts: 5);
    }

    private function toMilliunits(string|int|float $quantity): int
    {
        return (int) round(((float) $quantity) * 1000);
    }

    private function formatMilliunits(int $quantity): string
    {
        return number_format($quantity / 1000, 3, '.', '');
    }
}
