<?php

namespace App\Filament\Resources\PurchaseOrders\Tables;

use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class PurchaseOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('po_number')
                    ->label('PO Number')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('purchaseRequest.request_number')
                    ->label('Purchase Request')
                    ->searchable(),

                TextColumn::make('supplier.name')
                    ->label('Supplier')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('order_date')
                    ->label('Order Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('expected_delivery_date')
                    ->label('Expected Delivery')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('items_count')
                    ->label('Items')
                    ->counts('items'),

                TextColumn::make('grand_total')
                    ->label('Grand Total')
                    ->money('ETB')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PurchaseOrder::STATUS_DRAFT => 'gray',
                        PurchaseOrder::STATUS_ORDERED => 'info',
                        PurchaseOrder::STATUS_PARTIALLY_RECEIVED => 'warning',
                        PurchaseOrder::STATUS_RECEIVED => 'success',
                        PurchaseOrder::STATUS_CANCELLED => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PurchaseOrder::STATUS_DRAFT => 'Draft',
                        PurchaseOrder::STATUS_ORDERED => 'Ordered',
                        PurchaseOrder::STATUS_PARTIALLY_RECEIVED => 'Partially Received',
                        PurchaseOrder::STATUS_RECEIVED => 'Received',
                        PurchaseOrder::STATUS_CANCELLED => 'Cancelled',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        PurchaseOrder::STATUS_DRAFT => 'Draft',
                        PurchaseOrder::STATUS_ORDERED => 'Ordered',
                        PurchaseOrder::STATUS_PARTIALLY_RECEIVED => 'Partially Received',
                        PurchaseOrder::STATUS_RECEIVED => 'Received',
                        PurchaseOrder::STATUS_CANCELLED => 'Cancelled',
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

                Action::make('print')
                    ->label('Print')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (PurchaseOrder $record): string => route(
                        'admin.purchase-orders.print',
                        ['purchaseOrder' => $record->id],
                    ))
                    ->openUrlInNewTab(),


                EditAction::make()
                    ->visible(fn (PurchaseOrder $record): bool => auth()->user()?->can('update', $record) ?? false),

                Action::make('markOrdered')
                    ->label('Order')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Confirm Purchase Order')
                    ->modalDescription('This will mark the draft as an official order. It will not increase stock; stock is updated only when goods are received.')
                    ->visible(fn (PurchaseOrder $record): bool => auth()->user()?->can('order', $record) ?? false)
                    ->action(function (PurchaseOrder $record): void {
                        try {
                            app(PurchaseOrderService::class)->markOrdered(auth()->user(), $record);

                            Notification::make()
                                ->title('Purchase Order marked as ordered')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Purchase Order could not be ordered')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();
                        }
                    }),

                Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PurchaseOrder $record): bool => auth()->user()?->can('cancel', $record) ?? false)
                    ->schema([
                        Textarea::make('cancellation_reason')
                            ->label('Reason for Cancellation')
                            ->required()
                            ->minLength(3)
                            ->maxLength(5000),
                    ])
                    ->requiresConfirmation()
                    ->modalHeading('Cancel Purchase Order')
                    ->action(function (PurchaseOrder $record, array $data): void {
                        try {
                            app(PurchaseOrderService::class)->cancel(
                                auth()->user(),
                                $record,
                                $data['cancellation_reason'],
                            );

                            Notification::make()
                                ->title('Purchase Order cancelled')
                                ->success()
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Purchase Order could not be cancelled')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([]);
    }
}
