<?php
namespace App\Filament\Resources\Subjects\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\Subjects\SubjectResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSubject extends CreateRecord { protected static string $resource=SubjectResource::class; 
    protected function afterCreate(): void
    {
        AuditEvent::record(
            'subject.created',
            $this->record,
            $this->record->only(['name', 'code', 'is_active']),
        );
    }
}
