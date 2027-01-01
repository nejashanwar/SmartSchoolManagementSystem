<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\HrmEmployeeSalaryStructureResource;
use App\Models\HrmEmployeeSalaryStructure;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditHrmEmployeeSalaryStructure extends EditRecord
{
    protected static string $resource = HrmEmployeeSalaryStructureResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(HrmPayrollService::class)->saveEmployeeSalaryStructure(
            $data,
            $record instanceof HrmEmployeeSalaryStructure ? $record : null,
        );
    }
}
