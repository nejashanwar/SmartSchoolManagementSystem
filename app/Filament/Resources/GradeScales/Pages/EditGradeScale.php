<?php
namespace App\Filament\Resources\GradeScales\Pages;
use App\Filament\Resources\GradeScales\GradeScaleResource;
use Filament\Resources\Pages\EditRecord;
class EditGradeScale extends EditRecord { 
    protected static string $resource=GradeScaleResource::class;
     protected static bool $canCreateAnother=false;
protected function getRedirectUrl():string{
    return $this->getResource()::getUrl('index');
} }
