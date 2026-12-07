<?php

namespace App\Policies;

use App\Models\GoodsReceipt;
use App\Models\User;

class GoodsReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:GoodsReceipt');
    }

    public function view(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('View:GoodsReceipt');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:GoodsReceipt');
    }

    public function update(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('Update:GoodsReceipt')
            && (int) $goodsReceipt->created_by === (int) $user->getKey()
            && $goodsReceipt->status === GoodsReceipt::STATUS_DRAFT;
    }

    public function confirm(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return $user->can('Confirm:GoodsReceipt')
            && $goodsReceipt->status === GoodsReceipt::STATUS_DRAFT
            && in_array($goodsReceipt->inspection_status, [
                GoodsReceipt::INSPECTION_PASSED,
                GoodsReceipt::INSPECTION_PARTIAL,
            ], true);
    }

    public function delete(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return false;
    }

    public function forceDelete(User $user, GoodsReceipt $goodsReceipt): bool
    {
        return false;
    }
}
