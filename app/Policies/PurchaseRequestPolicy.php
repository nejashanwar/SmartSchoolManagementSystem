<?php

namespace App\Policies;

use App\Models\PurchaseRequest;
use App\Models\User;

class PurchaseRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:PurchaseRequest');
    }

    public function view(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('View:PurchaseRequest');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:PurchaseRequest');
    }

    public function update(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Update:PurchaseRequest')
            && (int) $purchaseRequest->requested_by === (int) $user->getKey()
            && $purchaseRequest->status === PurchaseRequest::STATUS_DRAFT;
    }

    public function submit(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Submit:PurchaseRequest')
            && (int) $purchaseRequest->requested_by === (int) $user->getKey()
            && $purchaseRequest->status === PurchaseRequest::STATUS_DRAFT;
    }

    public function approve(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Approve:PurchaseRequest')
            && (int) $purchaseRequest->requested_by !== (int) $user->getKey()
            && $purchaseRequest->status === PurchaseRequest::STATUS_PENDING_APPROVAL;
    }

    public function reject(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Reject:PurchaseRequest')
            && (int) $purchaseRequest->requested_by !== (int) $user->getKey()
            && $purchaseRequest->status === PurchaseRequest::STATUS_PENDING_APPROVAL;
    }

    public function cancel(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return $user->can('Cancel:PurchaseRequest')
            && (int) $purchaseRequest->requested_by === (int) $user->getKey()
            && in_array($purchaseRequest->status, [
                PurchaseRequest::STATUS_DRAFT,
                PurchaseRequest::STATUS_PENDING_APPROVAL,
            ], true);
    }

    public function delete(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return false;
    }

    public function forceDelete(User $user, PurchaseRequest $purchaseRequest): bool
    {
        return false;
    }
}
