<?php

namespace Tests\Feature;

use App\Models\PurchaseRequest;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseRequestPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_purchase_request_permissions_are_assigned_only_to_admin_roles(): void
    {
        $this->seed(AccessControlSeeder::class);

        $permissions = [
            'ViewAny:PurchaseRequest',
            'View:PurchaseRequest',
            'Create:PurchaseRequest',
            'Update:PurchaseRequest',
            'Submit:PurchaseRequest',
            'Approve:PurchaseRequest',
            'Reject:PurchaseRequest',
            'Cancel:PurchaseRequest',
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

    public function test_admin_can_view_and_create_purchase_requests_but_cannot_delete_them(): void
    {
        $this->seed(AccessControlSeeder::class);

        $admin = User::factory()->create();
        $admin->assignRole('ADMIN');

        $request = new PurchaseRequest([
            'requested_by' => $admin->id,
            'status' => PurchaseRequest::STATUS_DRAFT,
        ]);

        $gate = Gate::forUser($admin);

        $this->assertTrue($gate->allows('viewAny', PurchaseRequest::class));
        $this->assertTrue($gate->allows('view', $request));
        $this->assertTrue($gate->allows('create', PurchaseRequest::class));
        $this->assertTrue($gate->allows('update', $request));
        $this->assertTrue($gate->allows('submit', $request));
        $this->assertTrue($gate->allows('cancel', $request));

        $this->assertFalse($gate->allows('delete', $request));
        $this->assertFalse($gate->allows('deleteAny', PurchaseRequest::class));
        $this->assertFalse($gate->allows('restore', $request));
        $this->assertFalse($gate->allows('forceDelete', $request));
    }

    public function test_request_owner_cannot_approve_or_reject_own_request(): void
    {
        $this->seed(AccessControlSeeder::class);

        $owner = User::factory()->create();
        $owner->assignRole('ADMIN');

        $request = new PurchaseRequest([
            'requested_by' => $owner->id,
            'status' => PurchaseRequest::STATUS_PENDING_APPROVAL,
        ]);

        $gate = Gate::forUser($owner);

        $this->assertFalse($gate->allows('approve', $request));
        $this->assertFalse($gate->allows('reject', $request));
    }

    public function test_another_admin_can_approve_or_reject_pending_request(): void
    {
        $this->seed(AccessControlSeeder::class);

        $owner = User::factory()->create();
        $owner->assignRole('ADMIN');

        $reviewer = User::factory()->create();
        $reviewer->assignRole('ADMIN');

        $request = new PurchaseRequest([
            'requested_by' => $owner->id,
            'status' => PurchaseRequest::STATUS_PENDING_APPROVAL,
        ]);

        $gate = Gate::forUser($reviewer);

        $this->assertTrue($gate->allows('approve', $request));
        $this->assertTrue($gate->allows('reject', $request));
    }

    public function test_purchase_request_actions_are_restricted_by_status(): void
    {
        $this->seed(AccessControlSeeder::class);

        $owner = User::factory()->create();
        $owner->assignRole('ADMIN');

        $reviewer = User::factory()->create();
        $reviewer->assignRole('ADMIN');

        $approvedRequest = new PurchaseRequest([
            'requested_by' => $owner->id,
            'status' => PurchaseRequest::STATUS_APPROVED,
        ]);

        $pendingRequest = new PurchaseRequest([
            'requested_by' => $owner->id,
            'status' => PurchaseRequest::STATUS_PENDING_APPROVAL,
        ]);

        $draftRequest = new PurchaseRequest([
            'requested_by' => $owner->id,
            'status' => PurchaseRequest::STATUS_DRAFT,
        ]);

        $ownerGate = Gate::forUser($owner);
        $reviewerGate = Gate::forUser($reviewer);

        $this->assertFalse($ownerGate->allows('update', $approvedRequest));
        $this->assertFalse($ownerGate->allows('submit', $approvedRequest));
        $this->assertFalse($ownerGate->allows('cancel', $approvedRequest));

        $this->assertFalse($reviewerGate->allows('approve', $draftRequest));
        $this->assertFalse($reviewerGate->allows('reject', $draftRequest));

        $this->assertFalse($ownerGate->allows('update', $pendingRequest));
        $this->assertFalse($ownerGate->allows('submit', $pendingRequest));
    }

    public function test_non_admin_roles_cannot_access_purchase_requests(): void
    {
        $this->seed(AccessControlSeeder::class);

        $cashier = User::factory()->create();
        $cashier->assignRole('CASHIER');

        $request = new PurchaseRequest([
            'requested_by' => User::factory()->create()->id,
            'status' => PurchaseRequest::STATUS_PENDING_APPROVAL,
        ]);

        $gate = Gate::forUser($cashier);

        $this->assertFalse($gate->allows('viewAny', PurchaseRequest::class));
        $this->assertFalse($gate->allows('view', $request));
        $this->assertFalse($gate->allows('create', PurchaseRequest::class));
        $this->assertFalse($gate->allows('update', $request));
        $this->assertFalse($gate->allows('approve', $request));
        $this->assertFalse($gate->allows('reject', $request));
    }
}
