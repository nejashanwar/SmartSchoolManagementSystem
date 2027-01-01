<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\HrmSalaryStructureResource;
use App\Models\HrmSalaryStructure;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditHrmSalaryStructure extends EditRecord
{
    protected static string $resource = HrmSalaryStructureResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var HrmSalaryStructure $record */
        return app(HrmPayrollService::class)->saveStructure($data, $record);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
