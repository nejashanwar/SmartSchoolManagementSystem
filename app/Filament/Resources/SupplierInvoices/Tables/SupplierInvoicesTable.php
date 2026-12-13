<?php

namespace App\Filament\Resources\SupplierInvoices\Tables;

use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Services\SupplierInvoiceService;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class SupplierInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice Number')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('invoice_date')
                    ->label('Invoice Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('due_date')
                    ->label('Due Date')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('ETB')
                    ->sortable(),

                TextColumn::make('paid_amount')
                    ->label('Paid')
                    ->money('ETB'),

                TextColumn::make('balance_due')
                    ->label('Balance Due')
                    ->money('ETB')
                    ->weight('bold')
                    ->color(fn (SupplierInvoice $record): string =>
                        (float) $record->balance_due > 0 ? 'warning' : 'success'
                    ),

                TextColumn::make('status')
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
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        SupplierInvoice::STATUS_DRAFT => 'Draft',
                        SupplierInvoice::STATUS_CONFIRMED => 'Confirmed',
                        SupplierInvoice::STATUS_PARTIALLY_PAID => 'Partially Paid',
                        SupplierInvoice::STATUS_PAID => 'Paid',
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
                    ->label('Confirm Invoice')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Confirm Supplier Invoice')
                    ->modalDescription('This will verify the accepted Goods Receipt quantities and create a draft Finance journal: Debit GRNI and Credit Accounts Payable. The journal will not be posted automatically.')
                    ->visible(fn (SupplierInvoice $record): bool =>
                        auth()->user()?->can('confirm', $record) ?? false
                    )
                    ->action(function (SupplierInvoice $record): void {
                        try {
                            app(SupplierInvoiceService::class)->confirm(
                                $record,
                                auth()->user(),
                            );

                            Notification::make()
                                ->title('Supplier invoice confirmed')
                                ->body('A draft Finance journal entry has been created for review.')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Supplier invoice could not be confirmed')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
