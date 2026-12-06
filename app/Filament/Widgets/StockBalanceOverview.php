<?php

namespace App\Filament\Widgets;

use App\Models\StockBalance;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class StockBalanceOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Stock Balance Overview';

    protected ?string $description = 'Current inventory quantities across all stores';

    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('ViewAny:StockBalance') ?? false;
    }

    protected function getStats(): array
    {
        $lowStock = StockBalance::query()
            ->where('quantity_on_hand', '>', 0)
            ->whereHas('item', fn (Builder $query) => $query
                ->whereColumn('stock_balances.quantity_on_hand', '<', 'inventory_items.reorder_level')
                ->where('inventory_items.reorder_level', '>', 0))
            ->count();

        $outOfStock = StockBalance::query()
            ->where('quantity_on_hand', '<=', 0)
            ->count();

        return [
            Stat::make('Total Stock Records', number_format(StockBalance::query()->count()))
                ->description('Item balances across all stores')
                ->icon('heroicon-o-archive-box')
                ->color('primary'),

            Stat::make('Low Stock', number_format($lowStock))
                ->description('Items below their reorder level')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning'),

            Stat::make('Out of Stock', number_format($outOfStock))
                ->description('Store balances with zero quantity')
                ->icon('heroicon-o-x-circle')
                ->color('danger'),
        ];
    }
}
