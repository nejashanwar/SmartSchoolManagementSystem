<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\HrmSalaryStructureResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHrmSalaryStructures extends ListRecords
{
    protected static string $resource = HrmSalaryStructureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
