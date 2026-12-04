<?php

namespace App\Filament\Resources\GradeMonthlyFees\Pages;

use App\Filament\Resources\GradeMonthlyFees\GradeMonthlyFeeResource;
use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\GradeMonthlyFee;
use App\Services\ConfigureGradeMonthlyFee;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateGradeMonthlyFee extends CreateRecord
{
    protected static string $resource = GradeMonthlyFeeResource::class;

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        $grade = Grade::query()->findOrFail($data['grade_id']);
        $academicYear = AcademicYear::query()->findOrFail($data['academic_year_id']);

        return app(ConfigureGradeMonthlyFee::class)->handle(
            $grade,
            $academicYear,
            [
                'monthly_amount' => $data['monthly_amount'],
                'effective_from' => \Carbon\CarbonImmutable::parse($data['effective_from'])->toDateString(),
                'effective_until' => filled($data['effective_until'] ?? null)
                    ? \Carbon\CarbonImmutable::parse($data['effective_until'])->toDateString()
                    : null,
            ],
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
