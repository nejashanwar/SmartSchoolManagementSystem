<?php

namespace App\Policies;

use App\Models\HrmSetting;
use App\Models\User;

class HrmSettingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmSetting');
    }

    public function view(User $user, HrmSetting $setting): bool
    {
        return $user->can('View:HrmSetting');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmSetting');
    }

    public function update(User $user, HrmSetting $setting): bool
    {
        return $user->can('Update:HrmSetting');
    }

    public function delete(User $user, HrmSetting $setting): bool
    {
        return false;
    }
}
