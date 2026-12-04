<?php

namespace App\Filament\Widgets;

use App\Models\FeePayment;
use App\Models\StudentFeeInvoice;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FeeOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Fee Management Overview';

    public static function canView(): bool
    {
        return auth()->user()?->can('View:FeeOverview') ?? false;
    }

    protected function getStats(): array
    {
        $outstandingInvoices = StudentFeeInvoice::query()
            ->whereIn('status', ['unpaid', 'partial'])
            ->withSum('payments', 'amount')
            ->get();

        $outstanding = $outstandingInvoices->sum(
            fn ($invoice) => max(
                0,
                (float) $invoice->payable_amount - (float) ($invoice->payments_sum_amount ?? 0)
            )
        );

        $collected = FeePayment::query()->sum('amount');
        $collectedThisMonth = FeePayment::query()
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('amount');

        return [
            Stat::make('Total Collected', 'ETB '.number_format((float) $collected, 2))
                ->description('All recorded fee payments')
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make('Collected This Month', 'ETB '.number_format((float) $collectedThisMonth, 2))
                ->description('Payments received this calendar month')
                ->icon('heroicon-o-calendar-days')
                ->color('info'),

            Stat::make('Outstanding Balance', 'ETB '.number_format((float) $outstanding, 2))
                ->description('Remaining unpaid invoice balances')
                ->icon('heroicon-o-exclamation-circle')
                ->color('warning'),

            Stat::make('Unpaid / Partial Invoices', (string) $outstandingInvoices->count())
                ->description('Invoices awaiting full payment')
                ->icon('heroicon-o-document-text')
                ->color('danger'),
        ];
    }
}
