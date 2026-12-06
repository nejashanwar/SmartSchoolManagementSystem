<?php

namespace App\Policies;

use App\Models\StockMovement;
use App\Models\User;

class StockMovementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StockMovement');
    }

    public function view(User $user, StockMovement $stockMovement): bool
    {
        return $user->can('View:StockMovement');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StockMovement');
    }

    public function update(User $user, StockMovement $stockMovement): bool
    {
        return false;
    }

    public function delete(User $user, StockMovement $stockMovement): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
