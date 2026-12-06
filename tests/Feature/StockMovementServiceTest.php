<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockMovementServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeInventory(): array
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $storeA = Store::query()->create([
            'code' => 'MAIN-001',
            'name' => 'Main Store',
            'status' => 'active',
        ]);

        $storeB = Store::query()->create([
            'code' => 'LIB-001',
            'name' => 'Library Store',
            'status' => 'active',
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'STAT-001',
            'name' => 'Stationery',
            'is_active' => true,
        ]);

        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'sku' => 'PEN-001',
            'name' => 'Blue Pen',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'consumable',
            'reorder_level' => '10.000',
            'is_active' => true,
        ]);

        return compact('user', 'storeA', 'storeB', 'item');
    }

    public function test_receive_adds_stock_and_records_audit_event(): void
    {
        $data = $this->makeInventory();

        $movement = app(StockMovementService::class)->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'receive',
            'quantity' => '100.000',
            'to_store_id' => $data['storeA']->id,
            'unit_cost' => '12.50',
        ]);

        $this->assertSame('receive', $movement->movement_type);
        $this->assertSame('100.000', $movement->quantity);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeA']->id,
            'quantity_on_hand' => '100.000',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'stock.movement.receive',
            'subject_type' => StockMovement::class,
            'subject_id' => $movement->id,
        ]);
    }

    public function test_issue_reduces_stock_and_rejects_insufficient_quantity(): void
    {
        $data = $this->makeInventory();
        $service = app(StockMovementService::class);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'receive',
            'quantity' => '20.000',
            'to_store_id' => $data['storeA']->id,
        ]);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'issue',
            'quantity' => '7.500',
            'from_store_id' => $data['storeA']->id,
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeA']->id,
            'quantity_on_hand' => '12.500',
        ]);

        try {
            $service->handle([
                'inventory_item_id' => $data['item']->id,
                'movement_type' => 'issue',
                'quantity' => '13.000',
                'from_store_id' => $data['storeA']->id,
            ]);

            $this->fail('An issue greater than available stock must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeA']->id,
            'quantity_on_hand' => '12.500',
        ]);
    }

    public function test_transfer_reduces_source_and_increases_destination(): void
    {
        $data = $this->makeInventory();
        $service = app(StockMovementService::class);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'receive',
            'quantity' => '80.000',
            'to_store_id' => $data['storeA']->id,
        ]);

        $transfer = $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'transfer',
            'quantity' => '25.250',
            'from_store_id' => $data['storeA']->id,
            'to_store_id' => $data['storeB']->id,
        ]);

        $this->assertSame($data['storeA']->id, $transfer->from_store_id);
        $this->assertSame($data['storeB']->id, $transfer->to_store_id);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeA']->id,
            'quantity_on_hand' => '54.750',
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeB']->id,
            'quantity_on_hand' => '25.250',
        ]);
    }

    public function test_adjustment_in_and_out_update_stock(): void
    {
        $data = $this->makeInventory();
        $service = app(StockMovementService::class);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'adjustment_in',
            'quantity' => '15.000',
            'to_store_id' => $data['storeA']->id,
            'notes' => 'Physical count correction',
        ]);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'adjustment_out',
            'quantity' => '2.000',
            'from_store_id' => $data['storeA']->id,
            'notes' => 'Damaged stock correction',
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeA']->id,
            'quantity_on_hand' => '13.000',
        ]);
    }

    public function test_rejects_invalid_store_directions_and_same_store_transfer(): void
    {
        $data = $this->makeInventory();
        $service = app(StockMovementService::class);

        try {
            $service->handle([
                'inventory_item_id' => $data['item']->id,
                'movement_type' => 'receive',
                'quantity' => '5.000',
            ]);

            $this->fail('Receive must require a destination warehouse.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('to_store_id', $exception->errors());
        }

        try {
            $service->handle([
                'inventory_item_id' => $data['item']->id,
                'movement_type' => 'transfer',
                'quantity' => '1.000',
                'from_store_id' => $data['storeA']->id,
                'to_store_id' => $data['storeA']->id,
            ]);

            $this->fail('Transfer to the same warehouse must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('to_store_id', $exception->errors());
        }

        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_return_in_and_return_out_use_the_correct_warehouse_direction(): void
    {
        $data = $this->makeInventory();
        $service = app(StockMovementService::class);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'receive',
            'quantity' => '10.000',
            'to_store_id' => $data['storeA']->id,
        ]);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'return_out',
            'quantity' => '3.000',
            'from_store_id' => $data['storeA']->id,
        ]);

        $service->handle([
            'inventory_item_id' => $data['item']->id,
            'movement_type' => 'return_in',
            'quantity' => '1.000',
            'to_store_id' => $data['storeB']->id,
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeA']->id,
            'quantity_on_hand' => '7.000',
        ]);

        $this->assertDatabaseHas('stock_balances', [
            'inventory_item_id' => $data['item']->id,
            'store_id' => $data['storeB']->id,
            'quantity_on_hand' => '1.000',
        ]);
    }
}
