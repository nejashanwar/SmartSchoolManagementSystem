<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\HrmSalaryGradeResource;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateHrmSalaryGrade extends CreateRecord
{
    protected static string $resource = HrmSalaryGradeResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(HrmPayrollService::class)->saveGrade($data);
    }
}
