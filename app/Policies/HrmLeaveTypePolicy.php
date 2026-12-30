<?php

namespace App\Policies;

use App\Models\HrmLeaveType;
use App\Models\User;

class HrmLeaveTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmLeaveType');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmLeaveType');
    }

    public function update(User $user, HrmLeaveType $leaveType): bool
    {
        return $user->can('Update:HrmLeaveType');
    }

    public function delete(User $user, HrmLeaveType $leaveType): bool
    {
        return false;
    }
}
