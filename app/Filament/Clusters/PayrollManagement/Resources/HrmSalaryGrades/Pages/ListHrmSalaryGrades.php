<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\HrmSalaryGradeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHrmSalaryGrades extends ListRecords
{
    protected static string $resource = HrmSalaryGradeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
