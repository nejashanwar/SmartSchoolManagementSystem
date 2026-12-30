<?php

namespace App\Policies;

use App\Models\HrmInterview;
use App\Models\User;

class HrmInterviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmInterview');
    }

    public function view(User $user, HrmInterview $interview): bool
    {
        return $user->can('View:HrmInterview');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmInterview');
    }

    public function update(User $user, HrmInterview $interview): bool
    {
        return $user->can('Update:HrmInterview');
    }

    public function evaluate(User $user, HrmInterview $interview): bool
    {
        return $user->can('Evaluate:HrmInterview');
    }

    public function finalize(User $user, HrmInterview $interview): bool
    {
        return $user->can('Finalize:HrmInterview');
    }

    public function delete(User $user, HrmInterview $interview): bool
    {
        return false;
    }
}
