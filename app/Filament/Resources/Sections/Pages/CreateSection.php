<?php
namespace App\Filament\Resources\Sections\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\Sections\SectionResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSection extends CreateRecord { 
    protected static string $resource=SectionResource::class;
     protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
} 
    protected function afterCreate(): void
    {
        AuditEvent::record(
            'section.created',
            $this->record,
            $this->record->only(['academic_year_id', 'grade_id', 'name', 'capacity', 'is_active']),
        );
    }
}
