<?php

namespace App\Policies;

use App\Models\HrmVacancy;
use App\Models\User;

class HrmVacancyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmVacancy');
    }

    public function view(User $user, HrmVacancy $vacancy): bool
    {
        return $user->can('View:HrmVacancy');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmVacancy');
    }

    public function update(User $user, HrmVacancy $vacancy): bool
    {
        return $user->can('Update:HrmVacancy');
    }

    public function approve(User $user, HrmVacancy $vacancy): bool
    {
        return $user->can('Approve:HrmVacancy');
    }

    public function delete(User $user, HrmVacancy $vacancy): bool
    {
        return false;
    }
}
