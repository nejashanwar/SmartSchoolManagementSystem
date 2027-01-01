<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\HrmSalaryComponentResource;
use App\Models\HrmSalaryComponent;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditHrmSalaryComponent extends EditRecord
{
    protected static string $resource = HrmSalaryComponentResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var HrmSalaryComponent $record */
        return app(HrmPayrollService::class)->saveComponent($data, $record);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
