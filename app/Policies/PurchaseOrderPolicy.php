<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PurchaseOrder');
    }

    public function view(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('View:PurchaseOrder');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PurchaseOrder');
    }

    public function update(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('Update:PurchaseOrder')
            && (int) $purchaseOrder->ordered_by === (int) $user->getKey()
            && $purchaseOrder->status === PurchaseOrder::STATUS_DRAFT;
    }

    public function order(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('Order:PurchaseOrder')
            && (int) $purchaseOrder->ordered_by === (int) $user->getKey()
            && $purchaseOrder->status === PurchaseOrder::STATUS_DRAFT;
    }

    public function cancel(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return $user->can('Cancel:PurchaseOrder')
            && (int) $purchaseOrder->ordered_by === (int) $user->getKey()
            && in_array($purchaseOrder->status, [
                PurchaseOrder::STATUS_DRAFT,
                PurchaseOrder::STATUS_ORDERED,
            ], true)
            && ! $purchaseOrder->items()
                ->where('quantity_received', '>', 0)
                ->exists();
    }

    public function delete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return false;
    }

    public function forceDelete(User $user, PurchaseOrder $purchaseOrder): bool
    {
        return false;
    }
}
