<?php

namespace App\Filament\Resources\StockMovements\Tables;

use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\Store;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'item.category',
                'item.measurementUnit',
                'fromStore',
                'toStore',
                'performer',
            ]))
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('item.sku')
                    ->label('SKU')
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('item.name')
                    ->label('Item')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('movement_type')
                    ->label('Movement')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => match ($state) {
                        'receive' => 'Receive',
                        'issue' => 'Issue',
                        'transfer' => 'Transfer',
                        'return_in' => 'Return In',
                        'return_out' => 'Return Out',
                        'adjustment_in' => 'Adjustment In',
                        'adjustment_out' => 'Adjustment Out',
                        default => ucfirst(str_replace('_', ' ', (string) $state)),
                    })
                    ->color(fn ($state): string => match ($state) {
                        'receive', 'return_in', 'adjustment_in' => 'success',
                        'issue', 'return_out', 'adjustment_out' => 'warning',
                        'transfer' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('quantity')
                    ->label('Quantity')
                    ->numeric(decimalPlaces: 3)
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('item.measurementUnit.symbol')
                    ->label('Unit')
                    ->placeholder('—'),

                TextColumn::make('fromStore.name')
                    ->label('From Store')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('toStore.name')
                    ->label('To Store')
                    ->placeholder('—')
                    ->searchable(),

                TextColumn::make('performer.name')
                    ->label('Recorded By')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('reference_type')
                    ->label('Reference')
                    ->placeholder('—')
                    ->toggleable(),

            ])
            ->filters([
                SelectFilter::make('movement_type')
                    ->label('Movement Type')
                    ->options([
                        'receive' => 'Receive Stock',
                        'issue' => 'Issue Stock',
                        'transfer' => 'Transfer',
                        'return_in' => 'Return In',
                        'return_out' => 'Return Out',
                        'adjustment_in' => 'Adjustment In',
                        'adjustment_out' => 'Adjustment Out',
                    ]),

                SelectFilter::make('inventory_item_id')
                    ->label('Inventory Item')
                    ->options(fn (): array => InventoryItem::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all()),

                SelectFilter::make('store')
                    ->label('Store / Warehouse')
                    ->options(fn (): array => Store::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where(function (Builder $subQuery) use ($data): void {
                            $subQuery
                                ->where('from_store_id', $data['value'])
                                ->orWhere('to_store_id', $data['value']);
                        })
                        : $query),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
