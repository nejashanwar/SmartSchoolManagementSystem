<?php

namespace App\Policies;

use App\Models\MeasurementUnit;
use App\Models\User;

class MeasurementUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:MeasurementUnit');
    }

    public function view(User $user, MeasurementUnit $measurementUnit): bool
    {
        return $user->can('View:MeasurementUnit');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:MeasurementUnit');
    }

    public function update(User $user, MeasurementUnit $measurementUnit): bool
    {
        return $user->can('Update:MeasurementUnit');
    }

    public function delete(User $user, MeasurementUnit $measurementUnit): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
