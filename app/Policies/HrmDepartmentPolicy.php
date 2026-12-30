<?php

namespace App\Policies;

use App\Models\HrmDepartment;
use App\Models\User;

class HrmDepartmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmDepartment');
    }

    public function view(User $user, HrmDepartment $department): bool
    {
        return $user->can('View:HrmDepartment');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmDepartment');
    }

    public function update(User $user, HrmDepartment $department): bool
    {
        return $user->can('Update:HrmDepartment');
    }

    public function delete(User $user, HrmDepartment $department): bool
    {
        return false;
    }
}
