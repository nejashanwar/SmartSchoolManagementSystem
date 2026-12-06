<?php

namespace App\Policies;

use App\Models\InventoryCategory;
use App\Models\User;

class InventoryCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:InventoryCategory');
    }

    public function view(User $user, InventoryCategory $category): bool
    {
        return $user->can('View:InventoryCategory');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:InventoryCategory');
    }

    public function update(User $user, InventoryCategory $category): bool
    {
        return $user->can('Update:InventoryCategory');
    }

    public function delete(User $user, InventoryCategory $category): bool
    {
        return $user->can('Delete:InventoryCategory');
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
