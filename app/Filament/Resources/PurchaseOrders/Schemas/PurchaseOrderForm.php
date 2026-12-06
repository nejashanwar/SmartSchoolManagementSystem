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
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Purchase Order Information')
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
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('items', []))
                        ->disabled(fn (?PurchaseOrder $record): bool => $record !== null)
                        ->required()
                        ->native(false),

                    Select::make('supplier_id')
                        ->label('Supplier')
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
                        ->required(),

                    DatePicker::make('expected_delivery_date')
                        ->label('Expected Delivery Date')
                        ->minDate(fn (Get $get) => $get('order_date')),

                    Textarea::make('delivery_address')
                        ->label('Delivery Address')
                        ->rows(2)
                        ->maxLength(5000),

                    Textarea::make('delivery_instructions')
                        ->label('Delivery Instructions')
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
                ->description('Choose items from the approved Purchase Request. One Purchase Order is for one supplier.')
                ->schema([
                    Repeater::make('items')
                        ->label('Items')
                        ->schema([
                            Select::make('purchase_request_item_id')
                                ->label('Requested Item')
                                ->options(fn (Get $get): array => filled($get('../../purchase_request_id'))
                                    ? PurchaseRequestItem::query()
                                        ->where('purchase_request_id', $get('../../purchase_request_id'))
                                        ->orderBy('id')
                                        ->get()
                                        ->mapWithKeys(function (PurchaseRequestItem $item): array {
                                            $label = $item->item_name
                                                . ' — Requested: ' . number_format((float) $item->quantity, 3)
                                                . ' ' . $item->unit_name;

                                            return [$item->id => $label];
                                        })
                                        ->all()
                                    : [])
                                ->searchable()
                                ->live()
                                ->required()
                                ->native(false),

                            TextInput::make('quantity')
                                ->label('Order Quantity')
                                ->numeric()
                                ->minValue(0.001)
                                ->step(0.001)
                                ->required(),

                            TextInput::make('unit_price')
                                ->label('Unit Price (ETB)')
                                ->numeric()
                                ->minValue(0)
                                ->step(0.01)
                                ->default(0)
                                ->required(),

                            TextInput::make('tax_rate')
                                ->label('Tax Rate (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->step(0.001)
                                ->default(0),

                            Textarea::make('notes')
                                ->label('Item Notes')
                                ->rows(2)
                                ->maxLength(5000)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(1)
                        ->minItems(1)
                        ->maxItems(200)
                        ->addActionLabel('Add Another Item')
                        ->reorderableWithButtons()
                        ->collapsible()
                        ->columnSpanFull(),
                ]),

            Section::make('Financial Adjustments & Notes')
                ->columns(2)
                ->schema([
                    TextInput::make('discount_amount')
                        ->label('Discount (ETB)')
                        ->numeric()
                        ->minValue(0)
                        ->step(0.01)
                        ->default(0),

                    Textarea::make('notes')
                        ->label('Additional Notes')
                        ->rows(3)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
