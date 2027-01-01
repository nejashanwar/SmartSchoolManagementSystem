<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Schemas;

use App\Models\HrmEmployee;
use App\Models\HrmEmployeeSalaryStructure;
use App\Models\HrmPayrollPeriod;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class HrmEmployeeSalaryAllocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Payroll Allocation Details')
                    ->description('Select the payroll period, employee and approved salary assignment.')
                    ->columns(2)
                    ->schema([
                        Select::make('payroll_period_id')
                            ->label('Payroll Period')
                            ->options(fn () => HrmPayrollPeriod::query()
                                ->whereIn('status', ['draft', 'open'])
                                ->orderByDesc('starts_on')
                                ->get()
                                ->mapWithKeys(fn ($period) => [
                                    $period->id => $period->name . ' (' . $period->code . ')',
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->placeholder('Choose an open payroll period')
                            ->helperText('Select the draft or open payroll period for this employee allocation.')
                            ->validationMessages(['required' => 'Please select a payroll period.'])
                            ->native(false),

                        Select::make('employee_id')
                            ->label('Employee')
                            ->options(fn () => HrmEmployee::query()
                                ->whereIn('employment_status', ['active', 'on_leave'])
                                ->orderBy('employee_number')
                                ->get()
                                ->mapWithKeys(fn ($employee) => [
                                    $employee->id => $employee->employee_number . ' — ' . $employee->full_name,
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->required()
                            ->placeholder('Search and select an employee')
                            ->helperText('Choose an active employee or an employee currently on leave. This selection filters the available salary assignments.')
                            ->validationMessages(['required' => 'Please select an employee.'])
                            ->native(false),

                        Select::make('employee_salary_structure_id')
                            ->label('Approved Employee Salary Assignment')
                            ->options(function ($get) {
                                $employeeId = $get('employee_id');

                                if (! $employeeId) {
                                    return [];
                                }

                                return HrmEmployeeSalaryStructure::query()
                                    ->with(['salaryStructure', 'salaryStructureVersion'])
                                    ->where('employee_id', $employeeId)
                                    ->whereIn('status', ['approved', 'active'])
                                    ->orderByDesc('effective_from')
                                    ->get()
                                    ->mapWithKeys(fn ($assignment) => [
                                        $assignment->id => (
                                            ($assignment->salaryStructure?->name ?? 'Salary Structure')
                                            . ' — Version '
                                            . ($assignment->salaryStructureVersion?->version_number ?? '-')
                                            . ' — Effective '
                                            . $assignment->effective_from?->format('Y-m-d')
                                        ),
                                    ])
                                    ->all();
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            ->placeholder('Choose an approved employee salary assignment')
                            ->native(false)
                            ->helperText('Only approved or active salary assignments for the selected employee are available.')
                            ->validationMessages(['required' => 'Please select an approved employee salary assignment.']),

                        Textarea::make('notes')
                            ->label('Allocation Notes')
                            ->rows(3)
                            ->placeholder('Enter optional notes about this payroll allocation')
                            ->helperText('Optional context for payroll administrators. Maximum 2,000 characters.')
                            ->columnSpanFull()
                            ->maxLength(2000),
                    ]),
            ]);
    }
}
