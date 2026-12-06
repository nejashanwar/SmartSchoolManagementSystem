<?php

namespace App\Filament\Resources\StockMovements\Schemas;

use App\Models\InventoryItem;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Store;
use App\Services\StockMovementService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class StockMovementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Movement Information')
                ->description('Select the item and movement type. The form will guide you through the required warehouse direction.')
                ->columns(2)
                ->schema([
                    Select::make('movement_type')
                        ->label('Movement Type')
                        ->options([
                            StockMovementService::RECEIVE => 'Receive Stock',
                            StockMovementService::ISSUE => 'Issue Stock',
                            StockMovementService::TRANSFER => 'Transfer Between Stores',
                            StockMovementService::RETURN_IN => 'Return In',
                            StockMovementService::RETURN_OUT => 'Return Out',
                            StockMovementService::ADJUSTMENT_IN => 'Adjustment In',
                            StockMovementService::ADJUSTMENT_OUT => 'Adjustment Out',
                        ])
                        ->required()
                        ->live()
                        ->native(false),

                    Select::make('inventory_item_id')
                        ->label('Inventory Item')
                        ->options(fn (): array => InventoryItem::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (InventoryItem $item): array => [
                                $item->id => $item->sku . ' — ' . $item->name,
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live()
                        ->native(false),

                    TextInput::make('quantity')
                        ->label('Quantity')
                        ->numeric()
                        ->minValue(0.001)
                        ->step(0.001)
                        ->required()
                        ->helperText(fn (Get $get): string => self::quantityHelperText($get)),

                    TextInput::make('unit_cost')
                        ->label('Unit Cost (optional)')
                        ->numeric()
                        ->minValue(0)
                        ->step(0.01)
                        ->helperText('Enter the cost per unit when known.'),
                ]),

            Section::make('Warehouse Direction')
                ->description('The required warehouse fields change automatically according to the movement type.')
                ->columns(2)
                ->schema([
                    Select::make('from_store_id')
                        ->label('Source Store — From')
                        ->options(fn (): array => Store::query()
                            ->where('status', 'active')
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->live()
                        ->native(false)
                        ->visible(fn (Get $get): bool => in_array($get('movement_type'), [
                            StockMovementService::ISSUE,
                            StockMovementService::TRANSFER,
                            StockMovementService::RETURN_OUT,
                            StockMovementService::ADJUSTMENT_OUT,
                        ], true))
                        ->required(fn (Get $get): bool => in_array($get('movement_type'), [
                            StockMovementService::ISSUE,
                            StockMovementService::TRANSFER,
                            StockMovementService::RETURN_OUT,
                            StockMovementService::ADJUSTMENT_OUT,
                        ], true))
                        ->dehydrated(fn (Get $get): bool => in_array($get('movement_type'), [
                            StockMovementService::ISSUE,
                            StockMovementService::TRANSFER,
                            StockMovementService::RETURN_OUT,
                            StockMovementService::ADJUSTMENT_OUT,
                        ], true))
                        ->helperText(fn (Get $get): string => self::sourceStoreHelperText($get)),

                    Select::make('to_store_id')
                        ->label('Destination Store — To')
                        ->options(fn (): array => Store::query()
                            ->where('status', 'active')
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->live()
                        ->native(false)
                        ->visible(fn (Get $get): bool => in_array($get('movement_type'), [
                            StockMovementService::RECEIVE,
                            StockMovementService::TRANSFER,
                            StockMovementService::RETURN_IN,
                            StockMovementService::ADJUSTMENT_IN,
                        ], true))
                        ->required(fn (Get $get): bool => in_array($get('movement_type'), [
                            StockMovementService::RECEIVE,
                            StockMovementService::TRANSFER,
                            StockMovementService::RETURN_IN,
                            StockMovementService::ADJUSTMENT_IN,
                        ], true))
                        ->dehydrated(fn (Get $get): bool => in_array($get('movement_type'), [
                            StockMovementService::RECEIVE,
                            StockMovementService::TRANSFER,
                            StockMovementService::RETURN_IN,
                            StockMovementService::ADJUSTMENT_IN,
                        ], true))
                        ->helperText(fn (Get $get): string => self::destinationStoreHelperText($get)),
                ]),

            Section::make('Reference and Notes')
                ->columns(2)
                ->schema([
                    TextInput::make('reference_type')
                        ->label('Reference Type')
                        ->maxLength(100)
                        ->placeholder('e.g. Purchase Order'),

                    TextInput::make('reference_id')
                        ->label('Reference Number / ID')
                        ->numeric()
                        ->integer()
                        ->minValue(1),

                    DateTimePicker::make('occurred_at')
                        ->label('Movement Date and Time')
                        ->default(now())
                        ->seconds(false)
                        ->required(),

                    Textarea::make('notes')
                        ->label('Reason / Notes')
                        ->rows(3)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    private static function quantityHelperText(Get $get): string
    {
        $type = $get('movement_type');

        if (in_array($type, [
            StockMovementService::ISSUE,
            StockMovementService::TRANSFER,
            StockMovementService::RETURN_OUT,
            StockMovementService::ADJUSTMENT_OUT,
        ], true)) {
            return self::sourceStoreHelperText($get);
        }

        return 'Enter the quantity to receive or add. Use up to three decimal places.';
    }

    private static function sourceStoreHelperText(Get $get): string
    {
        $itemId = $get('inventory_item_id');
        $storeId = $get('from_store_id');

        if (! $itemId || ! $storeId) {
            return 'Select an item and source store to see the available stock.';
        }

        $quantity = StockBalance::query()
            ->where('inventory_item_id', $itemId)
            ->where('store_id', $storeId)
            ->value('quantity_on_hand') ?? 0;

        return 'Available stock in this store: ' . number_format((float) $quantity, 3, '.', ',')
            . '. You cannot issue or transfer more than this quantity.';
    }

    private static function destinationStoreHelperText(Get $get): string
    {
        if (
            $get('movement_type') === StockMovementService::TRANSFER
            && $get('from_store_id')
            && $get('to_store_id')
            && (string) $get('from_store_id') === (string) $get('to_store_id')
        ) {
            return 'ERROR: Choose a different destination store. Source and destination cannot be the same.';
        }

        return 'Choose the store that will receive the stock.';
    }
}
