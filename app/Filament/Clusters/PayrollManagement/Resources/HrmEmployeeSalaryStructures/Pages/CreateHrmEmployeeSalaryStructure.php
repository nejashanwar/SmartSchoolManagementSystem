<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\HrmEmployeeSalaryStructureResource;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHrmEmployeeSalaryStructure extends CreateRecord
{
    protected static string $resource = HrmEmployeeSalaryStructureResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HrmPayrollService::class)->saveEmployeeSalaryStructure($data);
    }
}
