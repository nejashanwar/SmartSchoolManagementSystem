<?php

namespace App\Filament\Resources\FeePayments\Tables;

use App\Models\FeePayment;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FeePaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('receipt_number')
                    ->label('Receipt No.')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('invoice.student.full_name')
                    ->label('Student')
                    ->searchable(),

                TextColumn::make('invoice.billing_month')
                    ->label('Billing Month')
                    ->date('F Y'),

                TextColumn::make('amount')
                    ->label('Amount')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' ETB')
                    ->sortable(),

                TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge(),

                TextColumn::make('transaction_reference')
                    ->label('Reference')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('paid_at')
                    ->label('Paid At')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('receiver.name')
                    ->label('Received By')
                    ->placeholder('System'),
            ])
            ->filters([
                SelectFilter::make('payment_method')->options([
                    'cash' => 'Cash',
                    'bank_transfer' => 'Bank Transfer',
                    'mobile_money' => 'Mobile Money',
                    'card_other' => 'Card / Other',
                ]),
            ])
            ->recordActions([
                Action::make('receipt')
                    ->label('Receipt')
                    ->icon('heroicon-o-receipt-percent')
                    ->url(fn (FeePayment $record): string =>
                        route('admin.fee-payments.receipt', [
                            'feePayment' => $record->getKey(),
                        ])
                    )
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([]);
    }
}
