<?php

namespace App\Filament\Resources\InventoryItems\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoryItemInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Item Information')
                ->columns(2)
                ->schema([
                    TextEntry::make('sku')->label('SKU / Item Code'),
                    TextEntry::make('name')->label('Item Name'),
                    TextEntry::make('category.name')->label('Category'),
                    TextEntry::make('measurementUnit.name')
                        ->label('Measurement Unit')
                        ->formatStateUsing(fn ($state, $record) =>
                            $state . ' (' . ($record->measurementUnit?->symbol ?? '') . ')'
                        ),
                    TextEntry::make('item_type')
                        ->label('Item Type')
                        ->badge()
                        ->formatStateUsing(fn ($state) => match ($state) {
                            'consumable' => 'Consumable',
                            'non_consumable' => 'Non-consumable',
                            default => ucfirst(str_replace('_', ' ', (string) $state)),
                        }),
                    TextEntry::make('reorder_level')
                        ->label('Reorder Alert Level')
                        ->numeric(decimalPlaces: 3),
                ]),

            Section::make('Tracking and Status')
                ->columns(3)
                ->schema([
                    TextEntry::make('track_expiry')
                        ->label('Expiry Tracking')
                        ->badge()
                        ->formatStateUsing(fn ($state) => $state ? 'Enabled' : 'Disabled')
                        ->color(fn ($state) => $state ? 'success' : 'gray'),

                    TextEntry::make('track_serial')
                        ->label('Serial Tracking')
                        ->badge()
                        ->formatStateUsing(fn ($state) => $state ? 'Enabled' : 'Disabled')
                        ->color(fn ($state) => $state ? 'success' : 'gray'),

                    TextEntry::make('is_active')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn ($state) => $state ? 'Active' : 'Inactive')
                        ->color(fn ($state) => $state ? 'success' : 'danger'),
                ]),

            Section::make('Additional Information')
                ->schema([
                    TextEntry::make('description')
                        ->label('Description / Notes')
                        ->placeholder('No description provided.')
                        ->columnSpanFull(),
                    TextEntry::make('created_at')->label('Created At')->dateTime(),
                    TextEntry::make('updated_at')->label('Last Updated')->dateTime(),
                ]),
        ]);
    }
}
