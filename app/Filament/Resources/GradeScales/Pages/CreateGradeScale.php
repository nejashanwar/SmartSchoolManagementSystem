<?php
namespace App\Filament\Resources\GradeScales\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\GradeScales\GradeScaleResource;
use Filament\Resources\Pages\CreateRecord;
class CreateGradeScale extends CreateRecord { 
    
protected static string $resource=GradeScaleResource::class;
 protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
} 
    protected function afterCreate(): void
    {
        AuditEvent::record(
            'grade_scale.created',
            $this->record,
            $this->record->only(['label', 'min_percentage', 'max_percentage', 'sort_order', 'is_active']),
        );
    }
}
