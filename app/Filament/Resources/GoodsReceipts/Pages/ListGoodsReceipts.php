<?php

namespace App\Filament\Resources\GoodsReceipts\Pages;

use App\Filament\Resources\GoodsReceipts\GoodsReceiptResource;
use App\Filament\Widgets\GoodsReceiptOverview;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGoodsReceipts extends ListRecords
{
    protected static string $resource = GoodsReceiptResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            GoodsReceiptOverview::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int | array
    {
        return 5;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Create Goods Receipt')
                ->icon('heroicon-o-plus'),
        ];
    }
}
