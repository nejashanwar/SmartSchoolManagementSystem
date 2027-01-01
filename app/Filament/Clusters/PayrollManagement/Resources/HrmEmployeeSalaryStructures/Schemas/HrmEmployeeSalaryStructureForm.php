<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Schemas;

use App\Models\HrmEmployee;
use App\Models\HrmSalaryStructure;
use App\Models\HrmSalaryStructureVersion;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class HrmEmployeeSalaryStructureForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Employee and Salary Structure')
                ->description('Assign an approved salary structure version to one employee.')
                ->columns(2)
                ->schema([
                    Select::make('employee_id')
                        ->label('Employee')
                        ->relationship(
                            name: 'employee',
                            titleAttribute: 'employee_number',
                            modifyQueryUsing: fn (Builder $query) => $query
                                ->whereIn('employment_status', ['active', 'on_leave'])
                                ->orderBy('employee_number')
                        )
                        ->getOptionLabelFromRecordUsing(fn (HrmEmployee $record) =>
                            $record->employee_number . ' — ' . $record->full_name
                        )
                        ->searchable(['employee_number', 'first_name', 'middle_name', 'last_name'])
                        ->preload()
                        ->placeholder('Search by employee number or name')
                        ->helperText('Choose an active employee or an employee currently on leave.')
                        ->required()
                        ->validationMessages(['required' => 'Please select an employee.']),

                    Select::make('salary_structure_id')
                        ->label('Salary Structure')
                        ->options(fn () => HrmSalaryStructure::query()
                            ->where('status', 'active')
                            ->orderBy('name')
                            ->pluck('name', 'id'))
                        ->searchable()
                        ->preload()
                        ->placeholder('Choose an active salary structure')
                        ->helperText('Only active salary structures are available. Selecting a different structure clears the version selection.')
                        ->live()
                        ->required()
                        ->validationMessages(['required' => 'Please select a salary structure.'])
                        ->afterStateUpdated(fn (callable $set) =>
                            $set('salary_structure_version_id', null)
                        ),

                    Select::make('salary_structure_version_id')
                        ->label('Approved Structure Version')
                        ->options(fn (callable $get) => HrmSalaryStructureVersion::query()
                            ->where('salary_structure_id', $get('salary_structure_id'))
                            ->whereIn('status', ['approved', 'active'])
                            ->orderByDesc('version_number')
                            ->get()
                            ->mapWithKeys(fn ($version) => [
                                $version->id => 'Version ' . $version->version_number
                                    . ' — Basic Salary: ' . number_format((float) $version->basic_salary, 2)
                                    . ' ETB — From ' . $version->effective_from?->format('Y-m-d'),
                            ]))
                        ->searchable()
                        ->placeholder('Choose an approved version')
                        ->helperText('Select an approved or active version belonging to the chosen salary structure.')
                        ->required()
                        ->validationMessages(['required' => 'Please select an approved salary structure version.'])
                        ->disabled(fn (callable $get) => blank($get('salary_structure_id'))),

                    DatePicker::make('effective_from')
                        ->label('Effective From')
                        ->required()
                        ->placeholder('Select assignment start date')
                        ->helperText('Date when this salary structure assignment becomes effective.')
                        ->validationMessages(['required' => 'Please select the effective start date.'])
                        ->native(false),

                    DatePicker::make('effective_until')
                        ->label('Effective Until')
                        ->native(false)
                        ->afterOrEqual('effective_from')
                        ->placeholder('Select end date (optional)')
                        ->helperText('Leave empty if the assignment has no planned end date. If entered, it must not be before the start date.')
                        ->validationMessages(['after_or_equal' => 'The end date must be on or after the start date.']),

                    Textarea::make('notes')
                        ->label('Assignment Notes')
                        ->placeholder('Enter any relevant notes about this employee salary assignment')
                        ->helperText('Optional notes for administrators and reviewers.')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
