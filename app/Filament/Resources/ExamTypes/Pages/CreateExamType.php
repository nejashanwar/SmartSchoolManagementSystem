<?php
namespace App\Filament\Resources\ExamTypes\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\ExamTypes\ExamTypeResource;
use Filament\Resources\Pages\CreateRecord;
class CreateExamType extends CreateRecord {
     protected static string $resource=ExamTypeResource::class;
      protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
}
 
    protected function afterCreate(): void
    {
        AuditEvent::record(
            'exam_type.created',
            $this->record,
            $this->record->only(['name', 'is_active']),
        );
    }
}
