<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Tables;

use App\Models\HrmPayrollBudget;
use App\Services\HrmPayrollService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HrmPayrollBudgetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('period.name')
                    ->label('Payroll Period')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('period.code')
                    ->label('Period Code')
                    ->searchable(),

                TextColumn::make('total_budget')
                    ->label('Total Budget')
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('currency')
                    ->label('Currency'),

                TextColumn::make('budget_basis')
                    ->label('Budget Basis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'gross_salary' => 'Gross Salary',
                        'total_employer_cost' => 'Total Employer Cost',
                        default => $state,
                    }),

                TextColumn::make('reserved_amount')
                    ->label('Reserved')
                    ->numeric(decimalPlaces: 2),

                TextColumn::make('allocated_amount')
                    ->label('Allocated')
                    ->numeric(decimalPlaces: 2),

                TextColumn::make('actual_amount')
                    ->label('Actual Cost')
                    ->numeric(decimalPlaces: 2),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'warning',
                        'approved' => 'success',
                        'locked' => 'info',
                        'closed' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('approver.name')
                    ->label('Approved By')
                    ->placeholder('Not approved'),

                TextColumn::make('approved_at')
                    ->label('Approval Date')
                    ->dateTime()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        'approved' => 'Approved',
                        'locked' => 'Locked',
                        'closed' => 'Closed',
                    ]),

                SelectFilter::make('budget_basis')
                    ->options([
                        'gross_salary' => 'Gross Salary',
                        'total_employer_cost' => 'Total Employer Cost',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (HrmPayrollBudget $record): bool =>
                        in_array($record->status, ['draft', 'submitted'], true)
                    ),

                Action::make('approve')
                    ->label('Approve Budget')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Payroll Budget')
                    ->modalDescription('This will approve the Finance budget and its department allocations. The preparer cannot approve their own budget.')
                    ->visible(fn (HrmPayrollBudget $record): bool =>
                        in_array($record->status, ['draft', 'submitted'], true)
                    )
                    ->action(fn (HrmPayrollBudget $record) =>
                        app(HrmPayrollService::class)->approveBudget($record)
                    ),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50]);
    }
}
