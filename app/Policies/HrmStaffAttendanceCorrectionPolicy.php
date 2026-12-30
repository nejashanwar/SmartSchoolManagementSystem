<?php

namespace App\Policies;

use App\Models\HrmStaffAttendanceCorrection;
use App\Models\User;

class HrmStaffAttendanceCorrectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmStaffAttendanceCorrection');
    }

    public function decideCorrection(User $user, HrmStaffAttendanceCorrection $correction): bool
    {
        return $user->can('Approve:HrmStaffAttendanceCorrection');
    }
}
