<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HrmSalaryStructureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                        ->label('Structure Code')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Generated automatically on save')
                        ->helperText('The system generates a unique code automatically.'),


            TextInput::make('name')
                ->label('Structure Name')
                ->placeholder('e.g. Teaching Staff Monthly Salary')
                ->helperText('Enter a descriptive name for this salary structure.')
                ->required()
                ->validationMessages(['required' => 'Please enter the salary structure name.'])
                ->maxLength(150),

            Select::make('salary_grade_id')
                ->label('Salary Grade')
                ->relationship('salaryGrade', 'name')
                ->searchable()
                ->preload()
                ->placeholder('Select a salary grade (optional)')
                ->helperText('Optionally link this structure to a salary grade.')
                ->nullable(),

            Select::make('currency')
                ->options([
                    'ETB' => 'ETB - Ethiopian Birr',
                ])
                ->default('ETB')
                ->placeholder('Select currency')
                ->helperText('The currency used for salaries in this structure.')
                ->required()
                ->validationMessages(['required' => 'Please select a currency.']),

            Select::make('payment_frequency')
                ->options([
                    'monthly' => 'Monthly',
                    'weekly' => 'Weekly',
                    'daily' => 'Daily',
                ])
                ->default('monthly')
                ->placeholder('Select payment frequency')
                ->helperText('Choose how frequently employees under this structure are paid.')
                ->required()
                ->validationMessages(['required' => 'Please select the payment frequency.']),

            Textarea::make('description')
                ->placeholder('Describe the purpose, employee group or terms of this structure')
                ->helperText('Optional notes describing how this salary structure is intended to be used.')
                ->rows(3)
                ->columnSpanFull(),
        ])->columns(2);
    }
}
