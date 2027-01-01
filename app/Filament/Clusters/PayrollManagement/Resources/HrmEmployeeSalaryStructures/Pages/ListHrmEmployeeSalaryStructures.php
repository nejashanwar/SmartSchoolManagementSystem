<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\HrmEmployeeSalaryStructureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHrmEmployeeSalaryStructures extends ListRecords
{
    protected static string $resource = HrmEmployeeSalaryStructureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
