<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Tables;

use App\Services\HrmPayrollService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HrmEmployeeSalaryAllocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period.name')
                    ->label('Payroll Period')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee.employee_number')
                    ->label('Employee No.')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('employee.full_name')
                    ->label('Employee')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('department.name')
                    ->label('Department')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('basic_salary')
                    ->label('Basic Salary')
                    ->money('ETB')
                    ->sortable(),

                TextColumn::make('estimated_earnings')
                    ->label('Earnings')
                    ->money('ETB')
                    ->toggleable(),

                TextColumn::make('estimated_deductions')
                    ->label('Deductions')
                    ->money('ETB')
                    ->toggleable(),

                TextColumn::make('estimated_net_salary')
                    ->label('Net Salary')
                    ->money('ETB')
                    ->sortable(),

                TextColumn::make('budget_cost_amount')
                    ->label('Budget Cost')
                    ->money('ETB')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'info',
                        'hr_review' => 'warning',
                        'finance_verification' => 'primary',
                        'management_approval' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('preparer.name')
                    ->label('Prepared By')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('hrReviewer.name')
                    ->label('HR Reviewed By')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('financeVerifier.name')
                    ->label('Finance Verified By')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('approver.name')
                    ->label('Approved By')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        'hr_review' => 'HR Review',
                        'finance_verification' => 'Finance Verification',
                        'management_approval' => 'Management Approval',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        'cancelled' => 'Cancelled',
                    ]),

                SelectFilter::make('payroll_period_id')
                    ->label('Payroll Period')
                    ->relationship('period', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('department_id')
                    ->label('Department')
                    ->relationship('department', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('submit')
                    ->label('Submit for HR Review')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'draft')
                    ->action(fn ($record) => app(HrmPayrollService::class)
                        ->advanceAllocation($record, 'submit')),

                Action::make('hr_review')
                    ->label('HR Review')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'submitted')
                    ->action(fn ($record) => app(HrmPayrollService::class)
                        ->advanceAllocation($record, 'hr_review')),

                Action::make('finance_verify')
                    ->label('Finance Verification')
                    ->icon('heroicon-o-banknotes')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'hr_review')
                    ->action(fn ($record) => app(HrmPayrollService::class)
                        ->advanceAllocation($record, 'finance_verify')),

                Action::make('management_approve')
                    ->label('Management Approval')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn ($record) => $record->status === 'finance_verification')
                    ->action(fn ($record) => app(HrmPayrollService::class)
                        ->advanceAllocation($record, 'approve')),

                EditAction::make()
                    ->visible(fn ($record) => in_array($record->status, ['draft', 'rejected'], true)),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No employee salary allocations')
            ->emptyStateDescription('Create an allocation after the payroll period budget and employee salary assignment are ready.');
    }
}
