<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\HrmEmployeeSalaryAllocationResource;
use App\Models\HrmEmployeeSalaryAllocation;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditHrmEmployeeSalaryAllocation extends EditRecord
{
    protected static string $resource = HrmEmployeeSalaryAllocationResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(HrmPayrollService::class)->allocateEmployee(
            $data,
            $record,
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
