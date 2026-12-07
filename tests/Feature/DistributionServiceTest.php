<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\Store;
use App\Models\User;
use App\Services\DistributionService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DistributionServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeInventory(): array
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $store = Store::query()->create([
            'code' => 'DIST-STORE',
            'name' => 'Distribution Store',
            'status' => 'active',
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'DIST-CAT',
            'name' => 'Distribution Category',
            'is_active' => true,
        ]);

        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'DIST-ITEM',
            'name' => 'Distribution Test Item',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'consumable',
            'reorder_level' => '5.000',
            'is_active' => true,
        ]);

        return compact('user', 'store', 'item');
    }

    private function receiveStock(array $data, string $quantity = '20.000'): void
    {
        app(StockMovementService::class)->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => StockMovementService::RECEIVE,
            'quantity' => $quantity,
            'to_store_id' => $data['store']->id,
        ]);
    }

    private function createDraft(array $data, string $quantity = '7.000')
    {
        return app(DistributionService::class)->createDraft(
            $data['user'],
            [
                'recipient_type' => 'other',
                'recipient_name' => 'Test Recipient',
                'store_id' => $data['store']->id,
                'purpose' => 'Distribution service test',
                'items' => [
                    [
                        'inventory_item_id' => $data['item']->id,
                        'quantity' => $quantity,
                    ],
                ],
            ],
        );
    }

    public function test_distribution_issue_reduces_stock_and_records_issue(): void
    {
        $data = $this->makeInventory();
        $this->receiveStock($data);

        $distribution = $this->createDraft($data);

        $issued = app(DistributionService::class)->issue(
            $distribution,
            $data['user'],
        );

        $this->assertSame('issued', $issued->status);
        $this->assertNotNull($issued->issued_at);
        $this->assertSame($data['user']->id, $issued->issued_by);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['store']->id,
            'quantity_on_hand' => '13.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'issue',
            'quantity' => '7.000',
            'reference_type' => 'distribution_item',
            'reference_id' => $issued->items->first()->id,
        ]);
    }

    public function test_insufficient_stock_keeps_distribution_as_draft(): void
    {
        $data = $this->makeInventory();
        $this->receiveStock($data, '5.000');

        $distribution = $this->createDraft($data, '7.000');

        try {
            app(DistributionService::class)->issue(
                $distribution,
                $data['user'],
            );

            $this->fail('Distribution with insufficient stock must not be issued.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('distributions', [
            'id' => $distribution->id,
            'status' => 'draft',
            'issued_at' => null,
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['store']->id,
            'quantity_on_hand' => '5.000',
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'movement_type' => 'issue',
            'reference_type' => 'distribution_item',
            'reference_id' => $distribution->items->first()->id,
        ]);
    }

    public function test_cancelled_distribution_cannot_be_issued(): void
    {
        $data = $this->makeInventory();
        $this->receiveStock($data);

        $service = app(DistributionService::class);
        $distribution = $this->createDraft($data);

        $service->cancelDraft($distribution, $data['user']);

        try {
            $service->issue($distribution, $data['user']);
            $this->fail('A cancelled distribution must not be issued.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseHas('distributions', [
            'id' => $distribution->id,
            'status' => 'cancelled',
        ]);
    }


    public function test_blank_unit_cost_is_saved_as_null(): void
    {
        $data = $this->makeInventory();

        $distribution = app(DistributionService::class)->createDraft(
            $data['user'],
            [
                'recipient_type' => 'other',
                'recipient_name' => 'Test Recipient',
                'store_id' => $data['store']->id,
                'purpose' => 'Test blank unit cost',
                'items' => [[
                    'inventory_item_id' => $data['item']->id,
                    'quantity' => '2.000',
                    'unit_cost' => '',
                ]],
            ],
        );

        $this->assertDatabaseHas('distribution_items', [
            'distribution_id' => $distribution->id,
            'inventory_item_id' => $data['item']->id,
            'unit_cost' => null,
        ]);
    }

    public function test_numeric_unit_cost_is_saved_correctly(): void
    {
        $data = $this->makeInventory();

        $distribution = app(DistributionService::class)->createDraft(
            $data['user'],
            [
                'recipient_type' => 'other',
                'recipient_name' => 'Test Recipient',
                'store_id' => $data['store']->id,
                'purpose' => 'Test numeric unit cost',
                'items' => [[
                    'inventory_item_id' => $data['item']->id,
                    'quantity' => '2.000',
                    'unit_cost' => '12.50',
                ]],
            ],
        );

        $this->assertDatabaseHas('distribution_items', [
            'distribution_id' => $distribution->id,
            'inventory_item_id' => $data['item']->id,
            'unit_cost' => '12.50',
        ]);
    }

    public function test_teacher_recipient_requires_a_user_id(): void
    {
        $data = $this->makeInventory();

        try {
            app(DistributionService::class)->createDraft(
                $data['user'],
                [
                    'recipient_type' => 'teacher',
                    'store_id' => $data['store']->id,
                    'purpose' => 'Test required teacher recipient',
                    'items' => [[
                        'inventory_item_id' => $data['item']->id,
                        'quantity' => '1.000',
                    ]],
                ],
            );

            $this->fail('A teacher recipient must be selected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('recipient_user_id', $exception->errors());
        }
    }

}
