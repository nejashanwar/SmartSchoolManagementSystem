<?php

namespace App\Policies;

use App\Models\HrmApplication;
use App\Models\User;

class HrmApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmApplication');
    }

    public function view(User $user, HrmApplication $application): bool
    {
        return $user->can('View:HrmApplication');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmApplication');
    }

    public function update(User $user, HrmApplication $application): bool
    {
        return $user->can('Update:HrmApplication');
    }

    public function transition(User $user, HrmApplication $application): bool
    {
        return $user->can('Transition:HrmApplication');
    }

    public function select(User $user, HrmApplication $application): bool
    {
        return $user->can('Select:HrmApplication');
    }

    public function delete(User $user, HrmApplication $application): bool
    {
        return false;
    }
}
