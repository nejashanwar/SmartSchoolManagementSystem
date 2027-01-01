<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class HrmSalaryGradeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                        ->label('Grade Code')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Generated automatically on save')
                        ->helperText('The system generates a unique code automatically.'),


            TextInput::make('name')
                ->label('Grade Name')
                ->placeholder('e.g. Grade 1, Senior Officer, Level A')
                ->helperText('Enter a clear name that identifies this salary grade.')
                ->required()
                ->validationMessages(['required' => 'Please enter the salary grade name.'])
                ->maxLength(150),

            TextInput::make('minimum_salary')
                ->label('Minimum Salary')
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->prefix('ETB')
                ->placeholder('Enter minimum salary')
                ->helperText('Enter the lowest salary allowed for this grade in ETB. Zero is allowed.')
                ->required()
                ->validationMessages([
                    'required' => 'Please enter the minimum salary.',
                    'numeric' => 'Minimum salary must be a valid number.',
                    'min' => 'Minimum salary cannot be negative.',
                ]),

            TextInput::make('maximum_salary')
                ->label('Maximum Salary')
                ->numeric()
                ->minValue(0)
                ->prefix('ETB')
                ->gte('minimum_salary')
                ->placeholder('Leave blank if there is no maximum')
                ->helperText('Optional upper salary limit. If entered, it must be equal to or greater than the minimum salary.')
                ->validationMessages([
                    'numeric' => 'Maximum salary must be a valid number.',
                    'min' => 'Maximum salary cannot be negative.',
                    'gte' => 'Maximum salary must be equal to or greater than minimum salary.',
                ])
                ->nullable(),

            TextInput::make('currency')
                ->default('ETB')
                ->required()
                ->length(3)
                ->helperText('Currency is set by the system and is currently Ethiopian Birr (ETB).')
                ->disabled(),

            Textarea::make('description')
                ->placeholder('Describe the salary grade, eligibility or level')
                ->helperText('Optional explanation to help administrators understand this grade.')
                ->rows(3)
                ->columnSpanFull(),

            Toggle::make('is_active')
                ->label('Active Grade')
                ->helperText('Enable this grade to make it available for use in salary structures.')
                ->default(true),
        ])->columns(2);
    }
}
