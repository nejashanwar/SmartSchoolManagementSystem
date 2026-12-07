<?php

namespace App\Filament\Resources\GoodsReceipts\Schemas;

use App\Models\GoodsReceipt;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GoodsReceiptInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Goods Receipt Information')
                ->columns(2)
                ->schema([
                    TextEntry::make('receipt_number')
                        ->label('Receipt Number')
                        ->weight('bold')
                        ->copyable(),

                    TextEntry::make('status')
                        ->label('Receipt Status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            GoodsReceipt::STATUS_DRAFT => 'warning',
                            GoodsReceipt::STATUS_RECEIVED => 'success',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            GoodsReceipt::STATUS_DRAFT => 'Draft',
                            GoodsReceipt::STATUS_RECEIVED => 'Received',
                            default => ucfirst(str_replace('_', ' ', $state)),
                        }),

                    TextEntry::make('purchaseOrder.po_number')
                        ->label('Purchase Order'),

                    TextEntry::make('supplier.name')
                        ->label('Supplier'),

                    TextEntry::make('store.name')
                        ->label('Receiving Store'),

                    TextEntry::make('receipt_date')
                        ->label('Receipt Date')
                        ->date(),

                    TextEntry::make('delivery_note_number')
                        ->label('Delivery Note / Reference')
                        ->placeholder('Not provided'),

                    TextEntry::make('receiver.name')
                        ->label('Received By')
                        ->placeholder('Not specified'),

                    TextEntry::make('creator.name')
                        ->label('Created By'),

                    TextEntry::make('inspection_status')
                        ->label('Inspection Status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            GoodsReceipt::INSPECTION_PENDING => 'gray',
                            GoodsReceipt::INSPECTION_PASSED => 'success',
                            GoodsReceipt::INSPECTION_PARTIAL => 'warning',
                            GoodsReceipt::INSPECTION_REJECTED => 'danger',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            GoodsReceipt::INSPECTION_PENDING => 'Pending',
                            GoodsReceipt::INSPECTION_PASSED => 'Passed',
                            GoodsReceipt::INSPECTION_PARTIAL => 'Partially Accepted',
                            GoodsReceipt::INSPECTION_REJECTED => 'Rejected',
                            default => ucfirst(str_replace('_', ' ', $state)),
                        }),

                    TextEntry::make('confirmedBy.name')
                        ->label('Confirmed By')
                        ->placeholder('Not confirmed yet'),

                    TextEntry::make('confirmed_at')
                        ->label('Confirmed At')
                        ->dateTime()
                        ->placeholder('Not confirmed yet'),

                    TextEntry::make('inspection_notes')
                        ->label('Inspection Notes')
                        ->placeholder('No inspection notes')
                        ->columnSpanFull(),

                    TextEntry::make('notes')
                        ->label('Additional Notes')
                        ->placeholder('No additional notes')
                        ->columnSpanFull(),
                ]),

            Section::make('Received Items')
                ->schema([
                    RepeatableEntry::make('items')
                        ->label('Receipt Lines')
                        ->schema([
                            TextEntry::make('item_name')
                                ->label('Item'),

                            TextEntry::make('unit_name')
                                ->label('Unit'),

                            TextEntry::make('ordered_quantity')
                                ->label('Ordered Quantity')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('previously_received_quantity')
                                ->label('Previously Received')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('received_quantity')
                                ->label('Received Now')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('damaged_quantity')
                                ->label('Damaged Quantity')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('received_quantity')
                                ->label('Accepted Quantity (Stock)')
                                ->state(fn ($record): float =>
                                    max(
                                        0,
                                        (float) $record->received_quantity
                                        - (float) $record->damaged_quantity,
                                    )
                                )
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('unit_cost')
                                ->label('Unit Cost')
                                ->money('ETB'),

                            TextEntry::make('condition')
                                ->label('Condition')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => match ($state) {
                                    'good' => 'Good',
                                    'damaged' => 'Damaged',
                                    'partial' => 'Partially Damaged',
                                    default => ucfirst($state),
                                }),

                            TextEntry::make('notes')
                                ->label('Item Notes')
                                ->placeholder('—')
                                ->columnSpanFull(),
                        ])
                        ->columns(2),
                ]),
        ]);
    }
}
