<?php

namespace App\Filament\Widgets;

use App\Models\GoodsReceipt;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GoodsReceiptOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Goods Receipt Statistics';

    protected ?string $description = 'Overview of goods receipts, confirmation and inspection status';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('ViewAny:GoodsReceipt') ?? false;
    }

    protected function getStats(): array
    {
        $total = GoodsReceipt::query()->count();

        $draft = GoodsReceipt::query()
            ->where('status', GoodsReceipt::STATUS_DRAFT)
            ->count();

        $received = GoodsReceipt::query()
            ->where('status', GoodsReceipt::STATUS_RECEIVED)
            ->count();

        $pendingInspection = GoodsReceipt::query()
            ->where('inspection_status', GoodsReceipt::INSPECTION_PENDING)
            ->count();

        $rejectedInspection = GoodsReceipt::query()
            ->where('inspection_status', GoodsReceipt::INSPECTION_REJECTED)
            ->count();

        return [
            Stat::make('Total Receipts', number_format($total))
                ->description('All goods receipt records')
                ->icon('heroicon-o-clipboard-document-list')
                ->color('primary'),

            Stat::make('Draft Receipts', number_format($draft))
                ->description('Receipts awaiting confirmation')
                ->icon('heroicon-o-document')
                ->color('warning'),

            Stat::make('Received Receipts', number_format($received))
                ->description('Successfully confirmed receipts')
                ->icon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('Pending Inspection', number_format($pendingInspection))
                ->description('Awaiting inspection; cannot be confirmed')
                ->icon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Rejected Inspection', number_format($rejectedInspection))
                ->description('Rejected receipts; cannot be confirmed')
                ->icon('heroicon-o-x-circle')
                ->color('danger'),
        ];
    }
}
