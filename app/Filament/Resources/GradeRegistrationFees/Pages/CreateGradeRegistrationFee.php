<?php

namespace App\Filament\Resources\GradeRegistrationFees\Pages;

use App\Filament\Resources\GradeRegistrationFees\GradeRegistrationFeeResource;
use App\Models\AuditEvent;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\QueryException;

class CreateGradeRegistrationFee extends CreateRecord
{
    protected static string $resource = GradeRegistrationFeeResource::class;
    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        return $data;
    }

    protected function afterCreate(): void
    {
        AuditEvent::record('grade_registration_fee.configured', $this->record, [
            'grade_id' => $this->record->grade_id,
            'academic_year_id' => $this->record->academic_year_id,
            'amount' => $this->record->amount,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
