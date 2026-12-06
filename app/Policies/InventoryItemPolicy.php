<?php

namespace App\Policies;

use App\Models\InventoryItem;
use App\Models\User;

class InventoryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:InventoryItem');
    }

    public function view(User $user, InventoryItem $inventoryItem): bool
    {
        return $user->can('View:InventoryItem');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:InventoryItem');
    }

    public function update(User $user, InventoryItem $inventoryItem): bool
    {
        return $user->can('Update:InventoryItem');
    }

    public function delete(User $user, InventoryItem $inventoryItem): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
