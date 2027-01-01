<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Tables;

use App\Models\HrmSalaryComponent;
use App\Services\HrmPayrollService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class HrmSalaryComponentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),

                TextColumn::make('component_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'earning' => 'success',
                        'deduction' => 'danger',
                        'employer_contribution' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('calculation_type')->badge(),
                TextColumn::make('frequency')->badge(),
                TextColumn::make('default_amount')->money('ETB'),
                TextColumn::make('percentage_rate')->suffix('%'),
                IconColumn::make('is_taxable')->boolean(),
                IconColumn::make('is_pensionable')->boolean(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'draft' => 'warning',
                        'inactive' => 'gray',
                        'archived' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('effective_from')->date()->placeholder('Not set'),
                TextColumn::make('effective_until')->date()->placeholder('No end date'),
            ])
            ->filters([
                SelectFilter::make('component_type')->options([
                    'earning' => 'Earning',
                    'deduction' => 'Deduction',
                    'employer_contribution' => 'Employer Contribution',
                ]),
                SelectFilter::make('status')->options([
                    'draft' => 'Draft',
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                    'archived' => 'Archived',
                ]),
                SelectFilter::make('calculation_type')->options([
                    'fixed' => 'Fixed',
                    'percentage' => 'Percentage',
                    'formula' => 'Formula',
                    'one_time' => 'One Time',
                ]),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve & Activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (HrmSalaryComponent $record): bool =>
                        $record->status === 'draft'
                        && (auth()->user()?->can('Approve:HrmSalaryComponent') ?? false)
                    )
                    ->action(function (HrmSalaryComponent $record): void {
                        app(HrmPayrollService::class)->approveComponent($record);

                        Notification::make()
                            ->title('Salary component activated')
                            ->success()
                            ->send();
                    }),

                EditAction::make()
                    ->visible(fn (HrmSalaryComponent $record): bool =>
                        $record->status === 'draft'
                        && (auth()->user()?->can('Update:HrmSalaryComponent') ?? false)
                    ),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50]);
    }
}
