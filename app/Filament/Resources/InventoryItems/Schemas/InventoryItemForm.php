<?php

namespace App\Filament\Resources\InventoryItems\Schemas;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\MeasurementUnit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InventoryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Item Information')
                ->description('Basic identification details of the inventory item.')
                ->columns(2)
                ->schema([

                    TextInput::make('name')
                        ->label('Item Name')
                        ->required()
                        ->maxLength(180)
                        ->placeholder('e.g. Exercise Book'),

                    Select::make('inventory_category_id')
                        ->label('Category')
                        ->options(function (?InventoryItem $record): array {
                            $options = InventoryCategory::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all();

                            if (
                                $record?->category &&
                                ! array_key_exists($record->inventory_category_id, $options)
                            ) {
                                $options[$record->inventory_category_id] =
                                    $record->category->name . ' (Inactive - current)';
                            }

                            return $options;
                        })
                        ->searchable()
                        ->preload()
                        ->required(),

                    Select::make('measurement_unit_id')
                        ->label('Measurement Unit')
                        ->options(function (?InventoryItem $record): array {
                            $options = MeasurementUnit::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all();

                            if (
                                $record?->measurementUnit &&
                                ! array_key_exists($record->measurement_unit_id, $options)
                            ) {
                                $unit = $record->measurementUnit;
                                $options[$record->measurement_unit_id] =
                                    $unit->name . ' (' . $unit->symbol . ') (Inactive - current)';
                            }

                            return $options;
                        })
                        ->searchable()
                        ->preload()
                        ->required(),

                    Select::make('item_type')
                        ->label('Item Type')
                        ->options([
                            'consumable' => 'Consumable',
                            'non_consumable' => 'Non-consumable',
                        ])
                        ->default('consumable')
                        ->required(),

                    TextInput::make('reorder_level')
                        ->label('Reorder Alert Level')
                        ->numeric()
                        ->minValue(0)
                        ->step(0.001)
                        ->default(0)
                        ->required()
                        ->helperText('A low-stock warning threshold. This does not change stock quantity.'),
                ]),

            Section::make('Tracking Options')
                ->columns(2)
                ->schema([
                    Toggle::make('track_expiry')
                        ->label('Track Expiry Dates')
                        ->default(false)
                        ->helperText('Enable for items that have expiry dates.'),

                    Toggle::make('track_serial')
                        ->label('Track Serial Numbers')
                        ->default(false)
                        ->helperText('Enable for individually serialized items.'),

                    Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ]),

            Section::make('Additional Information')
                ->schema([
                    Textarea::make('description')
                        ->label('Description / Notes')
                        ->rows(3)
                        ->maxLength(65535)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
