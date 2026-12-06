<?php
namespace App\Filament\Resources\StockBalances\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockBalanceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Item Information')->columns(2)->schema([
                TextEntry::make('item.sku')->label('SKU'),
                TextEntry::make('item.name')->label('Item Name'),
                TextEntry::make('item.category.name')->label('Category'),
                TextEntry::make('item.measurementUnit.name')->label('Measurement Unit'),
                TextEntry::make('item.measurementUnit.symbol')->label('Unit Symbol'),
                TextEntry::make('item.item_type')->label('Item Type')->badge(),
            ]),
            Section::make('Store Balance')->columns(2)->schema([
                TextEntry::make('store.code')->label('Store Code'),
                TextEntry::make('store.name')->label('Store / Warehouse'),
                TextEntry::make('quantity_on_hand')->label('Quantity on Hand')->numeric(decimalPlaces: 3)->weight('bold'),
                TextEntry::make('item.reorder_level')->label('Reorder Level')->numeric(decimalPlaces: 3),
                TextEntry::make('stock_status')
                    ->label('Stock Status')
                    ->state(fn ($record): string => (float) $record->quantity_on_hand <= 0
                        ? 'Out of Stock'
                        : ((float) $record->quantity_on_hand < (float) $record->item->reorder_level
                            ? 'Low Stock' : 'In Stock'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Out of Stock' => 'danger',
                        'Low Stock' => 'warning',
                        default => 'success',
                    }),
                TextEntry::make('updated_at')->label('Last Updated')->dateTime(),
            ]),
        ]);
    }
}
