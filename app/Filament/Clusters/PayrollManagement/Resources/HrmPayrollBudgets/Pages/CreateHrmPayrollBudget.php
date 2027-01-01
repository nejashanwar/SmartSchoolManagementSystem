<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\HrmPayrollBudgetResource;
use App\Models\HrmPayrollBudget;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHrmPayrollBudget extends CreateRecord
{
    protected static string $resource = HrmPayrollBudgetResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HrmPayrollService::class)->saveBudget($data);
    }
}
