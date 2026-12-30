<?php

namespace App\Policies;

use App\Models\HrmContract;
use App\Models\User;

class HrmContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmContract');
    }

    public function view(User $user, HrmContract $contract): bool
    {
        return $user->can('View:HrmContract');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmContract');
    }

    public function update(User $user, HrmContract $contract): bool
    {
        return $user->can('Update:HrmContract');
    }

    public function submit(User $user, HrmContract $contract): bool
    {
        return $user->can('Submit:HrmContract');
    }

    public function approve(User $user, HrmContract $contract): bool
    {
        return $user->can('Approve:HrmContract');
    }

    public function renew(User $user, HrmContract $contract): bool
    {
        return $user->can('Renew:HrmContract');
    }

    public function terminate(User $user, HrmContract $contract): bool
    {
        return $user->can('Terminate:HrmContract');
    }

    public function download(User $user, HrmContract $contract): bool
    {
        return $user->can('Download:HrmContractAttachment');
    }

    public function viewSalaryTerms(User $user, HrmContract $contract): bool
    {
        return $user->can('View:HrmContractSalaryTerms');
    }

    public function updateSalaryTerms(User $user, HrmContract $contract): bool
    {
        return $user->can('Update:HrmContractSalaryTerms');
    }

    public function delete(User $user, HrmContract $contract): bool
    {
        return false;
    }
}
