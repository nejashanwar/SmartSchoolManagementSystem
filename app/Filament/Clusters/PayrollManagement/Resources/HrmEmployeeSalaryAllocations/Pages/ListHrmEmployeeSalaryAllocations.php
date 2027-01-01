<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\HrmEmployeeSalaryAllocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHrmEmployeeSalaryAllocations extends ListRecords
{
    protected static string $resource = HrmEmployeeSalaryAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
