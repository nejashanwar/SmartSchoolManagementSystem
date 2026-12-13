<?php

namespace App\Filament\Resources\SupplierInvoices\Schemas;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class SupplierInvoiceForm
{
    private static function toMilliunits(string|int|float $quantity): int
    {
        return (int) round(((float) $quantity) * 1000);
    }

    private static function alreadyInvoiced(GoodsReceiptItem $item): int
    {
        $lines = $item->supplierInvoiceItems()
            ->whereHas('supplierInvoice', fn ($query) => $query->whereIn('status', [
                SupplierInvoice::STATUS_CONFIRMED,
                SupplierInvoice::STATUS_PARTIALLY_PAID,
                SupplierInvoice::STATUS_PAID,
            ]))
            ->get(['quantity']);

        return $lines->sum(
            fn (SupplierInvoiceItem $line): int => self::toMilliunits($line->quantity)
        );
    }

    private static function remainingQuantity(GoodsReceiptItem $item): float
    {
        $accepted = self::toMilliunits($item->received_quantity)
            - self::toMilliunits($item->damaged_quantity);

        $remaining = max(0, $accepted - self::alreadyInvoiced($item));

        return $remaining / 1000;
    }

    private static function eligibleReceiptItem(GoodsReceiptItem $item): bool
    {
        $receipt = $item->goodsReceipt;

        return $receipt !== null
            && $receipt->status === GoodsReceipt::STATUS_RECEIVED
            && $receipt->inspection_status !== GoodsReceipt::INSPECTION_REJECTED
            && $item->condition !== GoodsReceiptItem::CONDITION_DAMAGED
            && self::toMilliunits($item->received_quantity)
                > self::toMilliunits($item->damaged_quantity)
            && self::remainingQuantity($item) > 0;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Supplier Invoice Information')
                ->description('Enter the supplier invoice details exactly as shown on the supplier document.')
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
                        ->afterStateUpdated(fn (Set $set) => $set('items', []))
                        ->required()
                        ->native(false),

                    TextInput::make('invoice_number')
                        ->label('Supplier Invoice Number')
                        ->placeholder('Enter the supplier document number')
                        ->maxLength(100)
                        ->required(),

                    DatePicker::make('invoice_date')
                        ->label('Invoice Date')
                        ->default(today())
                        ->required()
                        ->native(false),

                    DatePicker::make('due_date')
                        ->label('Payment Due Date')
                        ->helperText('Must be on or after the invoice date.')
                        ->minDate(fn (Get $get) => $get('invoice_date'))
                        ->native(false),

                    Textarea::make('notes')
                        ->label('Notes')
                        ->rows(2)
                        ->maxLength(10000)
                        ->columnSpanFull(),
                ]),

            Section::make('Goods Receipt Items')
                ->description('Only accepted, confirmed Goods Receipt quantities that have not already been invoiced are available. Damaged quantities are excluded.')
                ->schema([
                    Repeater::make('items')
                        ->label('Invoice Lines')
                        ->schema([
                            Select::make('goods_receipt_item_id')
                                ->label('Accepted Goods Receipt Item')
                                ->options(function (Get $get): array {
                                    $supplierId = $get('../../supplier_id');

                                    if (! filled($supplierId)) {
                                        return [];
                                    }

                                    return GoodsReceiptItem::query()
                                        ->with('goodsReceipt')
                                        ->whereHas('goodsReceipt', function ($query) use ($supplierId): void {
                                            $query
                                                ->where('supplier_id', $supplierId)
                                                ->where('status', GoodsReceipt::STATUS_RECEIVED)
                                                ->where('inspection_status', '!=', GoodsReceipt::INSPECTION_REJECTED);
                                        })
                                        ->orderByDesc('id')
                                        ->get()
                                        ->filter(fn (GoodsReceiptItem $item): bool => self::eligibleReceiptItem($item))
                                        ->mapWithKeys(function (GoodsReceiptItem $item): array {
                                            $receipt = $item->goodsReceipt;

                                            $label = $item->item_name
                                                .' — GR: '.$receipt->receipt_number
                                                .' — Accepted: '.number_format(
                                                    self::remainingQuantity($item),
                                                    3,
                                                )
                                                .' '.$item->unit_name
                                                .' — Unit cost: '.number_format(
                                                    (float) $item->unit_cost,
                                                    2,
                                                ).' ETB';

                                            return [$item->id => $label];
                                        })
                                        ->all();
                                })
                                ->searchable()
                                ->live()
                                ->required()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->afterStateUpdated(function (Set $set, Get $get): void {
                                    $itemId = $get('goods_receipt_item_id');

                                    if (! filled($itemId)) {
                                        $set('unit_price', null);

                                        return;
                                    }

                                    $item = GoodsReceiptItem::query()->find($itemId);

                                    $set(
                                        'unit_price',
                                        $item ? number_format((float) $item->unit_cost, 2, '.', '') : null,
                                    );
                                })
                                ->native(false)
                                ->columnSpanFull(),

                            TextInput::make('quantity')
                                ->label('Invoice Quantity')
                                ->numeric()
                                ->minValue(0.001)
                                ->step(0.001)
                                ->maxValue(function (Get $get): ?float {
                                    $itemId = $get('../goods_receipt_item_id');

                                    if (! filled($itemId)) {
                                        return null;
                                    }

                                    $item = GoodsReceiptItem::query()
                                        ->with('goodsReceipt')
                                        ->find($itemId);

                                    if (! $item || ! self::eligibleReceiptItem($item)) {
                                        return 0;
                                    }

                                    return self::remainingQuantity($item);
                                })
                                ->required()
                                ->helperText(function (Get $get): string {
                                    $itemId = $get('goods_receipt_item_id');

                                    if (! filled($itemId)) {
                                        return 'Select a Goods Receipt item first.';
                                    }

                                    $item = GoodsReceiptItem::query()
                                        ->with('goodsReceipt')
                                        ->find($itemId);

                                    if (! $item || ! self::eligibleReceiptItem($item)) {
                                        return 'This Goods Receipt item is no longer eligible for invoicing.';
                                    }

                                    return 'Maximum uninvoiced accepted quantity: '
                                        .number_format(self::remainingQuantity($item), 3)
                                        .' '.$item->unit_name;
                                }),

                            TextInput::make('unit_price')
                                ->label('Unit Price (ETB)')
                                ->numeric()
                                ->minValue(0.01)
                                ->step(0.01)
                                ->required()
                                ->disabled()
                                ->dehydrated()
                                ->helperText('Automatically taken from the Goods Receipt. Price changes are not allowed.'),

                            Textarea::make('notes')
                                ->label('Line Notes')
                                ->rows(2)
                                ->maxLength(5000)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->maxItems(200)
                        ->addActionLabel('Add Another Invoice Item')
                        ->reorderable(false)
                        ->collapsible()
                        ->required()
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
