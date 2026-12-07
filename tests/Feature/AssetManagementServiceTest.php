<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\AssetDisposal;
use App\Models\AssetMaintenanceRecord;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use App\Models\Store;
use App\Models\User;
use App\Services\AssetManagementService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AssetManagementServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeUser(string $role): User
    {
        Role::findOrCreate($role, 'web');

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeStore(string $name): Store
    {
        return Store::query()->create([
            'name' => $name,
            'status' => 'active',
        ]);
    }

    private function makeAsset(?Store $store = null): Asset
    {
        $unit = MeasurementUnit::query()->create([
            'name' => 'Piece',
            'symbol' => 'pc',
            'is_active' => true,
        ]);

        $category = InventoryCategory::query()->create([
            'code' => 'AST-CAT-01',
            'name' => 'Asset Test Category',
            'is_active' => true,
        ]);

        $item = InventoryItem::query()->create([
            'name' => 'School Laptop',
            'inventory_category_id' => $category->id,
            'measurement_unit_id' => $unit->id,
            'item_type' => 'non_consumable',
            'reorder_level' => '0.000',
            'is_active' => true,
        ]);

        return Asset::query()->create([
            'inventory_item_id' => $item->id,
            'store_id' => $store?->id,
            'brand' => 'HP',
            'model' => 'ProBook',
            'status' => Asset::STATUS_AVAILABLE,
            'condition' => Asset::CONDITION_NEW,
        ]);
    }

    public function test_asset_tag_is_generated_automatically(): void
    {
        $asset = $this->makeAsset();

        $this->assertSame('AST-0001', $asset->asset_tag);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'asset_tag' => 'AST-0001',
        ]);
    }

    public function test_asset_can_be_assigned_to_teacher_and_returned(): void
    {
        $admin = $this->makeUser('ADMIN');
        $teacher = $this->makeUser('TEACHER');
        $asset = $this->makeAsset();

        $service = app(AssetManagementService::class);

        $assignment = $service->assign(
            $asset->id,
            $teacher,
            $admin,
            Asset::CONDITION_GOOD,
            'Laptop hojii barsiisotaa',
        );

        $this->assertSame('active', $assignment->status);
        $this->assertSame(Asset::STATUS_ASSIGNED, $asset->fresh()->status);

        $returned = $service->returnAssignment(
            $assignment->id,
            $admin,
            Asset::CONDITION_FAIR,
            'Laptop deebifame',
        );

        $this->assertSame('returned', $returned->status);
        $this->assertNotNull($returned->returned_at);
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
        $this->assertSame(Asset::CONDITION_FAIR, $asset->fresh()->condition);
    }

    public function test_asset_cannot_be_assigned_to_parent_or_student(): void
    {
        $admin = $this->makeUser('ADMIN');
        $parent = $this->makeUser('PARENT');
        $asset = $this->makeAsset();

        try {
            app(AssetManagementService::class)->assign(
                $asset->id,
                $parent,
                $admin,
            );

            $this->fail('A parent must not receive an asset assignment.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('assigned_to', $exception->errors());
        }

        $this->assertDatabaseCount('asset_assignments', 0);
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
    }

    public function test_asset_transfer_changes_asset_store_only_after_receiving(): void
    {
        $admin = $this->makeUser('ADMIN');
        $source = $this->makeStore('Main Store');
        $destination = $this->makeStore('Computer Room');
        $asset = $this->makeAsset($source);

        $service = app(AssetManagementService::class);

        $transfer = $service->requestTransfer(
            $asset->id,
            $destination,
            $admin,
            'Computer room keessatti fayyadamuuf',
        );

        $this->assertSame('pending', $transfer->status);
        $this->assertSame($source->id, $asset->fresh()->store_id);

        $received = $service->receiveTransfer($transfer->id, $admin);

        $this->assertSame('completed', $received->status);
        $this->assertSame($destination->id, $asset->fresh()->store_id);
    }

    public function test_asset_transfer_cannot_be_received_into_inactive_store(): void
    {
        $admin = $this->makeUser('ADMIN');
        $source = $this->makeStore('Main Store');
        $destination = $this->makeStore('Old Store');
        $asset = $this->makeAsset($source);

        $transfer = app(AssetManagementService::class)->requestTransfer(
            $asset->id,
            $destination,
            $admin,
            'Transfer test',
        );

        $destination->update(['status' => 'inactive']);

        try {
            app(AssetManagementService::class)->receiveTransfer($transfer->id, $admin);

            $this->fail('An inactive destination store must not receive an asset.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('to_store_id', $exception->errors());
        }

        $this->assertSame('pending', $transfer->fresh()->status);
        $this->assertSame($source->id, $asset->fresh()->store_id);
    }

    public function test_asset_maintenance_can_be_opened_and_completed(): void
    {
        $admin = $this->makeUser('ADMIN');
        $asset = $this->makeAsset();

        $service = app(AssetManagementService::class);

        $record = $service->openMaintenance(
            $asset->id,
            $admin,
            'Laptop repair',
            'repair',
            'Keyboard repair',
            'Service Centre',
            now()->toDateString(),
            250,
        );

        $this->assertSame(AssetMaintenanceRecord::STATUS_OPEN, $record->status);
        $this->assertSame(Asset::STATUS_UNDER_MAINTENANCE, $asset->fresh()->status);

        $completed = $service->completeMaintenance(
            $record->id,
            $admin,
            Asset::CONDITION_GOOD,
            'Repair completed',
            300,
        );

        $this->assertSame(AssetMaintenanceRecord::STATUS_COMPLETED, $completed->status);
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
        $this->assertSame(Asset::CONDITION_GOOD, $asset->fresh()->condition);
        $this->assertSame('300.00', $completed->fresh()->cost);
    }

    public function test_disposal_rejection_keeps_asset_available_and_allows_new_request(): void
    {
        $admin = $this->makeUser('ADMIN');
        $asset = $this->makeAsset();
        $service = app(AssetManagementService::class);

        $first = $service->requestDisposal(
            $asset->id,
            $admin,
            now()->toDateString(),
            'recycling',
            'Old equipment',
        );

        $rejected = $service->decideDisposal($first->id, $admin, false);

        $this->assertSame(AssetDisposal::STATUS_REJECTED, $rejected->status);
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);

        $second = $service->requestDisposal(
            $asset->id,
            $admin,
            now()->toDateString(),
            'donation',
            'Second disposal request',
        );

        $this->assertSame(AssetDisposal::STATUS_PENDING, $second->status);
        $this->assertDatabaseCount('asset_disposals', 2);
    }

    public function test_approved_disposal_changes_asset_status_to_disposed(): void
    {
        $admin = $this->makeUser('ADMIN');
        $asset = $this->makeAsset();
        $service = app(AssetManagementService::class);

        $disposal = $service->requestDisposal(
            $asset->id,
            $admin,
            now()->toDateString(),
            'donation',
            'Asset is no longer required',
            100,
        );

        $approved = $service->decideDisposal($disposal->id, $admin, true);

        $this->assertSame(AssetDisposal::STATUS_APPROVED, $approved->status);
        $this->assertSame(Asset::STATUS_DISPOSED, $asset->fresh()->status);
    }

    public function test_cashier_cannot_approve_or_reject_asset_disposal(): void
    {
        $admin = $this->makeUser('ADMIN');
        $cashier = $this->makeUser('CASHIER');
        $asset = $this->makeAsset();

        $disposal = app(AssetManagementService::class)->requestDisposal(
            $asset->id,
            $admin,
            now()->toDateString(),
            'sale',
            'Disposal permission test',
        );

        try {
            app(AssetManagementService::class)->decideDisposal(
                $disposal->id,
                $cashier,
                true,
            );

            $this->fail('A cashier must not approve an asset disposal.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('disposal_id', $exception->errors());
        }

        $this->assertSame(AssetDisposal::STATUS_PENDING, $disposal->fresh()->status);
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
    }
}
