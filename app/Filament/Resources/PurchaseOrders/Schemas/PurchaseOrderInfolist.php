<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Models\PurchaseOrder;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseOrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Order Information')
                ->columns(2)
                ->schema([
                    TextEntry::make('po_number')
                        ->label('Purchase Order Number')
                        ->weight('bold')
                        ->copyable(),

                    TextEntry::make('status')
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            PurchaseOrder::STATUS_DRAFT => 'Draft',
                            PurchaseOrder::STATUS_ORDERED => 'Ordered',
                            PurchaseOrder::STATUS_PARTIALLY_RECEIVED => 'Partially Received',
                            PurchaseOrder::STATUS_RECEIVED => 'Received',
                            PurchaseOrder::STATUS_CANCELLED => 'Cancelled',
                            default => ucfirst(str_replace('_', ' ', $state)),
                        }),

                    TextEntry::make('purchaseRequest.request_number')
                        ->label('Source Purchase Request'),

                    TextEntry::make('supplier.name')
                        ->label('Supplier'),

                    TextEntry::make('orderedBy.name')
                        ->label('Prepared By'),

                    TextEntry::make('order_date')
                        ->label('Order Date')
                        ->date(),

                    TextEntry::make('expected_delivery_date')
                        ->label('Expected Delivery')
                        ->date()
                        ->placeholder('Not specified'),

                    TextEntry::make('ordered_at')
                        ->label('Ordered At')
                        ->dateTime()
                        ->placeholder('Not ordered yet'),

                    TextEntry::make('delivery_address')
                        ->label('Delivery Address')
                        ->placeholder('Not specified')
                        ->columnSpanFull(),

                    TextEntry::make('delivery_instructions')
                        ->label('Delivery Instructions')
                        ->placeholder('Not specified')
                        ->columnSpanFull(),

                    TextEntry::make('payment_terms')
                        ->label('Payment Terms')
                        ->placeholder('Not specified')
                        ->columnSpanFull(),
                ]),

            Section::make('Ordered Items')
                ->schema([
                    RepeatableEntry::make('items')
                        ->label('Items')
                        ->schema([
                            TextEntry::make('item_name')
                                ->label('Item'),

                            TextEntry::make('unit_name')
                                ->label('Unit'),

                            TextEntry::make('quantity')
                                ->label('Ordered Quantity')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('quantity_received')
                                ->label('Received Quantity')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('unit_price')
                                ->label('Unit Price')
                                ->money('ETB'),

                            TextEntry::make('tax_rate')
                                ->label('Tax Rate')
                                ->suffix('%'),

                            TextEntry::make('line_total')
                                ->label('Line Total')
                                ->money('ETB'),

                            TextEntry::make('notes')
                                ->label('Item Notes')
                                ->placeholder('—')
                                ->columnSpanFull(),
                        ])
                        ->columns(2),
                ]),

            Section::make('Financial Summary')
                ->columns(2)
                ->schema([
                    TextEntry::make('subtotal')
                        ->label('Subtotal')
                        ->money('ETB'),

                    TextEntry::make('discount_amount')
                        ->label('Discount')
                        ->money('ETB'),

                    TextEntry::make('tax_amount')
                        ->label('Tax')
                        ->money('ETB'),

                    TextEntry::make('grand_total')
                        ->label('Grand Total')
                        ->money('ETB')
                        ->weight('bold'),

                    TextEntry::make('notes')
                        ->label('Additional Notes')
                        ->placeholder('No additional notes')
                        ->columnSpanFull(),

                    TextEntry::make('cancellation_reason')
                        ->label('Cancellation Reason')
                        ->placeholder('Not cancelled')
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
