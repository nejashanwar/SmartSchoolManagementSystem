<?php

namespace App\Policies;

use App\Models\SupplierPayment;
use App\Models\User;

class SupplierPaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierPayment');
    }

    public function view(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('View:SupplierPayment');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierPayment');
    }

    public function confirm(User $user, SupplierPayment $supplierPayment): bool
    {
        return $user->can('Confirm:SupplierPayment')
            && $supplierPayment->status === SupplierPayment::STATUS_DRAFT;
    }

    public function update(User $user, SupplierPayment $supplierPayment): bool
    {
        return false;
    }

    public function delete(User $user, SupplierPayment $supplierPayment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, SupplierPayment $supplierPayment): bool
    {
        return false;
    }

    public function forceDelete(User $user, SupplierPayment $supplierPayment): bool
    {
        return false;
    }
}
