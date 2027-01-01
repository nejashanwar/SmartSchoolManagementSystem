<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\HrmSalaryComponentResource;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHrmSalaryComponent extends CreateRecord
{
    protected static string $resource = HrmSalaryComponentResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HrmPayrollService::class)->saveComponent($data);
    }
}
