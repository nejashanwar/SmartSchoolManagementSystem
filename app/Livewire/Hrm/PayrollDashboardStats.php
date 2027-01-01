<?php

namespace App\Livewire\Hrm;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PayrollDashboardStats extends StatsOverviewWidget
{
    public array $stats = [];

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Payroll Periods', $this->stats['periods'] ?? 0)
                ->description('All registered payroll periods')
                ->descriptionIcon('heroicon-o-calendar-days')
                ->color('primary'),

            Stat::make('Draft Periods', $this->stats['draft_periods'] ?? 0)
                ->description('Periods awaiting processing')
                ->descriptionIcon('heroicon-o-document')
                ->color('warning'),

            Stat::make('Payroll Runs', $this->stats['runs'] ?? 0)
                ->description('Total payroll calculations')
                ->descriptionIcon('heroicon-o-calculator')
                ->color('info'),

            Stat::make('Awaiting Approval', $this->stats['awaiting_approval'] ?? 0)
                ->description('Payroll runs in approval workflow')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Posted Payroll Runs', $this->stats['posted_runs'] ?? 0)
                ->description('Successfully posted payroll runs')
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('Employees Paid', $this->stats['employees'] ?? 0)
                ->description('Employees in posted payroll runs')
                ->descriptionIcon('heroicon-o-users')
                ->color('success'),

            Stat::make('Pending Payments', $this->stats['pending_payments'] ?? 0)
                ->description('Payments awaiting completion')
                ->descriptionIcon('heroicon-o-banknotes')
                ->color('warning'),

            Stat::make('Pending Adjustments', $this->stats['pending_adjustments'] ?? 0)
                ->description('Adjustments awaiting approval')
                ->descriptionIcon('heroicon-o-adjustments-horizontal')
                ->color('info'),

            Stat::make('Unresolved Reconciliations', $this->stats['unresolved_reconciliations'] ?? 0)
                ->description('Reconciliation issues requiring attention')
                ->descriptionIcon('heroicon-o-scale')
                ->color('danger'),
        ];
    }
}
