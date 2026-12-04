<?php
namespace App\Filament\Resources\Terms\Pages;
use App\Filament\Resources\Terms\TermResource;
use Filament\Resources\Pages\EditRecord;
class EditTerm extends EditRecord {
    
protected static string $resource=TermResource::class;
 protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
}
 }
