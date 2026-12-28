<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'ADMIN'])
            && $user->can('ViewAny:User');
    }

    public function view(User $user, User $record): bool
    {
        return $user->hasAnyRole(['super_admin', 'ADMIN'])
            && $user->can('View:User');
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'ADMIN'])
            && $user->can('Create:User');
    }

    public function update(User $user, User $record): bool
    {
        if ($record->hasRole('super_admin') && ! $user->hasRole('super_admin')) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'ADMIN'])
            && $user->can('Update:User');
    }

    public function delete(User $user, User $record): bool
    {
        if ($record->hasRole('super_admin') && ! $user->hasRole('super_admin')) {
            return false;
        }

        return $user->hasAnyRole(['super_admin', 'ADMIN'])
            && $user->can('Delete:User');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'ADMIN'])
            && $user->can('DeleteAny:User');
    }
}
