<?php

namespace App\Policies;

use App\Models\HrmStaffAttendanceSession;
use App\Models\User;

class HrmStaffAttendanceSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmStaffAttendanceSession');
    }

    public function view(User $user, HrmStaffAttendanceSession $session): bool
    {
        return $user->can('View:HrmStaffAttendanceSession');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmStaffAttendanceSession');
    }

    public function record(User $user, HrmStaffAttendanceSession $session): bool
    {
        return $user->can('Record:HrmStaffAttendance');
    }

    public function submit(User $user, HrmStaffAttendanceSession $session): bool
    {
        return $user->can('Submit:HrmStaffAttendanceSession');
    }

    public function approve(User $user, HrmStaffAttendanceSession $session): bool
    {
        return $user->can('Approve:HrmStaffAttendanceSession');
    }

    public function delete(User $user, HrmStaffAttendanceSession $session): bool
    {
        return false;
    }
}
