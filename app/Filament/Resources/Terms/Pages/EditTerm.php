<?php
namespace App\Filament\Resources\Terms\Pages;

use App\Models\AuditEvent;
use App\Filament\Resources\Terms\TermResource;
use Filament\Resources\Pages\EditRecord;
class EditTerm extends EditRecord {
    
protected static string $resource=TermResource::class;
 protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
}
 
    protected array $auditOldValues = [];

    protected function beforeSave(): void
    {
        $this->auditOldValues = $this->getRecord()->only(['academic_year_id', 'name', 'sort_order', 'starts_on', 'ends_on', 'is_active']);
    }

    protected function afterSave(): void
    {
        AuditEvent::record(
            'term.updated',
            $this->getRecord(),
            [
                'before' => $this->auditOldValues,
                'after' => $this->getRecord()->only(['academic_year_id', 'name', 'sort_order', 'starts_on', 'ends_on', 'is_active']),
            ],
        );
    }
}
