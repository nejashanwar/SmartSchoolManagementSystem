<?php

namespace App\Policies;

use App\Models\HrmEmployeeDocument;
use App\Models\User;

class HrmEmployeeDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HrmEmployeeDocument');
    }

    public function view(User $user, HrmEmployeeDocument $document): bool
    {
        return $user->can('View:HrmEmployeeDocument')
            && ($document->document_type !== 'disciplinary' || $user->can('View:DisciplinaryCase'));
    }

    public function create(User $user): bool
    {
        return $user->can('Upload:HrmEmployeeDocument');
    }

    public function download(User $user, HrmEmployeeDocument $document): bool
    {
        return $user->can('Download:HrmEmployeeDocument')
            && ($document->document_type !== 'disciplinary' || $user->can('Download:DisciplinaryDocument'));
    }

    public function verify(User $user, HrmEmployeeDocument $document): bool
    {
        return $user->can('Verify:HrmEmployeeDocument')
            && ($document->document_type !== 'disciplinary' || $user->can('Verify:DisciplinaryDocument'));
    }

    public function delete(User $user, HrmEmployeeDocument $document): bool
    {
        return false;
    }
}
