<?php

namespace App\Policies;

use App\Models\HrmPosition;
use App\Models\User;

class HrmPositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmPosition');
    }

    public function view(User $user, HrmPosition $position): bool
    {
        return $user->can('View:HrmPosition');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmPosition');
    }

    public function update(User $user, HrmPosition $position): bool
    {
        return $user->can('Update:HrmPosition');
    }

    public function delete(User $user, HrmPosition $position): bool
    {
        return false;
    }
}
