<?php
namespace App\Filament\Resources\StockBalances\Tables;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\StockBalance;
use App\Models\Store;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockBalancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'item.category', 'item.measurementUnit', 'store',
            ]))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('item.sku')->label('SKU')->searchable()->sortable()->weight('bold'),
                TextColumn::make('item.name')->label('Item')->searchable()->sortable(),
                TextColumn::make('item.category.name')->label('Category')->searchable()->toggleable(),
                TextColumn::make('store.name')->label('Store / Warehouse')->searchable()->sortable(),
                TextColumn::make('quantity_on_hand')->label('Available Quantity')->numeric(decimalPlaces: 3)->sortable()->weight('bold'),
                TextColumn::make('item.measurementUnit.symbol')->label('Unit')->placeholder('—'),
                TextColumn::make('item.reorder_level')->label('Reorder Level')->numeric(decimalPlaces: 3)->toggleable(),
                TextColumn::make('stock_status')
                    ->label('Stock Status')
                    ->state(fn (StockBalance $record): string => (float) $record->quantity_on_hand <= 0
                        ? 'Out of Stock'
                        : ((float) $record->quantity_on_hand < (float) $record->item->reorder_level
                            ? 'Low Stock' : 'In Stock'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Out of Stock' => 'danger',
                        'Low Stock' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('updated_at')->label('Last Updated')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('store_id')
                    ->label('Store')
                    ->options(fn (): array => Store::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('inventory_item_id')
                    ->label('Inventory Item')
                    ->options(fn (): array => InventoryItem::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('category')
                    ->label('Category')
                    ->options(fn (): array => InventoryCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->whereHas('item', fn (Builder $itemQuery): Builder => $itemQuery->where('inventory_category_id', $data['value']))
                        : $query),
                SelectFilter::make('stock_status')
                    ->label('Stock Status')
                    ->options([
                        'in_stock' => 'In Stock',
                        'low_stock' => 'Low Stock',
                        'out_of_stock' => 'Out of Stock',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'in_stock' => $query->where('quantity_on_hand', '>', 0)
                                ->whereHas('item', fn (Builder $q): Builder => $q->whereColumn('stock_balances.quantity_on_hand', '>=', 'inventory_items.reorder_level')),
                            'low_stock' => $query->where('quantity_on_hand', '>', 0)
                                ->whereHas('item', fn (Builder $q): Builder => $q->whereColumn('stock_balances.quantity_on_hand', '<', 'inventory_items.reorder_level')),
                            'out_of_stock' => $query->where('quantity_on_hand', '<=', 0),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([ViewAction::make()])
            ->toolbarActions([]);
    }
}
