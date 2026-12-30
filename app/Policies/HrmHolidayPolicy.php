<?php

namespace App\Policies;

use App\Models\HrmHoliday;
use App\Models\User;

class HrmHolidayPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmHoliday');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmHoliday');
    }

    public function update(User $user, HrmHoliday $holiday): bool
    {
        return $user->can('Update:HrmHoliday');
    }

    public function delete(User $user, HrmHoliday $holiday): bool
    {
        return $user->can('Delete:HrmHoliday');
    }
}
