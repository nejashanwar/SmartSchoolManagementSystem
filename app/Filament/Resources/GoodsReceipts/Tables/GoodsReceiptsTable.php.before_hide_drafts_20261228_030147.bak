<?php

namespace App\Filament\Resources\GoodsReceipts\Tables;

use App\Models\GoodsReceipt;
use App\Services\GoodsReceiptService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class GoodsReceiptsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('receipt_number')
                    ->label('Receipt Number')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('purchaseOrder.po_number')
                    ->label('Purchase Order')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('store.name')
                    ->label('Receiving Store')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('receipt_date')
                    ->label('Receipt Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('inspection_status')
                    ->label('Inspection')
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

                TextColumn::make('status')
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

                TextColumn::make('creator.name')
                    ->label('Created By')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Receipt Status')
                    ->options([
                        GoodsReceipt::STATUS_DRAFT => 'Draft',
                        GoodsReceipt::STATUS_RECEIVED => 'Received',
                    ]),

                SelectFilter::make('inspection_status')
                    ->label('Inspection Status')
                    ->options([
                        GoodsReceipt::INSPECTION_PENDING => 'Pending',
                        GoodsReceipt::INSPECTION_PASSED => 'Passed',
                        GoodsReceipt::INSPECTION_PARTIAL => 'Partially Accepted',
                        GoodsReceipt::INSPECTION_REJECTED => 'Rejected',
                    ]),

                SelectFilter::make('store_id')
                    ->label('Store')
                    ->relationship('store', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),

                EditAction::make()
                    ->visible(fn (GoodsReceipt $record): bool =>
                        auth()->user()?->can('update', $record) ?? false
                    ),

                Action::make('confirmReceived')
                    ->label('Confirm Received')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Confirm Goods Receipt')
                    ->modalDescription('Only receipts marked Passed or Partially Accepted can be confirmed. Accepted quantities will be added to stock; damaged quantities will not.')
                    ->visible(fn (GoodsReceipt $record): bool =>
                        auth()->user()?->can('confirm', $record) ?? false
                    )
                    ->action(function (GoodsReceipt $record): void {
                        try {
                            app(GoodsReceiptService::class)->confirmReceived(
                                $record,
                                auth()->user(),
                            );

                            Notification::make()
                                ->title('Goods Receipt confirmed successfully')
                                ->body('Stock and Purchase Order quantities have been updated.')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Goods Receipt could not be confirmed')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
