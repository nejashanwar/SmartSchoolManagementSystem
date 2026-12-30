<?php

namespace App\Policies;

use App\Models\HrmLeaveRequest;
use App\Models\User;

class HrmLeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmLeaveRequest');
    }

    public function view(User $user, HrmLeaveRequest $request): bool
    {
        return $user->can('View:HrmLeaveRequest');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HrmLeaveRequest');
    }

    public function update(User $user, HrmLeaveRequest $request): bool
    {
        return $user->can('Update:HrmLeaveRequest');
    }

    public function submit(User $user, HrmLeaveRequest $request): bool
    {
        return $user->can('Submit:HrmLeaveRequest');
    }

    public function upload(User $user): bool
    {
        return $user->can('Upload:HrmLeaveSupportingDocument');
    }

    public function review(User $user, HrmLeaveRequest $request): bool
    {
        return $user->can('Review:HrmLeaveRequest');
    }

    public function decide(User $user, HrmLeaveRequest $request): bool
    {
        return $user->can('Approve:HrmLeaveRequest');
    }

    public function downloadDocument(User $user, HrmLeaveRequest $request): bool
    {
        return $user->can('Download:HrmLeaveSupportingDocument');
    }

    public function delete(User $user, HrmLeaveRequest $request): bool
    {
        return false;
    }
}
