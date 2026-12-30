<?php

namespace App\Policies;

use App\Models\HrmApplicationDocument;
use App\Models\User;

class HrmApplicationDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmApplicationDocument');
    }

    public function upload(User $user): bool
    {
        return $user->can('Upload:HrmApplicationDocument');
    }

    public function download(User $user, HrmApplicationDocument $document): bool
    {
        return $user->can('Download:HrmApplicationDocument');
    }

    public function delete(User $user, HrmApplicationDocument $document): bool
    {
        return false;
    }
}
