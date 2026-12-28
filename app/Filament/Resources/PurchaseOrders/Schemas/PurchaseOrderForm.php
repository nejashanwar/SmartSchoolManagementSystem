<?php

namespace App\Filament\Resources\PurchaseOrders\Schemas;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PurchaseOrderForm
{
    private static function remainingQuantity(
        PurchaseRequestItem $item,
        ?PurchaseOrder $record = null,
    ): float {
        $query = PurchaseOrderItem::query()
            ->where('purchase_request_item_id', $item->id)
            ->whereHas('purchaseOrder', function ($query) use ($record): void {
                $query->where('status', '!=', PurchaseOrder::STATUS_CANCELLED);

                if ($record?->exists) {
                    $query->where('id', '!=', $record->id);
                }
            });

        $alreadyOrdered = (float) $query->sum('quantity');

        return round(max(0, (float) $item->quantity - $alreadyOrdered), 3);
    }

    private static function requestItemsForForm(?int $requestId): array
    {
        if (! $requestId) {
            return [[
                'purchase_request_item_id' => null,
                'quantity' => null,
                'unit_price' => null,
                'tax_rate' => 0,
                'notes' => null,
            ]];
        }

        $request = PurchaseRequest::query()
            ->whereKey($requestId)
            ->where('status', PurchaseRequest::STATUS_APPROVED)
            ->first();

        if (! $request) {
            return [];
        }

        return $request->items()
            ->orderBy('id')
            ->get()
            ->map(function (PurchaseRequestItem $item): ?array {
                $remaining = self::remainingQuantity($item);

                if ($remaining <= 0) {
                    return null;
                }

                return [
                    'purchase_request_item_id' => $item->id,
                    'quantity' => $remaining,
                    'unit_price' => null,
                    'tax_rate' => 0,
                    'notes' => null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Order Information')
                ->description('Enter supplier, order date and delivery information.')
                ->columns(2)
                ->schema([
                    Select::make('purchase_request_id')
                        ->label('Approved Purchase Request')
                        ->options(fn (): array => PurchaseRequest::query()
                            ->where('status', PurchaseRequest::STATUS_APPROVED)
                            ->orderByDesc('approved_at')
                            ->get()
                            ->mapWithKeys(fn (PurchaseRequest $request): array => [
                                $request->id => $request->request_number . ' — ' . $request->purpose,
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->default(fn (): ?int => request()->filled('purchase_request_id')
                            ? request()->integer('purchase_request_id')
                            : null)
                        ->live()
                        ->afterStateUpdated(fn (Set $set, $state) =>
                            $set('items', self::requestItemsForForm(
                                filled($state) ? (int) $state : null
                            ))
                        )
                        ->disabled(fn (?PurchaseOrder $record): bool => $record !== null)
                        ->required()
                        ->native(false),

                    Select::make('supplier_id')
                        ->label('Supplier')
                        ->helperText('Select the active supplier who will provide these goods.')
                        ->options(fn (): array => Supplier::query()
                            ->where('status', 'active')
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(fn (Supplier $supplier): array => [
                                $supplier->id => $supplier->code . ' — ' . $supplier->name,
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->native(false),

                    DatePicker::make('order_date')
                        ->label('Order Date')
                        ->default(today())
                        ->required()
                        ->native(false),

                    DatePicker::make('expected_delivery_date')
                        ->label('Expected Delivery Date')
                        ->helperText('Must be on or after the order date.')
                        ->minDate(fn (Get $get) => $get('order_date'))
                        ->native(false),

                    Textarea::make('delivery_address')
                        ->label('Delivery Address')
                        ->placeholder('Enter the school delivery address')
                        ->rows(2)
                        ->maxLength(5000),

                    Textarea::make('delivery_instructions')
                        ->label('Delivery Instructions')
                        ->placeholder('Example: Deliver to the school store.')
                        ->rows(2)
                        ->maxLength(5000),

                    Textarea::make('payment_terms')
                        ->label('Payment Terms')
                        ->placeholder('Example: Payment within 30 days after delivery')
                        ->rows(2)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),

            Section::make('Purchase Order Items')
                ->description('Select items from the approved request. The form displays only quantities that remain available. One Purchase Order is for one supplier.')
                ->schema([
                    Repeater::make('items')
                        ->label('Items')
                        ->schema([
                            Select::make('purchase_request_item_id')
                                ->label('Requested Item')
                                ->options(function (
                                    Get $get,
                                    ?PurchaseOrder $record,
                                ): array {
                                    $requestId = $get('../../purchase_request_id');

                                    if (! filled($requestId)) {
                                        return [];
                                    }

                                    return PurchaseRequestItem::query()
                                        ->where('purchase_request_id', $requestId)
                                        ->orderBy('id')
                                        ->get()
                                        ->mapWithKeys(function (PurchaseRequestItem $item) use ($record): array {
                                            $remaining = self::remainingQuantity($item, $record);

                                            if ($remaining <= 0) {
                                                return [];
                                            }

                                            $label = $item->item_name
                                                . ' — Remaining: '
                                                . number_format($remaining, 3)
                                                . ' '
                                                . $item->unit_name;

                                            return [$item->id => $label];
                                        })
                                        ->all();
                                })
                                ->searchable()
                                ->live()
                                ->required()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->native(false),

                            TextInput::make('quantity')
                                ->label('Order Quantity')
                                ->numeric()
                                ->minValue(0.001)
                                ->maxValue(function (
                                    Get $get,
                                    ?PurchaseOrder $record,
                                ): ?float {
                                    $itemId = $get('purchase_request_item_id');

                                    if (! filled($itemId)) {
                                        return null;
                                    }

                                    $item = PurchaseRequestItem::query()->find($itemId);

                                    return $item
                                        ? self::remainingQuantity($item, $record)
                                        : null;
                                })
                                ->step(0.001)
                                ->required()
                                ->helperText(function (
                                    Get $get,
                                    ?PurchaseOrder $record,
                                ): string {
                                    $itemId = $get('purchase_request_item_id');

                                    if (! filled($itemId)) {
                                        return 'Select a requested item first.';
                                    }

                                    $item = PurchaseRequestItem::query()->find($itemId);

                                    if (! $item) {
                                        return 'Selected request item could not be found.';
                                    }

                                    return 'Maximum available quantity: '
                                        . number_format(
                                            self::remainingQuantity($item, $record),
                                            3,
                                        )
                                        . ' '
                                        . $item->unit_name;
                                }),

                            TextInput::make('unit_price')
                                ->label('Unit Price (ETB)')
                                ->numeric()
                                ->minValue(0.01)
                                ->maxValue(999999999999.99)
                                ->step(0.01)
                                ->placeholder('Enter actual supplier price per unit')
                                ->required()
                                ->helperText('Unit price must be greater than zero.'),

                            TextInput::make('tax_rate')
                                ->label('Tax Rate (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->step(0.001)
                                ->default(0)
                                ->required(),

                            Textarea::make('notes')
                                ->label('Item Notes')
                                ->rows(2)
                                ->maxLength(5000)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->default(fn (): array => self::requestItemsForForm(
                            request()->filled('purchase_request_id')
                                ? request()->integer('purchase_request_id')
                                : null
                        ))
                        ->minItems(1)
                        ->maxItems(200)
                        ->addActionLabel('Add Another Item')
                        ->reorderableWithButtons()
                        ->collapsible()
                        ->columnSpanFull(),
                ]),

            Section::make('Financial Adjustments & Notes')
                ->description('Add a discount if applicable. The system calculates tax and totals automatically.')
                ->columns(2)
                ->schema([
                    TextInput::make('discount_amount')
                        ->label('Discount (ETB)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(999999999999.99)
                        ->step(0.01)
                        ->default(0)
                        ->helperText('Discount cannot exceed the subtotal.'),

                    Textarea::make('notes')
                        ->label('Additional Notes')
                        ->rows(3)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
