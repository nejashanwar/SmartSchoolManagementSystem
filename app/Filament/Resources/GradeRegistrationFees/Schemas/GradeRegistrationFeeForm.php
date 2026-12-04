<?php

namespace App\Filament\Resources\GradeRegistrationFees\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GradeRegistrationFeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('grade_id')
                ->label('Grade')
                ->relationship('grade', 'name')
                ->searchable()
                ->preload()
                ->required(),

            Select::make('academic_year_id')
                ->label('Academic Year')
                ->relationship('academicYear', 'name')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('amount')
                ->label('Annual Registration Fee (ETB)')
                ->numeric()
                ->required()
                ->minValue(0)
                ->step('0.01')
                ->prefix('ETB')
                ->helperText('One registration fee per grade and academic year.'),
        ]);
    }
}
