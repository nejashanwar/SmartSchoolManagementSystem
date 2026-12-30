<?php

namespace App\Policies;

use App\Models\HrmEmployee;
use App\Models\User;

class HrmEmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmEmployee');
    }

    public function view(User $user, HrmEmployee $employee): bool
    {
        return $user->can('View:HrmEmployee');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmEmployee');
    }

    public function update(User $user, HrmEmployee $employee): bool
    {
        return $user->can('Update:HrmEmployee');
    }

    public function assignRole(User $user): bool
    {
        return $user->can('Assign:HrmEmployeeRole');
    }

    public function delete(User $user, HrmEmployee $employee): bool
    {
        return false;
    }
}
