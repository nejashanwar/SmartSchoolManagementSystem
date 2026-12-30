<?php

namespace App\Policies;

use App\Models\HrmContractRenewal;
use App\Models\User;

class HrmContractRenewalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmContractRenewal');
    }

    public function create(User $user): bool
    {
        return $user->can('Renew:HrmContract');
    }

    public function decide(User $user, HrmContractRenewal $renewal): bool
    {
        return $user->can('Approve:HrmContractRenewal');
    }

    public function viewSalaryTerms(User $user, HrmContractRenewal $renewal): bool
    {
        return $user->can('View:HrmContractSalaryTerms');
    }
}
