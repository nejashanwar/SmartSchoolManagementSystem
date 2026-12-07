<?php

namespace Tests\Feature;

use App\Filament\Pages\SchoolAssetsManagement;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AssetManagementAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeUserWithRole(string $roleName): User
    {
        $role = Role::findOrCreate($roleName, 'web');

        $user = User::factory()->create();

        $user->assignRole($role);

        return $user;
    }

    public function test_admin_can_access_school_assets_page(): void
    {
        $permission = Permission::findOrCreate('ViewAny:Asset', 'web');
        $role = Role::findOrCreate('ADMIN', 'web');
        $role->givePermissionTo($permission);

        $this->actingAs($this->makeUserWithRole('ADMIN'));

        $this->assertTrue(SchoolAssetsManagement::canAccess());
    }

    public function test_super_admin_can_access_school_assets_page(): void
    {
        $permission = Permission::findOrCreate('ViewAny:Asset', 'web');
        $role = Role::findOrCreate('super_admin', 'web');
        $role->givePermissionTo($permission);

        $this->actingAs($this->makeUserWithRole('super_admin'));

        $this->assertTrue(SchoolAssetsManagement::canAccess());
    }

    public function test_cashier_cannot_access_school_assets_page(): void
    {
        $this->actingAs($this->makeUserWithRole('CASHIER'));

        $this->assertFalse(SchoolAssetsManagement::canAccess());
    }

    public function test_teacher_cannot_access_school_assets_page(): void
    {
        $this->actingAs($this->makeUserWithRole('TEACHER'));

        $this->assertFalse(SchoolAssetsManagement::canAccess());
    }

    public function test_student_cannot_access_school_assets_page(): void
    {
        $this->actingAs($this->makeUserWithRole('STUDENT'));

        $this->assertFalse(SchoolAssetsManagement::canAccess());
    }

    public function test_parent_cannot_access_school_assets_page(): void
    {
        $this->actingAs($this->makeUserWithRole('PARENT'));

        $this->assertFalse(SchoolAssetsManagement::canAccess());
    }
}
