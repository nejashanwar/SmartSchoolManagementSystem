<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Tables;

use App\Models\HrmEmployeeSalaryStructure;
use App\Services\HrmPayrollService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HrmEmployeeSalaryStructuresTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'employee',
                'salaryStructure',
                'salaryStructureVersion',
                'assigner',
                'approver',
            ]))
            ->columns([
                TextColumn::make('employee.employee_number')
                    ->label('Employee No.')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->searchable(['first_name', 'middle_name', 'last_name'])
                    ->sortable(),

                TextColumn::make('salaryStructure.name')
                    ->label('Salary Structure')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('salaryStructureVersion.version_number')
                    ->label('Version')
                    ->sortable(),

                TextColumn::make('salaryStructureVersion.basic_salary')
                    ->label('Basic Salary')
                    ->money('ETB')
                    ->sortable(),

                TextColumn::make('effective_from')
                    ->date()
                    ->sortable(),

                TextColumn::make('effective_until')
                    ->date()
                    ->placeholder('Open-ended')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active', 'approved' => 'success',
                        'pending_approval' => 'warning',
                        'ended', 'cancelled' => 'gray',
                        default => 'info',
                    }),

                TextColumn::make('assigner.name')
                    ->label('Assigned By')
                    ->toggleable(),

                TextColumn::make('approver.name')
                    ->label('Approved By')
                    ->toggleable(),

                TextColumn::make('approved_at')
                    ->dateTime()
                    ->placeholder('Not approved')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'pending_approval' => 'Pending Approval',
                        'approved' => 'Approved',
                        'active' => 'Active',
                        'ended' => 'Ended',
                        'cancelled' => 'Cancelled',
                    ]),

                SelectFilter::make('salary_structure_id')
                    ->label('Salary Structure')
                    ->relationship('salaryStructure', 'name'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve Assignment')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Employee Salary Assignment')
                    ->modalDescription('This will activate the assignment if its effective date has started; otherwise it will be approved for its future effective date.')
                    ->visible(fn (HrmEmployeeSalaryStructure $record) =>
                        in_array($record->status, ['draft', 'pending_approval'], true)
                        && auth()->user()?->can('Approve:HrmEmployeeSalaryStructure')
                    )
                    ->action(fn (HrmEmployeeSalaryStructure $record) =>
                        app(HrmPayrollService::class)->approveEmployeeSalaryStructure($record)
                    ),

                EditAction::make()
                    ->visible(fn (HrmEmployeeSalaryStructure $record) =>
                        $record->status === 'draft'
                        && auth()->user()?->can('Update:HrmEmployeeSalaryStructure')
                    ),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No employee salary assignments')
            ->emptyStateDescription('Create an assignment after an approved salary structure version is available.');
    }
}
