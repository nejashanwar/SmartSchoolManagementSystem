<?php

namespace App\Policies;

use App\Models\SupplierInvoice;
use App\Models\User;

class SupplierInvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:SupplierInvoice');
    }

    public function view(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('View:SupplierInvoice');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:SupplierInvoice');
    }

    public function confirm(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return $user->can('Confirm:SupplierInvoice')
            && $supplierInvoice->status === SupplierInvoice::STATUS_DRAFT;
    }

    public function update(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return false;
    }

    public function delete(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return false;
    }

    public function forceDelete(User $user, SupplierInvoice $supplierInvoice): bool
    {
        return false;
    }
}
