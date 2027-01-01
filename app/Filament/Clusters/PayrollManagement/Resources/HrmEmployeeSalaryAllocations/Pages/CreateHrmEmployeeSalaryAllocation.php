<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\HrmEmployeeSalaryAllocationResource;
use App\Models\HrmEmployeeSalaryAllocation;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHrmEmployeeSalaryAllocation extends CreateRecord
{
    protected static string $resource = HrmEmployeeSalaryAllocationResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HrmPayrollService::class)->allocateEmployee($data);
    }
}
