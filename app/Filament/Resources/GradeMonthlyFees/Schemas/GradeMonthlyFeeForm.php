<?php

namespace App\Filament\Resources\GradeMonthlyFees\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GradeMonthlyFeeForm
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

            TextInput::make('monthly_amount')
                ->label('Monthly Fee Amount (ETB)')
                ->numeric()
                ->required()
                ->minValue(0.01)
                ->step('0.01')
                ->prefix('ETB'),

            DatePicker::make('effective_from')
                ->label('Effective From')
                ->required()
                ->native(false)
                ->helperText('Must be the first day of a month.'),

            DatePicker::make('effective_until')
                ->label('Effective Until')
                ->native(false)
                ->afterOrEqual('effective_from')
                ->helperText('Optional. If entered, it must be the last day of a month.'),
        ]);
    }
}
