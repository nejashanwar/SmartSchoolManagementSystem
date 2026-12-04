<?php
namespace App\Filament\Resources\ExamTypes\Pages;
use App\Filament\Resources\ExamTypes\ExamTypeResource;
use Filament\Resources\Pages\EditRecord;
class EditExamType extends EditRecord { 
    protected static string $resource=ExamTypeResource::class; 
     protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
}
    }
