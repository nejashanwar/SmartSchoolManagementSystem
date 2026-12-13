<?php

namespace App\Filament\Resources\SupplierInvoices\Schemas;

use App\Models\SupplierInvoice;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SupplierInvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Supplier Invoice Information')
                ->columns(2)
                ->schema([
                    TextEntry::make('invoice_number')
                        ->label('Supplier Invoice Number')
                        ->weight('bold')
                        ->copyable(),

                    TextEntry::make('status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            SupplierInvoice::STATUS_DRAFT => 'gray',
                            SupplierInvoice::STATUS_CONFIRMED => 'info',
                            SupplierInvoice::STATUS_PARTIALLY_PAID => 'warning',
                            SupplierInvoice::STATUS_PAID => 'success',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (string $state): string => ucfirst(
                            str_replace('_', ' ', $state)
                        )),

                    TextEntry::make('supplier.name')
                        ->label('Supplier'),

                    TextEntry::make('invoice_date')
                        ->label('Invoice Date')
                        ->date(),

                    TextEntry::make('due_date')
                        ->label('Due Date')
                        ->date()
                        ->placeholder('Not specified'),

                    TextEntry::make('subtotal')
                        ->label('Subtotal')
                        ->money('ETB'),

                    TextEntry::make('total_amount')
                        ->label('Total Amount')
                        ->money('ETB')
                        ->weight('bold'),

                    TextEntry::make('paid_amount')
                        ->label('Paid Amount')
                        ->money('ETB'),

                    TextEntry::make('balance_due')
                        ->label('Balance Due')
                        ->money('ETB')
                        ->weight('bold'),

                    TextEntry::make('creator.name')
                        ->label('Created By')
                        ->placeholder('Unknown'),

                    TextEntry::make('confirmer.name')
                        ->label('Confirmed By')
                        ->placeholder('Not confirmed'),

                    TextEntry::make('confirmed_at')
                        ->label('Confirmed At')
                        ->dateTime()
                        ->placeholder('Not confirmed'),

                    TextEntry::make('notes')
                        ->label('Notes')
                        ->placeholder('No notes')
                        ->columnSpanFull(),
                ]),

            Section::make('Invoice Items')
                ->schema([
                    RepeatableEntry::make('items')
                        ->label('Invoice Lines')
                        ->schema([
                            TextEntry::make('item_name')
                                ->label('Item'),

                            TextEntry::make('unit_name')
                                ->label('Unit'),

                            TextEntry::make('goodsReceiptItem.goodsReceipt.receipt_number')
                                ->label('Goods Receipt'),

                            TextEntry::make('quantity')
                                ->label('Quantity')
                                ->numeric(decimalPlaces: 3),

                            TextEntry::make('unit_price')
                                ->label('Unit Price')
                                ->money('ETB'),

                            TextEntry::make('line_total')
                                ->label('Line Total')
                                ->money('ETB'),

                            TextEntry::make('notes')
                                ->label('Line Notes')
                                ->placeholder('—')
                                ->columnSpanFull(),
                        ])
                        ->columns(2),
                ]),

            Section::make('Finance Journal')
                ->description('Confirming the invoice creates a draft journal entry. Finance must review and post it separately.')
                ->columns(2)
                ->schema([
                    TextEntry::make('journalEntry.id')
                        ->label('Journal Entry ID')
                        ->placeholder('No journal created yet'),

                    TextEntry::make('journalEntry.status')
                        ->label('Journal Status')
                        ->badge()
                        ->placeholder('Not created'),
                ]),
        ]);
    }
}
