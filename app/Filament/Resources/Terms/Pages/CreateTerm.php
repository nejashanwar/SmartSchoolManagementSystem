<?php
namespace App\Filament\Resources\Terms\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\Terms\TermResource;
use Filament\Resources\Pages\CreateRecord;
class CreateTerm extends CreateRecord {
     protected static string $resource=TermResource::class; 
     protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
}
     
    protected function afterCreate(): void
    {
        AuditEvent::record(
            'term.created',
            $this->record,
            $this->record->only(['academic_year_id', 'name', 'sort_order', 'starts_on', 'ends_on', 'is_active']),
        );
    }
}
