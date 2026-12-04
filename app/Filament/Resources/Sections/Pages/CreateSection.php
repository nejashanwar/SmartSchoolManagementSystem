<?php
namespace App\Filament\Resources\Sections\Pages;
use App\Filament\Resources\Sections\SectionResource;
use Filament\Resources\Pages\CreateRecord;
class CreateSection extends CreateRecord { 
    protected static string $resource=SectionResource::class;
     protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
} }
