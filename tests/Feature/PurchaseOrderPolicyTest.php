<?php

namespace Tests\Feature;

use App\Models\PurchaseOrder;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PurchaseOrderPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_purchase_order_permissions_are_admin_only(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $teacher = User::factory()->create();
        $teacher->assignRole('TEACHER');

        $purchaseOrder = new PurchaseOrder([
            'ordered_by' => $admin->id,
            'status' => PurchaseOrder::STATUS_DRAFT,
        ]);

        $adminGate = Gate::forUser($admin);

        $this->assertTrue($adminGate->allows('viewAny', PurchaseOrder::class));
        $this->assertTrue($adminGate->allows('view', $purchaseOrder));
        $this->assertTrue($adminGate->allows('create', PurchaseOrder::class));
        $this->assertTrue($adminGate->allows('update', $purchaseOrder));
        $this->assertTrue($adminGate->allows('order', $purchaseOrder));
        $this->assertTrue($adminGate->allows('cancel', $purchaseOrder));
        $this->assertFalse($adminGate->allows('delete', $purchaseOrder));
        $this->assertFalse($adminGate->allows('deleteAny', PurchaseOrder::class));

        foreach ([$cashier, $teacher] as $user) {
            $gate = Gate::forUser($user);

            $this->assertFalse($gate->allows('viewAny', PurchaseOrder::class));
            $this->assertFalse($gate->allows('view', $purchaseOrder));
            $this->assertFalse($gate->allows('create', PurchaseOrder::class));
            $this->assertFalse($gate->allows('update', $purchaseOrder));
            $this->assertFalse($gate->allows('order', $purchaseOrder));
            $this->assertFalse($gate->allows('cancel', $purchaseOrder));
        }
    }

    public function test_only_the_creator_can_update_or_order_a_draft(): void
    {
        $this->seed(AccessControlSeeder::class);

        $creator = User::factory()->create();
        $creator->assignRole('ADMIN');

        $otherAdmin = User::factory()->create();
        $otherAdmin->assignRole('ADMIN');

        $purchaseOrder = new PurchaseOrder([
            'ordered_by' => $creator->id,
            'status' => PurchaseOrder::STATUS_DRAFT,
        ]);

        $this->assertTrue(Gate::forUser($creator)->allows('update', $purchaseOrder));
        $this->assertTrue(Gate::forUser($creator)->allows('order', $purchaseOrder));

        $this->assertFalse(Gate::forUser($otherAdmin)->allows('update', $purchaseOrder));
        $this->assertFalse(Gate::forUser($otherAdmin)->allows('order', $purchaseOrder));
    }

    public function test_ordered_purchase_order_cannot_be_edited_or_ordered_again(): void
    {
        $this->seed(AccessControlSeeder::class);

        $creator = User::factory()->create();
        $creator->assignRole('ADMIN');

        $purchaseOrder = new PurchaseOrder([
            'ordered_by' => $creator->id,
            'status' => PurchaseOrder::STATUS_ORDERED,
        ]);

        $gate = Gate::forUser($creator);

        $this->assertFalse($gate->allows('update', $purchaseOrder));
        $this->assertFalse($gate->allows('order', $purchaseOrder));
        $this->assertTrue($gate->allows('cancel', $purchaseOrder));
    }

    public function test_cancel_is_not_allowed_for_received_or_cancelled_orders(): void
    {
        $this->seed(AccessControlSeeder::class);

        $creator = User::factory()->create();
        $creator->assignRole('ADMIN');

        $received = new PurchaseOrder([
            'ordered_by' => $creator->id,
            'status' => PurchaseOrder::STATUS_RECEIVED,
        ]);

        $cancelled = new PurchaseOrder([
            'ordered_by' => $creator->id,
            'status' => PurchaseOrder::STATUS_CANCELLED,
        ]);

        $gate = Gate::forUser($creator);

        $this->assertFalse($gate->allows('cancel', $received));
        $this->assertFalse($gate->allows('cancel', $cancelled));
    }

    public function test_purchase_order_permissions_are_assigned_only_to_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $permissions = [
            'ViewAny:PurchaseOrder',
            'View:PurchaseOrder',
            'Create:PurchaseOrder',
            'Update:PurchaseOrder',
            'Order:PurchaseOrder',
            'Cancel:PurchaseOrder',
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
