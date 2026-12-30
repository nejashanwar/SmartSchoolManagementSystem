<?php

namespace App\Policies;

use App\Models\HrmStaffAttendanceRecord;
use App\Models\User;

class HrmStaffAttendanceRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmStaffAttendanceRecord');
    }

    public function view(User $user, HrmStaffAttendanceRecord $record): bool
    {
        return $user->can('View:HrmStaffAttendanceRecord');
    }

    public function requestCorrection(User $user, HrmStaffAttendanceRecord $record): bool
    {
        return $user->can('Request:HrmStaffAttendanceCorrection');
    }

    public function delete(User $user, HrmStaffAttendanceRecord $record): bool
    {
        return false;
    }
}
