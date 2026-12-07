<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\StockReturn;
use App\Models\Store;
use App\Models\User;
use App\Services\DistributionService;
use App\Services\StockMovementService;
use App\Services\StockReturnService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockReturnServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeIssuedDistribution(string $issuedQuantity = '10.000'): array
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $store = Store::query()->create([
            'code' => 'RETURN-STORE',
            'name' => 'Return Test Store',
            'status' => 'active',
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'RETURN-CAT',
            'name' => 'Return Category',
            'is_active' => true,
        ]);

        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'RETURN-ITEM',
            'name' => 'Return Test Item',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'consumable',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        $movementService = app(StockMovementService::class);

        $movementService->handle([
            'inventory_item_id' => $item->id,
            'movement_type' => StockMovementService::RECEIVE,
            'quantity' => '30.000',
            'to_store_id' => $store->id,
        ]);

        $distribution = app(DistributionService::class)->createDraft(
            $user,
            [
                'recipient_type' => 'other',
                'recipient_name' => 'Return Test Recipient',
                'store_id' => $store->id,
                'purpose' => 'Return service test',
                'items' => [
                    [
                        'inventory_item_id' => $item->id,
                        'quantity' => $issuedQuantity,
                    ],
                ],
            ],
        );

        $distribution = app(DistributionService::class)->issue(
            $distribution,
            $user,
        );

        return [
            'user' => $user,
            'store' => $store,
            'item' => $item,
            'distribution' => $distribution,
            'distributionItem' => $distribution->items->first(),
        ];
    }

    public function test_good_return_adds_quantity_back_to_usable_stock(): void
    {
        $data = $this->makeIssuedDistribution();

        $return = app(StockReturnService::class)->record(
            $data['distribution'],
            $data['user'],
            [
                'items' => [
                    [
                        'distribution_item_id' => $data['distributionItem']->id,
                        'quantity' => '2.500',
                        'condition' => 'good',
                    ],
                ],
            ],
        );

        $this->assertSame($data['distribution']->id, $return->distribution_id);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['store']->id,
            'quantity_on_hand' => '22.500',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'return_in',
            'quantity' => '2.500',
            'reference_type' => 'stock_return_item',
        ]);

        $this->assertDatabaseHas('stock_return_items', [
            'stock_return_id' => $return->id,
            'distribution_item_id' => $data['distributionItem']->id,
            'quantity' => '2.500',
            'condition' => 'good',
        ]);
    }

    public function test_damaged_return_is_recorded_without_increasing_usable_stock(): void
    {
        $data = $this->makeIssuedDistribution();

        $return = app(StockReturnService::class)->record(
            $data['distribution'],
            $data['user'],
            [
                'items' => [
                    [
                        'distribution_item_id' => $data['distributionItem']->id,
                        'quantity' => '3.000',
                        'condition' => 'damaged',
                        'notes' => 'Damaged during use',
                    ],
                ],
            ],
        );

        $this->assertDatabaseHas('stock_return_items', [
            'stock_return_id' => $return->id,
            'condition' => 'damaged',
            'quantity' => '3.000',
        ]);

        // Initial 30 minus issued 10 = 20. Damaged return adds nothing.
        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['store']->id,
            'quantity_on_hand' => '20.000',
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'movement_type' => 'return_in',
            'reference_type' => 'stock_return_item',
        ]);
    }

    public function test_multiple_partial_returns_are_supported(): void
    {
        $data = $this->makeIssuedDistribution();

        $service = app(StockReturnService::class);

        $firstReturn = $service->record(
            $data['distribution'],
            $data['user'],
            [
                'items' => [
                    [
                        'distribution_item_id' => $data['distributionItem']->id,
                        'quantity' => '2.000',
                        'condition' => 'good',
                    ],
                ],
            ],
        );

        $secondReturn = $service->record(
            $data['distribution'],
            $data['user'],
            [
                'items' => [
                    [
                        'distribution_item_id' => $data['distributionItem']->id,
                        'quantity' => '3.000',
                        'condition' => 'damaged',
                    ],
                ],
            ],
        );

        $this->assertNotSame($firstReturn->id, $secondReturn->id);
        $this->assertDatabaseCount('stock_returns', 2);
        $this->assertDatabaseCount('stock_return_items', 2);

        // Only the good quantity (2) returns to usable stock.
        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['store']->id,
            'quantity_on_hand' => '22.000',
        ]);

        $this->assertEquals(
            '5.000',
            number_format(
                (float) \App\Models\StockReturnItem::query()
                    ->where('distribution_item_id', $data['distributionItem']->id)
                    ->sum('quantity'),
                3,
                '.',
                '',
            ),
        );
    }

    public function test_return_quantity_cannot_exceed_issued_quantity(): void
    {
        $data = $this->makeIssuedDistribution('10.000');

        $service = app(StockReturnService::class);

        $service->record(
            $data['distribution'],
            $data['user'],
            [
                'items' => [
                    [
                        'distribution_item_id' => $data['distributionItem']->id,
                        'quantity' => '6.000',
                        'condition' => 'good',
                    ],
                ],
            ],
        );

        try {
            $service->record(
                $data['distribution'],
                $data['user'],
                [
                    'items' => [
                        [
                            'distribution_item_id' => $data['distributionItem']->id,
                            'quantity' => '5.000',
                            'condition' => 'damaged',
                        ],
                    ],
                ],
            );

            $this->fail('Returning more than the issued quantity must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        // The failed second return must be rolled back completely.
        $this->assertDatabaseCount('stock_returns', 1);
        $this->assertDatabaseCount('stock_return_items', 1);

        // Only the first good return adds stock: 30 - 10 + 6 = 26.
        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['store']->id,
            'quantity_on_hand' => '26.000',
        ]);
    }

    public function test_return_is_rejected_for_a_draft_distribution(): void
    {
        $data = $this->makeIssuedDistribution();

        $data['distribution']->update(['status' => 'draft']);

        try {
            app(StockReturnService::class)->record(
                $data['distribution'],
                $data['user'],
                [
                    'items' => [
                        [
                            'distribution_item_id' => $data['distributionItem']->id,
                            'quantity' => '1.000',
                            'condition' => 'good',
                        ],
                    ],
                ],
            );

            $this->fail('A draft distribution cannot receive returns.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('distribution', $exception->errors());
        }

        $this->assertDatabaseCount('stock_returns', 0);
    }

    public function test_distribution_and_return_audit_events_belong_to_resource_management(): void
    {
        $this->assertSame(
            'Resource Management',
            AuditEvent::resolveModule('distribution.returned'),
        );

        $this->assertSame(
            'Resource Management',
            AuditEvent::resolveModule('stock.movement.issue'),
        );

        $this->assertSame(
            'Resource Management',
            AuditEvent::resolveModule('stock_return.recorded'),
        );
    }
}
