<?php

namespace App\Filament\Resources\SupplierPayments\Schemas;

use App\Models\SupplierPayment;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SupplierPaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Supplier Payment Information')
                ->columns(2)
                ->schema([
                    TextEntry::make('payment_number')
                        ->label('Payment Number')
                        ->weight('bold')
                        ->copyable(),

                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            SupplierPayment::STATUS_DRAFT => 'gray',
                            SupplierPayment::STATUS_CONFIRMED => 'success',
                            default => 'gray',
                        })
                        ->formatStateUsing(fn (string $state): string => ucfirst($state)),

                    TextEntry::make('supplier.name')
                        ->label('Supplier'),

                    TextEntry::make('payment_date')
                        ->date(),

                    TextEntry::make('payment_method')
                        ->formatStateUsing(fn (string $state): string => match ($state) {
                            'cash' => 'Cash',
                            'bank_transfer' => 'Bank Transfer',
                            'mobile_money' => 'Mobile Money',
                            'card_other' => 'Card / Other',
                            default => ucfirst(str_replace('_', ' ', $state)),
                        }),

                    TextEntry::make('chartOfAccount.name')
                        ->label('Paid From Account'),

                    TextEntry::make('amount')
                        ->money('ETB')
                        ->weight('bold'),

                    TextEntry::make('reference_number')
                        ->placeholder('—'),

                    TextEntry::make('creator.name')
                        ->label('Created By')
                        ->placeholder('Unknown'),

                    TextEntry::make('confirmer.name')
                        ->label('Confirmed By')
                        ->placeholder('Not confirmed'),

                    TextEntry::make('confirmed_at')
                        ->dateTime()
                        ->placeholder('Not confirmed'),

                    TextEntry::make('notes')
                        ->placeholder('No notes')
                        ->columnSpanFull(),
                ]),

            Section::make('Invoice Allocations')
                ->schema([
                    RepeatableEntry::make('allocations')
                        ->label('Paid Invoices')
                        ->schema([
                            TextEntry::make('supplierInvoice.invoice_number')
                                ->label('Invoice Number'),

                            TextEntry::make('supplierInvoice.status')
                                ->label('Invoice Status')
                                ->badge(),

                            TextEntry::make('amount')
                                ->label('Allocated Amount')
                                ->money('ETB'),

                            TextEntry::make('supplierInvoice.balance_due')
                                ->label('Current Outstanding Balance')
                                ->money('ETB'),
                        ])
                        ->columns(2),
                ]),

            Section::make('Finance Journal')
                ->description('Confirming this payment creates a draft journal: Debit Accounts Payable and Credit the selected Cash/Bank account. Finance must review and post it separately.')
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
