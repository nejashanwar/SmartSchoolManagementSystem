<?php

namespace Tests\Feature;

use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Role;
use App\Models\User;
use App\Models\Store;
use App\Models\MeasurementUnit;
use App\Models\InventoryItem;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ResourceManagementPermissionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_resource_management_permissions_are_assigned_only_to_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $permissions = [
            'ViewAny:Store', 'View:Store', 'Create:Store', 'Update:Store',
            'ViewAny:InventoryCategory', 'View:InventoryCategory',
            'Create:InventoryCategory', 'Update:InventoryCategory',
            'ViewAny:MeasurementUnit', 'View:MeasurementUnit',
            'Create:MeasurementUnit', 'Update:MeasurementUnit',
            'ViewAny:InventoryItem', 'View:InventoryItem',
            'Create:InventoryItem', 'Update:InventoryItem',
            'ViewAny:StockBalance', 'View:StockBalance',
            'ViewAny:StockMovement', 'View:StockMovement', 'Create:StockMovement',
        ];

        foreach (['ADMIN', 'super_admin'] as $roleName) {
            $role = Role::findByName($roleName, 'web');
            foreach ($permissions as $permission) {
                $this->assertTrue($role->hasPermissionTo($permission, 'web'));
            }
        }

        foreach (['CASHIER', 'TEACHER', 'STUDENT', 'PARENT'] as $roleName) {
            $role = Role::findByName($roleName, 'web');
            foreach ($permissions as $permission) {
                $this->assertFalse($role->hasPermissionTo($permission, 'web'));
            }
        }
    }


    public function test_store_policy_authorizes_only_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $store = new Store();

        $adminGate = Gate::forUser($admin);
        $this->assertTrue($adminGate->allows('viewAny', Store::class));
        $this->assertTrue($adminGate->allows('view', $store));
        $this->assertTrue($adminGate->allows('create', Store::class));
        $this->assertTrue($adminGate->allows('update', $store));

        $cashierGate = Gate::forUser($cashier);
        $this->assertFalse($cashierGate->allows('viewAny', Store::class));
        $this->assertFalse($cashierGate->allows('view', $store));
        $this->assertFalse($cashierGate->allows('create', Store::class));
        $this->assertFalse($cashierGate->allows('update', $store));

        $this->assertFalse($adminGate->allows('delete', $store));
        $this->assertFalse($adminGate->allows('deleteAny', Store::class));
    }


    public function test_measurement_unit_policy_authorizes_only_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $unit = new MeasurementUnit();

        $adminGate = Gate::forUser($admin);
        $this->assertTrue($adminGate->allows('viewAny', MeasurementUnit::class));
        $this->assertTrue($adminGate->allows('view', $unit));
        $this->assertTrue($adminGate->allows('create', MeasurementUnit::class));
        $this->assertTrue($adminGate->allows('update', $unit));

        $cashierGate = Gate::forUser($cashier);
        $this->assertFalse($cashierGate->allows('viewAny', MeasurementUnit::class));
        $this->assertFalse($cashierGate->allows('view', $unit));
        $this->assertFalse($cashierGate->allows('create', MeasurementUnit::class));
        $this->assertFalse($cashierGate->allows('update', $unit));

        $this->assertFalse($adminGate->allows('delete', $unit));
        $this->assertFalse($adminGate->allows('deleteAny', MeasurementUnit::class));
    }


    public function test_inventory_item_policy_authorizes_only_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $item = new InventoryItem();

        $adminGate = Gate::forUser($admin);
        $this->assertTrue($adminGate->allows('viewAny', InventoryItem::class));
        $this->assertTrue($adminGate->allows('view', $item));
        $this->assertTrue($adminGate->allows('create', InventoryItem::class));
        $this->assertTrue($adminGate->allows('update', $item));

        $cashierGate = Gate::forUser($cashier);
        $this->assertFalse($cashierGate->allows('viewAny', InventoryItem::class));
        $this->assertFalse($cashierGate->allows('view', $item));
        $this->assertFalse($cashierGate->allows('create', InventoryItem::class));
        $this->assertFalse($cashierGate->allows('update', $item));

        $this->assertFalse($adminGate->allows('delete', $item));
        $this->assertFalse($adminGate->allows('deleteAny', InventoryItem::class));
    }



    public function test_stock_balance_policy_is_admin_only_and_read_only(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $balance = new StockBalance();

        $adminGate = Gate::forUser($admin);

        $this->assertTrue($adminGate->allows('viewAny', StockBalance::class));
        $this->assertTrue($adminGate->allows('view', $balance));

        $this->assertFalse($adminGate->allows('create', StockBalance::class));
        $this->assertFalse($adminGate->allows('update', $balance));
        $this->assertFalse($adminGate->allows('delete', $balance));
        $this->assertFalse($adminGate->allows('deleteAny', StockBalance::class));

        $cashierGate = Gate::forUser($cashier);

        $this->assertFalse($cashierGate->allows('viewAny', StockBalance::class));
        $this->assertFalse($cashierGate->allows('view', $balance));
        $this->assertFalse($cashierGate->allows('create', StockBalance::class));
        $this->assertFalse($cashierGate->allows('update', $balance));
    }


    public function test_stock_movement_policy_is_admin_only_and_immutable(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $movement = new StockMovement();

        $adminGate = Gate::forUser($admin);

        $this->assertTrue($adminGate->allows('viewAny', StockMovement::class));
        $this->assertTrue($adminGate->allows('view', $movement));
        $this->assertTrue($adminGate->allows('create', StockMovement::class));

        $this->assertFalse($adminGate->allows('update', $movement));
        $this->assertFalse($adminGate->allows('delete', $movement));
        $this->assertFalse($adminGate->allows('deleteAny', StockMovement::class));

        $cashierGate = Gate::forUser($cashier);

        $this->assertFalse($cashierGate->allows('viewAny', StockMovement::class));
        $this->assertFalse($cashierGate->allows('view', $movement));
        $this->assertFalse($cashierGate->allows('create', StockMovement::class));
        $this->assertFalse($cashierGate->allows('update', $movement));
        $this->assertFalse($cashierGate->allows('delete', $movement));
    }


    public function test_supplier_payment_permissions_are_assigned_only_to_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $permissions = [
            'ViewAny:SupplierPayment',
            'View:SupplierPayment',
            'Create:SupplierPayment',
            'Confirm:SupplierPayment',
        ];

        foreach (['ADMIN', 'super_admin'] as $roleName) {
            $role = Role::findByName($roleName, 'web');

            foreach ($permissions as $permission) {
                $this->assertTrue($role->hasPermissionTo($permission, 'web'));
            }
        }

        foreach (['CASHIER', 'TEACHER', 'STUDENT', 'PARENT'] as $roleName) {
            $role = Role::findByName($roleName, 'web');

            foreach ($permissions as $permission) {
                $this->assertFalse($role->hasPermissionTo($permission, 'web'));
            }
        }

        $cashier = Role::findByName('CASHIER', 'web');

        $this->assertFalse($cashier->hasPermissionTo('ViewAny:FinanceManagement', 'web'));
        $this->assertFalse($cashier->hasPermissionTo('ViewAny:JournalEntry', 'web'));
    }

    public function test_supplier_payment_policy_is_admin_only_and_confirm_is_draft_only(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $draftPayment = new SupplierPayment([
            'status' => SupplierPayment::STATUS_DRAFT,
        ]);

        $confirmedPayment = new SupplierPayment([
            'status' => SupplierPayment::STATUS_CONFIRMED,
        ]);

        $adminGate = Gate::forUser($admin);

        $this->assertTrue($adminGate->allows('viewAny', SupplierPayment::class));
        $this->assertTrue($adminGate->allows('view', $draftPayment));
        $this->assertTrue($adminGate->allows('create', SupplierPayment::class));
        $this->assertTrue($adminGate->allows('confirm', $draftPayment));

        $this->assertFalse($adminGate->allows('confirm', $confirmedPayment));
        $this->assertFalse($adminGate->allows('update', $draftPayment));
        $this->assertFalse($adminGate->allows('delete', $draftPayment));
        $this->assertFalse($adminGate->allows('deleteAny', SupplierPayment::class));

        $cashierGate = Gate::forUser($cashier);

        $this->assertFalse($cashierGate->allows('viewAny', SupplierPayment::class));
        $this->assertFalse($cashierGate->allows('view', $draftPayment));
        $this->assertFalse($cashierGate->allows('create', SupplierPayment::class));
        $this->assertFalse($cashierGate->allows('confirm', $draftPayment));
    }

}
