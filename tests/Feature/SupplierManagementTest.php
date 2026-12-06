<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_supplier_codes_are_generated_sequentially(): void
    {
        $first = Supplier::query()->create([
            'name' => 'First Supplier',
        ]);

        $second = Supplier::query()->create([
            'name' => 'Second Supplier',
        ]);

        $this->assertSame('SUP-0001', $first->code);
        $this->assertSame('SUP-0002', $second->code);
    }

    public function test_custom_supplier_code_is_preserved(): void
    {
        $supplier = Supplier::query()->create([
            'code' => 'CUSTOM-SUP-01',
            'name' => 'Custom Supplier',
        ]);

        $this->assertSame('CUSTOM-SUP-01', $supplier->code);
    }

    public function test_supplier_policy_is_admin_only_and_does_not_allow_deletion(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $supplier = new Supplier();

        $adminGate = Gate::forUser($admin);

        $this->assertTrue($adminGate->allows('viewAny', Supplier::class));
        $this->assertTrue($adminGate->allows('view', $supplier));
        $this->assertTrue($adminGate->allows('create', Supplier::class));
        $this->assertTrue($adminGate->allows('update', $supplier));
        $this->assertFalse($adminGate->allows('delete', $supplier));
        $this->assertFalse($adminGate->allows('deleteAny', Supplier::class));

        $cashierGate = Gate::forUser($cashier);

        $this->assertFalse($cashierGate->allows('viewAny', Supplier::class));
        $this->assertFalse($cashierGate->allows('view', $supplier));
        $this->assertFalse($cashierGate->allows('create', Supplier::class));
        $this->assertFalse($cashierGate->allows('update', $supplier));
    }

    public function test_supplier_permissions_are_assigned_only_to_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $permissions = [
            'ViewAny:Supplier',
            'View:Supplier',
            'Create:Supplier',
            'Update:Supplier',
        ];

        foreach (['ADMIN', 'super_admin'] as $roleName) {
            $role = \Spatie\Permission\Models\Role::findByName($roleName, 'web');

            foreach ($permissions as $permission) {
                $this->assertTrue($role->hasPermissionTo($permission, 'web'));
            }
        }

        foreach (['CASHIER', 'TEACHER', 'STUDENT', 'PARENT'] as $roleName) {
            $role = \Spatie\Permission\Models\Role::findByName($roleName, 'web');

            foreach ($permissions as $permission) {
                $this->assertFalse($role->hasPermissionTo($permission, 'web'));
            }
        }
    }
}
