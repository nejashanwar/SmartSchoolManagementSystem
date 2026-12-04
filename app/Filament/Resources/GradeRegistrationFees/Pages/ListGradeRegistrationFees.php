<?php

namespace App\Filament\Resources\GradeRegistrationFees\Pages;

use App\Filament\Resources\GradeRegistrationFees\GradeRegistrationFeeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGradeRegistrationFees extends ListRecords
{
    protected static string $resource = GradeRegistrationFeeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Configure Registration Fee')];
    }
}
