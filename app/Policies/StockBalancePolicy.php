<?php
namespace App\Policies;

use App\Models\StockBalance;
use App\Models\User;

class StockBalancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StockBalance');
    }

    public function view(User $user, StockBalance $stockBalance): bool
    {
        return $user->can('View:StockBalance');
    }

    public function create(User $user): bool { return false; }
    public function update(User $user, StockBalance $stockBalance): bool { return false; }
    public function delete(User $user, StockBalance $stockBalance): bool { return false; }
    public function deleteAny(User $user): bool { return false; }
}
