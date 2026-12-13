<?php

namespace App\Filament\Resources\SupplierPayments\Tables;

use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Services\SupplierPaymentService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class SupplierPaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('payment_number')
                    ->label('Payment Number')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('payment_date')
                    ->date()
                    ->sortable(),

                TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'cash' => 'Cash',
                        'bank_transfer' => 'Bank Transfer',
                        'mobile_money' => 'Mobile Money',
                        'card_other' => 'Card / Other',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    }),

                TextColumn::make('chartOfAccount.name')
                    ->label('Paid From Account')
                    ->toggleable(),

                TextColumn::make('amount')
                    ->money('ETB')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        SupplierPayment::STATUS_DRAFT => 'gray',
                        SupplierPayment::STATUS_CONFIRMED => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => ucfirst($state)),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        SupplierPayment::STATUS_DRAFT => 'Draft',
                        SupplierPayment::STATUS_CONFIRMED => 'Confirmed',
                    ]),

                SelectFilter::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'cash' => 'Cash',
                        'bank_transfer' => 'Bank Transfer',
                        'mobile_money' => 'Mobile Money',
                        'card_other' => 'Card / Other',
                    ]),

                SelectFilter::make('supplier_id')
                    ->label('Supplier')
                    ->options(fn (): array => Supplier::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make(),

                Action::make('confirm')
                    ->label('Confirm Payment')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Confirm Supplier Payment')
                    ->modalDescription('This will allocate the payment to the selected invoices, update their outstanding balances, and create a draft Finance journal: Debit Accounts Payable and Credit the selected Cash/Bank account. The journal will not be posted automatically.')
                    ->visible(fn (SupplierPayment $record): bool =>
                        auth()->user()?->can('confirm', $record) ?? false
                    )
                    ->action(function (SupplierPayment $record): void {
                        try {
                            app(SupplierPaymentService::class)->confirm(
                                $record,
                                auth()->user(),
                            );

                            Notification::make()
                                ->title('Supplier payment confirmed')
                                ->body('Invoice balances were updated and a draft Finance journal was created for review.')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Supplier payment could not be confirmed')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
