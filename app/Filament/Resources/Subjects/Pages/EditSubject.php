<?php
namespace App\Filament\Resources\Subjects\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\Subjects\SubjectResource;
use Filament\Resources\Pages\EditRecord;
class EditSubject extends EditRecord { protected static string $resource=SubjectResource::class; 
    protected array $auditOldValues = [];

    protected function beforeSave(): void
    {
        $this->auditOldValues = $this->getRecord()->only(['name', 'code', 'is_active']);
    }

    protected function afterSave(): void
    {
        AuditEvent::record(
            'subject.updated',
            $this->getRecord(),
            [
                'before' => $this->auditOldValues,
                'after' => $this->getRecord()->only(['name', 'code', 'is_active']),
            ],
        );
    }
}
