<?php
namespace App\Filament\Resources\Sections\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\Sections\SectionResource;
use Filament\Resources\Pages\EditRecord;
class EditSection extends EditRecord {
     protected static string $resource=SectionResource::class;
      protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
} 
    protected array $auditOldValues = [];

    protected function beforeSave(): void
    {
        $this->auditOldValues = $this->getRecord()->only(['academic_year_id', 'grade_id', 'name', 'capacity', 'is_active']);
    }

    protected function afterSave(): void
    {
        AuditEvent::record(
            'section.updated',
            $this->getRecord(),
            [
                'before' => $this->auditOldValues,
                'after' => $this->getRecord()->only(['academic_year_id', 'grade_id', 'name', 'capacity', 'is_active']),
            ],
        );
    }
}
