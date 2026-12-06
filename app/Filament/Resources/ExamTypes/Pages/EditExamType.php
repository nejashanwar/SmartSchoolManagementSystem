<?php
namespace App\Filament\Resources\ExamTypes\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\ExamTypes\ExamTypeResource;
use Filament\Resources\Pages\EditRecord;
class EditExamType extends EditRecord { 
    protected static string $resource=ExamTypeResource::class; 
     protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
}
    
    protected array $auditOldValues = [];

    protected function beforeSave(): void
    {
        $this->auditOldValues = $this->getRecord()->only(['name', 'is_active']);
    }

    protected function afterSave(): void
    {
        AuditEvent::record(
            'exam_type.updated',
            $this->getRecord(),
            [
                'before' => $this->auditOldValues,
                'after' => $this->getRecord()->only(['name', 'is_active']),
            ],
        );
    }
}
