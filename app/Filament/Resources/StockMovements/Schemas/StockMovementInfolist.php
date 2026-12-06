<?php

namespace App\Filament\Resources\StockMovements\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockMovementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Movement Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('movement_type')
                        ->label('Movement Type')
                        ->badge()
                        ->formatStateUsing(fn ($state): string => match ($state) {
                            'receive' => 'Receive Stock',
                            'issue' => 'Issue Stock',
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

                    TextEntry::make('occurred_at')
                        ->label('Movement Date')
                        ->dateTime(),

                    TextEntry::make('item.sku')->label('Item SKU'),
                    TextEntry::make('item.name')->label('Inventory Item'),
                    TextEntry::make('item.category.name')->label('Category'),
                    TextEntry::make('quantity')
                        ->label('Quantity')
                        ->numeric(decimalPlaces: 3)
                        ->weight('bold'),
                    TextEntry::make('item.measurementUnit.symbol')->label('Unit'),
                    TextEntry::make('unit_cost')
                        ->label('Unit Cost')
                        ->money('ETB')
                        ->placeholder('Not recorded'),
                ]),

            Section::make('Warehouse Details')
                ->columns(2)
                ->schema([
                    TextEntry::make('fromStore.name')
                        ->label('Source Store')
                        ->placeholder('—'),

                    TextEntry::make('toStore.name')
                        ->label('Destination Store')
                        ->placeholder('—'),
                ]),

            Section::make('Reference and Audit')
                ->columns(2)
                ->schema([
                    TextEntry::make('reference_type')
                        ->label('Reference Type')
                        ->placeholder('—'),

                    TextEntry::make('reference_id')
                        ->label('Reference Number / ID')
                        ->placeholder('—'),

                    TextEntry::make('performer.name')
                        ->label('Recorded By')
                        ->placeholder('System / unavailable'),

                    TextEntry::make('created_at')
                        ->label('Recorded At')
                        ->dateTime(),

                    TextEntry::make('notes')
                        ->label('Reason / Notes')
                        ->placeholder('No notes provided.')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
