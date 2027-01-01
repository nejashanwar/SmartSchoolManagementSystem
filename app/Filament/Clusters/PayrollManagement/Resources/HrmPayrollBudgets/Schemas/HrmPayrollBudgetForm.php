<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Schemas;

use App\Models\HrmDepartment;
use App\Models\HrmPayrollBudget;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

class HrmPayrollBudgetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('payroll_period_id')
                ->label('Payroll Period')
                ->relationship('period', 'name')
                ->searchable()
                ->preload()
                ->placeholder('Choose the payroll period for this budget')
                ->helperText('Select the payroll period this budget will cover. Each period can have one payroll budget.')
                ->required()
                ->unique(
                    table: HrmPayrollBudget::class,
                    column: 'payroll_period_id',
                    ignoreRecord: true,
                )
                ->validationMessages([
                    'required' => 'Please select a payroll period.',
                    'unique' => 'A payroll budget already exists for this period.',
                ])
                ->disabled(fn (?HrmPayrollBudget $record): bool =>
                    $record !== null
                    && ! in_array($record->status, ['draft', 'submitted'], true)
                ),

            TextInput::make('total_budget')
                ->label('Total Payroll Budget')
                ->numeric()
                ->minValue(0.01)
                ->step(0.01)
                ->placeholder('Enter total budget amount')
                ->helperText('Enter the overall payroll budget in Ethiopian Birr (ETB). The amount must be greater than zero.')
                ->required()
                ->prefix('ETB')
                ->validationMessages([
                    'required' => 'Please enter the total payroll budget.',
                    'numeric' => 'The total payroll budget must be a valid number.',
                    'min' => 'The total payroll budget must be greater than zero.',
                ])
                ->disabled(fn (?HrmPayrollBudget $record): bool =>
                    $record !== null
                    && ! in_array($record->status, ['draft', 'submitted'], true)
                ),

            Select::make('budget_basis')
                ->label('Budget Calculation Basis')
                ->options([
                    'gross_salary' => 'Gross Salary',
                    'total_employer_cost' => 'Total Employer Cost',
                ])
                ->default('total_employer_cost')
                ->placeholder('Select how the budget should be calculated')
                ->helperText('Gross Salary covers employee gross pay. Total Employer Cost includes employer-side costs as well.')
                ->required()
                ->validationMessages([
                    'required' => 'Please select the budget calculation basis.',
                ])
                ->disabled(fn (?HrmPayrollBudget $record): bool =>
                    $record !== null
                    && ! in_array($record->status, ['draft', 'submitted'], true)
                ),

            Repeater::make('departments')
                ->label('Department Budget Allocations')
                ->schema([
                    Select::make('department_id')
                        ->label('Department')
                        ->options(fn () => HrmDepartment::query()
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()
                        )
                        ->searchable()
                        ->preload()
                        ->placeholder('Choose a department')
                        ->helperText('Select a department to receive part of this payroll budget.')
                        ->required()
                        ->distinct()
                        ->validationMessages([
                            'required' => 'Please select a department.',
                            'distinct' => 'This department has already been added.',
                        ]),

                    TextInput::make('allocated_amount')
                        ->label('Allocated Amount')
                        ->numeric()
                        ->minValue(0.01)
                        ->step(0.01)
                        ->prefix('ETB')
                        ->placeholder('Enter allocated amount')
                        ->helperText('Enter the amount allocated to this department. It must be greater than zero.')
                        ->required()
                        ->validationMessages([
                            'required' => 'Please enter the allocated amount.',
                            'numeric' => 'The allocated amount must be a valid number.',
                            'min' => 'The allocated amount must be greater than zero.',
                        ]),

                    Textarea::make('notes')
                        ->label('Department Notes')
                        ->rows(2)
                        ->placeholder('Optional notes about this department allocation')
                        ->helperText('Add any explanation or restrictions for this department allocation.')
                        ->maxLength(2000),
                ])
                ->columns(2)
                ->defaultItems(0)
                ->addActionLabel('Add Department Allocation')
                ->collapsible()
                ->columnSpanFull()
                ->disabled(fn (?HrmPayrollBudget $record): bool =>
                    $record !== null
                    && ! in_array($record->status, ['draft', 'submitted'], true)
                ),

            Textarea::make('notes')
                ->label('Finance Notes')
                ->rows(3)
                ->placeholder('Enter any overall payroll budget notes')
                ->helperText('Optional notes for reviewers about the purpose, assumptions or details of this budget.')
                ->maxLength(5000)
                ->columnSpanFull()
                ->disabled(fn (?HrmPayrollBudget $record): bool =>
                    $record !== null
                    && ! in_array($record->status, ['draft', 'submitted'], true)
                ),
        ]);
    }
}
