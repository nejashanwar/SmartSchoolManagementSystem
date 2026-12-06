<?php

namespace App\Filament\Resources\PurchaseRequests\Schemas;

use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PurchaseRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Request Information')
                ->columns(2)
                ->schema([
                    DatePicker::make('request_date')
                        ->label('Request Date')
                        ->default(today())
                        ->required(),

                    DatePicker::make('required_by')
                        ->label('Required By')
                        ->minDate(fn (Get $get) => $get('request_date')),

                    Textarea::make('purpose')
                        ->label('Purpose / Justification')
                        ->required()
                        ->rows(3)
                        ->maxLength(10000)
                        ->columnSpanFull(),

                    Textarea::make('notes')
                        ->label('Additional Notes')
                        ->rows(2)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),

            Section::make('Requested Items')
                ->description('Add each item required. Select an existing inventory item or enter a new item name.')
                ->schema([
                    Repeater::make('items')
                        ->label('Items')
                        ->schema([
                            Select::make('inventory_item_id')
                                ->label('Existing Inventory Item (optional)')
                                ->options(fn (): array => InventoryItem::query()
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->get()
                                    ->mapWithKeys(fn (InventoryItem $item): array => [
                                        $item->id => $item->sku . ' — ' . $item->name,
                                    ])->all())
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    if (blank($state)) {
                                        $set('measurement_unit_id', null);

                                        return;
                                    }

                                    $item = InventoryItem::query()
                                        ->where('is_active', true)
                                        ->find($state);

                                    $set('measurement_unit_id', $item?->measurement_unit_id);
                                })
                                ->native(false),

                            TextInput::make('item_name')
                                ->label('New Item Name')
                                ->maxLength(180)
                                ->required(fn (Get $get): bool => blank($get('inventory_item_id')))
                                ->visible(fn (Get $get): bool => blank($get('inventory_item_id')))
                                ->dehydrated(fn (Get $get): bool => blank($get('inventory_item_id'))),

                            Select::make('measurement_unit_id')
                                ->label('Measurement Unit')
                                ->options(fn (): array => MeasurementUnit::query()
                                    ->where('is_active', true)
                                    ->orderBy('name')
                                    ->get()
                                    ->mapWithKeys(fn (MeasurementUnit $unit): array => [
                                        $unit->id => $unit->name . ' (' . $unit->symbol . ')',
                                    ])->all())
                                ->searchable()
                                ->preload()
                                ->native(false)
                                ->required(),

                            TextInput::make('quantity')
                                ->label('Quantity')
                                ->numeric()
                                ->minValue(0.001)
                                ->step(0.001)
                                ->required(),

                            TextInput::make('estimated_unit_cost')
                                ->label('Estimated Unit Cost')
                                ->numeric()
                                ->minValue(0)
                                ->step(0.01)
                                ->default(0),

                            Textarea::make('notes')
                                ->label('Item Notes')
                                ->rows(2)
                                ->maxLength(5000)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->maxItems(200)
                        ->addActionLabel('Add Another Item')
                        ->reorderableWithButtons()
                        ->collapsible()
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
