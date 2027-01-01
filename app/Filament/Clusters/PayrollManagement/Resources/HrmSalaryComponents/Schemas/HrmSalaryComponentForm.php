<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrmSalaryComponentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Component Identity')
                ->schema([
                    TextInput::make('code')
                        ->label('Salary Component Code')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Generated automatically on save')
                        ->helperText('The system generates a unique code automatically.'),


                    TextInput::make('name')
                        ->placeholder('e.g. Basic Salary, Transport Allowance, Pension')
                        ->helperText('Enter the name of this earning, deduction or employer contribution.')
                        ->required()
                        ->validationMessages(['required' => 'Please enter the salary component name.'])
                        ->maxLength(150),

                    Select::make('component_type')
                        ->placeholder('Choose component type')
                        ->helperText('Choose whether this component is an earning, deduction or employer contribution.')
                        ->validationMessages(['required' => 'Please select a component type.'])
                        ->options([
                            'earning' => 'Earning',
                            'deduction' => 'Deduction',
                            'employer_contribution' => 'Employer Contribution',
                        ])
                        ->required(),

                    Textarea::make('description')
                        ->placeholder('Explain the purpose or use of this salary component')
                        ->helperText('Optional description for payroll administrators.')
                        ->rows(2)
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Calculation Configuration')
                ->schema([
                    Select::make('calculation_type')
                        ->options([
                            'fixed' => 'Fixed Amount',
                            'percentage' => 'Percentage',
                            'formula' => 'Formula',
                            'one_time' => 'One-time Amount',
                        ])
                        ->default('fixed')
                        ->placeholder('Choose calculation method')
                        ->helperText('Select how the component amount is determined. Additional fields depend on this choice.')
                        ->required()
                        ->validationMessages(['required' => 'Please select a calculation type.'])
                        ->live(),

                    Select::make('frequency')
                        ->options([
                            'monthly' => 'Monthly',
                            'weekly' => 'Weekly',
                            'daily' => 'Daily',
                            'one_time' => 'One Time',
                        ])
                        ->default('monthly')
                        ->placeholder('Choose payment frequency')
                        ->helperText('Select how often this component is applied to payroll.')
                        ->required()
                        ->validationMessages(['required' => 'Please select the component frequency.']),

                    TextInput::make('default_amount')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->prefix('ETB')
                        ->placeholder('Enter default amount')
                        ->helperText('Enter the fixed amount in ETB. This field is shown for fixed and one-time components.')
                        ->validationMessages([
                            'numeric' => 'Default amount must be a valid number.',
                            'min' => 'Default amount cannot be negative.',
                        ])
                        ->visible(fn ($get) => in_array($get('calculation_type'), ['fixed', 'one_time'], true)),

                    TextInput::make('percentage_rate')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->placeholder('Enter percentage from 0 to 100')
                        ->helperText('Enter the percentage rate used to calculate this component.')
                        ->validationMessages([
                            'required' => 'Please enter the percentage rate for this calculation type.',
                            'numeric' => 'Percentage rate must be a valid number.',
                            'min' => 'Percentage rate cannot be negative.',
                            'max' => 'Percentage rate cannot exceed 100%.',
                        ])
                        ->visible(fn ($get) => $get('calculation_type') === 'percentage')
                        ->required(fn ($get) => $get('calculation_type') === 'percentage'),

                    TextInput::make('calculation_basis')
                        ->maxLength(100)
                        ->placeholder('basic_salary, gross_salary, etc.')
                        ->helperText('For percentage calculations, specify the salary value used as the calculation base.'),

                    Select::make('formula_config.operation')
                        ->label('Formula Operation')
                        ->options([
                            'percent_of_basic' => 'Percentage of Basic Salary',
                            'percent_of_gross' => 'Percentage of Gross Salary',
                            'unpaid_leave_daily' => 'Unpaid Leave Daily Deduction',
                            'absence_daily' => 'Absence Daily Deduction',
                        ])
                        ->placeholder('Choose a formula operation')
                        ->helperText('Select the formula used to calculate this component.')
                        ->validationMessages(['required' => 'Please select a formula operation.'])
                        ->visible(fn ($get) => $get('calculation_type') === 'formula')
                        ->required(fn ($get) => $get('calculation_type') === 'formula')
                        ->live(),

                    TextInput::make('formula_config.rate')
                        ->label('Formula Percentage Rate')
                        ->numeric()
                        ->minValue(0.01)
                        ->maxValue(100)
                        ->suffix('%')
                        ->placeholder('Enter formula rate')
                        ->helperText('Percentage rate used by the selected formula.')
                        ->validationMessages([
                            'numeric' => 'Formula rate must be a valid number.',
                            'min' => 'Formula rate must be greater than zero.',
                            'max' => 'Formula rate cannot exceed 100%.',
                        ])
                        ->visible(fn ($get) =>
                            $get('calculation_type') === 'formula'
                            && in_array($get('formula_config.operation'), ['percent_of_basic', 'percent_of_gross'], true)
                        ),

                    TextInput::make('formula_config.daily_divisor')
                        ->label('Daily Divisor')
                        ->numeric()
                        ->minValue(0.01)
                        ->placeholder('e.g. 30')
                        ->helperText('Enter the divisor used to calculate the daily deduction.')
                        ->validationMessages([
                            'numeric' => 'Daily divisor must be a valid number.',
                            'min' => 'Daily divisor must be greater than zero.',
                        ])
                        ->visible(fn ($get) =>
                            $get('calculation_type') === 'formula'
                            && in_array($get('formula_config.operation'), ['unpaid_leave_daily', 'absence_daily'], true)
                        ),

                    KeyValue::make('formula_config.parameters')
                        ->label('Additional Formula Parameters')
                        ->helperText('Optional key-value parameters used by the configured formula. Only add values required by your formula setup.')
                        ->visible(fn ($get) => $get('calculation_type') === 'formula')
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Payroll Treatment & Effective Dates')
                ->schema([
                    Toggle::make('is_taxable')
                        ->helperText('Enable if this component is included in taxable income.')
                        ->default(false),
                    Toggle::make('is_pensionable')
                        ->helperText('Enable if this component is included in pension calculations.')
                        ->default(false),
                    Toggle::make('affects_net_salary')
                        ->helperText('Enable if this component changes the employee net salary.')
                        ->default(true),
                    Toggle::make('requires_approval')
                        ->helperText('Enable if this component requires approval under the existing workflow.')
                        ->default(false),

                    DatePicker::make('effective_from')
                        ->placeholder('Select start date')
                        ->helperText('Date from which this component becomes effective.')
                        ->native(false),
                    DatePicker::make('effective_until')
                        ->placeholder('Select end date (optional)')
                        ->helperText('Optional end date. It cannot be earlier than the effective start date.')
                        ->validationMessages(['after_or_equal' => 'The end date must be on or after the start date.'])
                        ->native(false)
                        ->afterOrEqual('effective_from'),
                ])->columns(2),
        ]);
    }
}
