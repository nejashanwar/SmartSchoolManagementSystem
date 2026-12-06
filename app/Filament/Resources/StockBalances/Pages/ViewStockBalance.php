<?php
namespace App\Filament\Resources\StockBalances\Pages;

use App\Filament\Resources\StockBalances\StockBalanceResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewStockBalance extends ViewRecord
{
    protected static string $resource = StockBalanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToBalances')
                ->label('Back to Stock Balances')
                ->icon('heroicon-o-arrow-left')
                ->url(StockBalanceResource::getUrl('index')),
        ];
    }
}
