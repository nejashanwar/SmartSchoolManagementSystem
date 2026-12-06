<?php

namespace App\Filament\Resources\InventoryItems\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InventoryItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(
                fn (Builder $query) => $query
                    ->with(['category', 'measurementUnit'])
                    ->withSum('stockBalances', 'quantity_on_hand')
            )
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('name')
                    ->label('Item Name')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('category.name')
                    ->label('Category')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('measurementUnit.symbol')
                    ->label('Unit')
                    ->sortable(),

                TextColumn::make('item_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'consumable' => 'Consumable',
                        'non_consumable' => 'Non-consumable',
                        default => ucfirst(str_replace('_', ' ', (string) $state)),
                    })
                    ->color(fn ($state) => $state === 'consumable' ? 'info' : 'warning'),

                TextColumn::make('stock_balances_sum_quantity_on_hand')
                    ->label('Total Stock')
                    ->formatStateUsing(fn ($state) => number_format((float) ($state ?? 0), 3))
                    ->sortable(),

                TextColumn::make('reorder_level')
                    ->label('Reorder Level')
                    ->numeric(decimalPlaces: 3)
                    ->sortable(),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Active' : 'Inactive')
                    ->color(fn ($state) => $state ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('inventory_category_id')
                    ->label('Category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('item_type')
                    ->label('Item Type')
                    ->options([
                        'consumable' => 'Consumable',
                        'non_consumable' => 'Non-consumable',
                    ]),

                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only')
                    ->placeholder('All items'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
