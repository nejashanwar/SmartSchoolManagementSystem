<?php

namespace App\Filament\Resources\SupplierPayments\Schemas;

use App\Models\ChartOfAccount;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SupplierPaymentForm
{
    private static function eligibleInvoices(int|string|null $supplierId)
    {
        if (! filled($supplierId)) {
            return collect();
        }

        return SupplierInvoice::query()
            ->where('supplier_id', $supplierId)
            ->whereIn('status', [
                SupplierInvoice::STATUS_CONFIRMED,
                SupplierInvoice::STATUS_PARTIALLY_PAID,
            ])
            ->where('balance_due', '>', 0)
            ->orderBy('invoice_date')
            ->orderBy('invoice_number')
            ->get();
    }

    private static function accountQuery(string|null $method)
    {
        $query = ChartOfAccount::query()
            ->where('account_type', ChartOfAccount::TYPE_ASSET)
            ->where('is_active', true)
            ->where('is_group', false)
            ->where('is_cash_account', true);

        return match ($method) {
            SupplierPayment::METHOD_CASH => $query->where(function ($q): void {
                $q->whereNull('account_subtype')
                    ->orWhere('account_subtype', '');
            }),
            SupplierPayment::METHOD_BANK_TRANSFER => $query->where(
                'account_subtype',
                'bank',
            ),
            SupplierPayment::METHOD_MOBILE_MONEY => $query->where(
                'account_subtype',
                'mobile_money',
            ),
            SupplierPayment::METHOD_CARD_OTHER => $query,
            default => $query->whereRaw('1 = 0'),
        };
    }

    private static function allocationTotal(?array $allocations): string
    {
        $cents = collect($allocations ?? [])
            ->sum(fn (array $row): int => (int) round(
                ((float) ($row['amount'] ?? 0)) * 100
            ));

        return number_format($cents / 100, 2, '.', '');
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Supplier Payment Information')
                ->description('Record a payment against one or more confirmed invoices belonging to the selected supplier.')
                ->columns(2)
                ->schema([
                    Select::make('supplier_id')
                        ->label('Supplier')
                        ->options(fn (): array => Supplier::query()
                            ->where('status', 'active')
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Supplier $supplier): array => [
                                $supplier->id => $supplier->code.' — '.$supplier->name,
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('allocations', []);
                            $set('amount', '0.00');
                        })
                        ->required()
                        ->native(false),

                    DatePicker::make('payment_date')
                        ->label('Payment Date')
                        ->default(today())
                        ->required()
                        ->native(false),

                    Select::make('payment_method')
                        ->label('Payment Method')
                        ->options([
                            SupplierPayment::METHOD_CASH => 'Cash',
                            SupplierPayment::METHOD_BANK_TRANSFER => 'Bank Transfer',
                            SupplierPayment::METHOD_MOBILE_MONEY => 'Mobile Money',
                            SupplierPayment::METHOD_CARD_OTHER => 'Card / Other',
                        ])
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('chart_of_account_id', null))
                        ->required()
                        ->native(false),

                    Select::make('chart_of_account_id')
                        ->label('Cash / Bank Account')
                        ->options(function (Get $get): array {
                            return self::accountQuery($get('payment_method'))
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (ChartOfAccount $account): array => [
                                    $account->id => $account->code.' — '.$account->name,
                                ])
                                ->all();
                        })
                        ->searchable()
                        ->preload()
                        ->required()
                        ->helperText('Only active, postable Cash/Bank/Mobile Money accounts matching the payment method are available.')
                        ->native(false),

                    TextInput::make('amount')
                        ->label('Total Payment Amount (ETB)')
                        ->numeric()
                        ->prefix('ETB')
                        ->default('0.00')
                        ->disabled()
                        ->dehydrated()
                        ->required()
                        ->helperText('Automatically calculated from the invoice allocations below.'),

                    TextInput::make('reference_number')
                        ->label('Payment Reference')
                        ->placeholder('Bank transaction / transfer reference')
                        ->maxLength(100),

                    Textarea::make('notes')
                        ->label('Notes')
                        ->rows(2)
                        ->maxLength(10000)
                        ->columnSpanFull(),
                ]),

            Section::make('Invoice Allocations')
                ->description('Select unpaid or partially paid invoices belonging to this supplier. The total allocation must equal the payment amount exactly.')
                ->schema([
                    Repeater::make('allocations')
                        ->label('Invoices Paid by This Transaction')
                        ->schema([
                            Select::make('supplier_invoice_id')
                                ->label('Supplier Invoice')
                                ->options(function (Get $get): array {
                                    return self::eligibleInvoices(
                                        $get('../../supplier_id')
                                    )->mapWithKeys(fn (SupplierInvoice $invoice): array => [
                                        $invoice->id => $invoice->invoice_number
                                            .' — Outstanding: '
                                            .number_format((float) $invoice->balance_due, 2)
                                            .' ETB',
                                    ])->all();
                                })
                                ->searchable()
                                ->live()
                                ->required()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->native(false)
                                ->columnSpanFull(),

                            TextInput::make('amount')
                                ->label('Allocated Amount (ETB)')
                                ->numeric()
                                ->prefix('ETB')
                                ->minValue(0.01)
                                ->step(0.01)
                                ->maxValue(function (Get $get): ?float {
                                    $invoiceId = $get('../supplier_invoice_id');

                                    if (! filled($invoiceId)) {
                                        return null;
                                    }

                                    $invoice = SupplierInvoice::query()->find($invoiceId);

                                    return $invoice
                                        ? (float) $invoice->balance_due
                                        : 0;
                                })
                                ->required()
                                ->helperText(function (Get $get): string {
                                    $invoiceId = $get('supplier_invoice_id');

                                    if (! filled($invoiceId)) {
                                        return 'Select an invoice first.';
                                    }

                                    $invoice = SupplierInvoice::query()->find($invoiceId);

                                    if (! $invoice) {
                                        return 'Invoice not found.';
                                    }

                                    return 'Outstanding balance: '
                                        .number_format((float) $invoice->balance_due, 2)
                                        .' ETB';
                                }),
                        ])
                        ->columns(2)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->maxItems(100)
                        ->addActionLabel('Add Another Invoice')
                        ->reorderable(false)
                        ->collapsible()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set, ?array $state): void {
                            $set('amount', self::allocationTotal($state));
                        })
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
