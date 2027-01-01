<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\HrmSalaryComponentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHrmSalaryComponents extends ListRecords
{
    protected static string $resource = HrmSalaryComponentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
