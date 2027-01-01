<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\HrmPayrollBudgetResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHrmPayrollBudgets extends ListRecords
{
    protected static string $resource = HrmPayrollBudgetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
