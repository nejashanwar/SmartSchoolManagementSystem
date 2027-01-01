<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\HrmPayrollBudgetResource;
use App\Models\HrmPayrollBudget;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditHrmPayrollBudget extends EditRecord
{
    protected static string $resource = HrmPayrollBudgetResource::class;


protected function mutateFormDataBeforeFill(array $data): array
{
    $data['departments'] = $this->getRecord()
        ->departmentBudgets()
        ->with('department')
        ->orderBy('id')
        ->get()
        ->map(fn ($allocation) => [
            'department_id' => $allocation->department_id,
            'allocated_amount' => $allocation->allocated_amount,
            'notes' => $allocation->notes,
        ])
        ->all();

    return $data;
}
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(HrmPayrollService::class)->saveBudget(
            $data,
            $record instanceof HrmPayrollBudget ? $record : null,
        );
    }
}
