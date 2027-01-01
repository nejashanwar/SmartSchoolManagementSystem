<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Pages;

use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\HrmSalaryGradeResource;
use App\Models\HrmSalaryGrade;
use App\Services\HrmPayrollService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditHrmSalaryGrade extends EditRecord
{
    protected static string $resource = HrmSalaryGradeResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var HrmSalaryGrade $record */
        return app(HrmPayrollService::class)->saveGrade($data, $record);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
