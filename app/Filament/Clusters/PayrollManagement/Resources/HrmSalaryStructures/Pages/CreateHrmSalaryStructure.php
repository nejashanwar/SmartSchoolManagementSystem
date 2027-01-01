<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\HrmSalaryStructureResource;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHrmSalaryStructure extends CreateRecord
{
    protected static string $resource = HrmSalaryStructureResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HrmPayrollService::class)->saveStructure($data);
    }
}
