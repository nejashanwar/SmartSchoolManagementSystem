<?php

namespace App\Filament\Resources\FeeRefundRequests;

use App\Filament\Resources\FeeRefundRequests\Pages\CreateFeeRefundRequest;
use App\Filament\Resources\FeeRefundRequests\Pages\ListFeeRefundRequests;
use App\Models\FeePayment;
use App\Models\FeeRefundRequest;
use App\Models\StudentFeeCredit;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;
use BackedEnum;

class FeeRefundRequestResource extends Resource
{
    protected static ?string $model = FeeRefundRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Fee Management';

    protected static ?string $navigationLabel = 'Fee Refunds';

    protected static ?string $modelLabel = 'Fee Refund Request';

    protected static ?string $pluralModelLabel = 'Fee Refund Requests';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:FeeRefundRequest') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:FeeRefundRequest') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('refund_type')
                ->label('Refund Type')
                ->options([
                    FeeRefundRequest::TYPE_PAYMENT => 'Refund from Original Fee Payment',
                    FeeRefundRequest::TYPE_CREDIT => 'Refund Unused Student Credit',
                ])
                ->required()
                ->live()
                ->native(false),

            Select::make('fee_payment_id')
                ->label('Original Fee Payment')
                ->options(fn (): array => FeePayment::query()
                    ->with('invoice.student')
                    ->orderByDesc('paid_at')
                    ->get()
                    ->mapWithKeys(fn (FeePayment $payment): array => [
                        $payment->id => sprintf(
                            '%s — %s — %s ETB',
                            $payment->receipt_number,
                            $payment->invoice?->student?->full_name ?? 'Student',
                            number_format((float) $payment->amount, 2),
                        ),
                    ])
                    ->all())
                ->searchable()
                ->visible(fn ($get): bool => $get('refund_type') === FeeRefundRequest::TYPE_PAYMENT)
                ->required(fn ($get): bool => $get('refund_type') === FeeRefundRequest::TYPE_PAYMENT),

            Select::make('student_fee_credit_id')
                ->label('Student Credit')
                ->options(fn (): array => StudentFeeCredit::query()
                    ->with('student')
                    ->where('remaining_amount', '>', 0)
                    ->orderBy('student_id')
                    ->get()
                    ->mapWithKeys(fn (StudentFeeCredit $credit): array => [
                        $credit->id => sprintf(
                            '%s — Remaining: %s ETB',
                            $credit->student?->full_name ?? 'Student',
                            number_format((float) $credit->remaining_amount, 2),
                        ),
                    ])
                    ->all())
                ->searchable()
                ->visible(fn ($get): bool => $get('refund_type') === FeeRefundRequest::TYPE_CREDIT)
                ->required(fn ($get): bool => $get('refund_type') === FeeRefundRequest::TYPE_CREDIT),

            TextInput::make('amount')
                ->label('Refund Amount (ETB)')
                ->numeric()
                ->minValue(0.01)
                ->step(0.01)
                ->required(),

            Textarea::make('reason')
                ->label('Reason for Refund')
                ->required()
                ->maxLength(2000)
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('request_number')
                    ->label('Request No.')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('student_name')
                    ->label('Student')
                    ->state(fn (FeeRefundRequest $record): string =>
                        $record->payment?->invoice?->student?->full_name
                        ?? $record->credit?->student?->full_name
                        ?? '—'
                    )
                    ->searchable(),

                TextColumn::make('refund_type')
                    ->label('Refund Type')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        FeeRefundRequest::TYPE_PAYMENT => 'Original Payment',
                        FeeRefundRequest::TYPE_CREDIT => 'Student Credit',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->badge(),

                TextColumn::make('amount')
                    ->label('Amount')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' ETB')
                    ->sortable(),

                TextColumn::make('monthly_amount')
                    ->label('Monthly')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' ETB')
                    ->toggleable(),

                TextColumn::make('registration_amount')
                    ->label('Registration')
                    ->numeric(decimalPlaces: 2)
                    ->suffix(' ETB')
                    ->toggleable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        FeeRefundRequest::STATUS_PENDING => 'warning',
                        FeeRefundRequest::STATUS_APPROVED => 'success',
                        FeeRefundRequest::STATUS_REJECTED => 'danger',
                        FeeRefundRequest::STATUS_PAID => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('requester.name')
                    ->label('Requested By')
                    ->toggleable(),

                TextColumn::make('reviewer.name')
                    ->label('Reviewed By')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('paid_at')
                    ->label('Refund Paid At')
                    ->dateTime()
                    ->placeholder('Not paid')
                    ->toggleable(),

                TextColumn::make('journalEntry.entry_number')
                    ->label('Journal Entry')
                    ->placeholder('Not created')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        FeeRefundRequest::STATUS_PENDING => 'Pending Approval',
                        FeeRefundRequest::STATUS_APPROVED => 'Approved',
                        FeeRefundRequest::STATUS_REJECTED => 'Rejected',
                        FeeRefundRequest::STATUS_PAID => 'Paid',
                    ]),

                SelectFilter::make('refund_type')
                    ->options([
                        FeeRefundRequest::TYPE_PAYMENT => 'Original Payment',
                        FeeRefundRequest::TYPE_CREDIT => 'Student Credit',
                    ]),
            ])
            ->recordActions([
                \Filament\Actions\Action::make('approve')
                    ->label('Approve')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (FeeRefundRequest $record): bool =>
                        $record->status === FeeRefundRequest::STATUS_PENDING
                    )
                    ->authorize(fn (): bool =>
                        auth()->user()?->can('Approve:FeeRefundRequest') ?? false
                    )
                    ->schema([
                        Textarea::make('notes')
                            ->label('Approval Notes')
                            ->maxLength(2000),
                    ])
                    ->action(function (FeeRefundRequest $record, array $data): void {
                        app(\App\Services\FeeRefundService::class)->approve(
                            $record,
                            auth()->user(),
                            $data['notes'] ?? null,
                        );
                    }),

                \Filament\Actions\Action::make('reject')
                    ->label('Reject')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (FeeRefundRequest $record): bool =>
                        $record->status === FeeRefundRequest::STATUS_PENDING
                    )
                    ->authorize(fn (): bool =>
                        auth()->user()?->can('Reject:FeeRefundRequest') ?? false
                    )
                    ->schema([
                        Textarea::make('reason')
                            ->label('Rejection Reason')
                            ->required()
                            ->maxLength(2000),
                    ])
                    ->action(function (FeeRefundRequest $record, array $data): void {
                        app(\App\Services\FeeRefundService::class)->reject(
                            $record,
                            auth()->user(),
                            $data['reason'],
                        );
                    }),

                \Filament\Actions\Action::make('completeRefund')
                    ->label('Pay Refund')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (FeeRefundRequest $record): bool =>
                        $record->status === FeeRefundRequest::STATUS_APPROVED
                    )
                    ->authorize(fn (): bool =>
                        auth()->user()?->can('Complete:FeeRefundRequest') ?? false
                    )
                    ->schema([
                        Select::make('payment_method')
                            ->label('Refund Payment Method')
                            ->options([
                                'cash' => 'Cash',
                                'bank_transfer' => 'Bank Transfer',
                                'mobile_money' => 'Mobile Money',
                                'card_other' => 'Card / Other',
                            ])
                            ->required()
                            ->native(false),

                        TextInput::make('reference')
                            ->label('Transaction Reference')
                            ->maxLength(100),
                    ])
                    ->action(function (FeeRefundRequest $record, array $data): void {
                        app(\App\Services\FeeRefundService::class)->complete(
                            $record,
                            auth()->user(),
                            $data['payment_method'],
                            $data['reference'] ?? null,
                        );
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFeeRefundRequests::route('/'),
            'create' => CreateFeeRefundRequest::route('/create'),
        ];
    }
}
