<?php

namespace App\Filament\Resources\GradeMonthlyFees\Pages;

use App\Filament\Resources\GradeMonthlyFees\GradeMonthlyFeeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGradeMonthlyFees extends ListRecords
{
    protected static string $resource = GradeMonthlyFeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Configure Monthly Fee'),
        ];
    }
}
