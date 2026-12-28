<?php

namespace App\Filament\Resources\PurchaseRequests\Tables;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\PurchaseRequestService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class PurchaseRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('request_number')
                    ->label('Request No.')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),

                TextColumn::make('request_date')
                    ->label('Request Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('requester.name')
                    ->label('Requested By')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('purpose')
                    ->label('Purpose')
                    ->limit(55)
                    ->searchable(),

                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items'),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PurchaseRequest::STATUS_DRAFT => 'Draft',
                        PurchaseRequest::STATUS_PENDING_APPROVAL => 'Pending Approval',
                        PurchaseRequest::STATUS_APPROVED => 'Approved',
                        PurchaseRequest::STATUS_REJECTED => 'Rejected',
                        PurchaseRequest::STATUS_CANCELLED => 'Cancelled',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        PurchaseRequest::STATUS_APPROVED => 'success',
                        PurchaseRequest::STATUS_PENDING_APPROVAL => 'warning',
                        PurchaseRequest::STATUS_REJECTED => 'danger',
                        PurchaseRequest::STATUS_CANCELLED => 'gray',
                        default => 'info',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    PurchaseRequest::STATUS_DRAFT => 'Draft',
                    PurchaseRequest::STATUS_PENDING_APPROVAL => 'Pending Approval',
                    PurchaseRequest::STATUS_APPROVED => 'Approved',
                    PurchaseRequest::STATUS_REJECTED => 'Rejected',
                    PurchaseRequest::STATUS_CANCELLED => 'Cancelled',
                ]),
            ])
            ->recordActions([
                ViewAction::make(),

                Action::make('create_purchase_order')
                    ->label('Create Purchase Order')
                    ->icon('heroicon-o-shopping-cart')
                    ->color('primary')
                    ->visible(fn (PurchaseRequest $record): bool =>
                        $record->status === PurchaseRequest::STATUS_APPROVED
                        && (auth()->user()?->can('create', PurchaseOrder::class) ?? false)
                    )
                    ->authorize(fn (PurchaseRequest $record): bool =>
                        $record->status === PurchaseRequest::STATUS_APPROVED
                        && (auth()->user()?->can('create', PurchaseOrder::class) ?? false)
                    )
                    ->url(fn (PurchaseRequest $record): string =>
                        PurchaseOrderResource::getUrl('create', [
                            'purchase_request_id' => $record->getKey(),
                        ])
                    ),

                Action::make('submit')
                    ->label('Submit')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('submit', $record) ?? false
                    )
                    ->authorize(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('submit', $record) ?? false
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Submit Purchase Request')
                    ->modalDescription('This request will be sent for approval. You will no longer be able to edit it.')
                    ->action(function (PurchaseRequest $record): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);

                        try {
                            app(PurchaseRequestService::class)->submit($record, $actor);

                            Notification::make()
                                ->success()
                                ->title('Purchase request submitted')
                                ->body('The request is now waiting for approval.')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->warning()
                                ->title('Request could not be submitted')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->persistent()
                                ->send();
                        }
                    }),

                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('approve', $record) ?? false
                    )
                    ->authorize(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('approve', $record) ?? false
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Approve Purchase Request')
                    ->modalDescription('Are you sure you want to approve this purchase request?')
                    ->action(function (PurchaseRequest $record): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);

                        try {
                            app(PurchaseRequestService::class)->approve($record, $actor);

                            Notification::make()
                                ->success()
                                ->title('Purchase request approved')
                                ->body('The request is approved and can be used for a future purchase order.')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->warning()
                                ->title('Request could not be approved')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->persistent()
                                ->send();
                        }
                    }),

                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('reject', $record) ?? false
                    )
                    ->authorize(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('reject', $record) ?? false
                    )
                    ->schema([
                        Textarea::make('rejection_reason')
                            ->label('Reason for Rejection')
                            ->required()
                            ->maxLength(5000)
                            ->rows(4),
                    ])
                    ->modalHeading('Reject Purchase Request')
                    ->modalSubmitActionLabel('Confirm Rejection')
                    ->action(function (PurchaseRequest $record, array $data): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);

                        try {
                            app(PurchaseRequestService::class)->reject(
                                $record,
                                $actor,
                                $data['rejection_reason'],
                            );

                            Notification::make()
                                ->warning()
                                ->title('Purchase request rejected')
                                ->body('The rejection reason has been recorded.')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->warning()
                                ->title('Request could not be rejected')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->persistent()
                                ->send();
                        }
                    }),

                Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->visible(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('cancel', $record) ?? false
                    )
                    ->authorize(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('cancel', $record) ?? false
                    )
                    ->requiresConfirmation()
                    ->modalHeading('Cancel Purchase Request')
                    ->modalDescription('This request will be cancelled. This action cannot be undone.')
                    ->action(function (PurchaseRequest $record): void {
                        $actor = auth()->user();
                        abort_unless($actor instanceof User, 403);

                        try {
                            app(PurchaseRequestService::class)->cancel($record, $actor);

                            Notification::make()
                                ->success()
                                ->title('Purchase request cancelled')
                                ->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->warning()
                                ->title('Request could not be cancelled')
                                ->body(collect($exception->errors())->flatten()->implode(' '))
                                ->persistent()
                                ->send();
                        }
                    }),

                EditAction::make()
                    ->visible(fn (PurchaseRequest $record): bool =>
                        auth()->user()?->can('update', $record) ?? false
                    ),
            ])
            ->toolbarActions([]);
    }
}
