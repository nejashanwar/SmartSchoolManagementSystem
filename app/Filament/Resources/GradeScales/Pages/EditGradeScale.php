<?php
namespace App\Filament\Resources\GradeScales\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\GradeScales\GradeScaleResource;
use Filament\Resources\Pages\EditRecord;
class EditGradeScale extends EditRecord { 
    protected static string $resource=GradeScaleResource::class;
     protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
} 
    protected array $auditOldValues = [];

    protected function beforeSave(): void
    {
        $this->auditOldValues = $this->getRecord()->only(['label', 'min_percentage', 'max_percentage', 'sort_order', 'is_active']);
    }

    protected function afterSave(): void
    {
        AuditEvent::record(
            'grade_scale.updated',
            $this->getRecord(),
            [
                'before' => $this->auditOldValues,
                'after' => $this->getRecord()->only(['label', 'min_percentage', 'max_percentage', 'sort_order', 'is_active']),
            ],
        );
    }
}
