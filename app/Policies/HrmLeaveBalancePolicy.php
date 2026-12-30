<?php

namespace App\Policies;

use App\Models\HrmLeaveBalance;
use App\Models\User;

class HrmLeaveBalancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmLeaveBalance');
    }

    public function view(User $user, HrmLeaveBalance $balance): bool
    {
        return $user->can('View:HrmLeaveBalance');
    }

    public function manage(User $user): bool
    {
        return $user->can('Manage:HrmLeaveBalance');
    }

    public function accrue(User $user): bool
    {
        return $user->can('Accrue:HrmLeaveBalance');
    }
}
