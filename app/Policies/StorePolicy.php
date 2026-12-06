<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:Store');
    }

    public function view(User $user, Store $store): bool
    {
        return $user->can('View:Store');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:Store');
    }

    public function update(User $user, Store $store): bool
    {
        return $user->can('Update:Store');
    }

    public function delete(User $user, Store $store): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
