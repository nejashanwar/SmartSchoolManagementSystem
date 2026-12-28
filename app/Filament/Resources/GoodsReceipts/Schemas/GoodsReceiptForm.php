<?php

namespace App\Filament\Resources\GoodsReceipts\Schemas;

use App\Models\GoodsReceipt;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class GoodsReceiptForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Goods Receipt Information')
                ->description('Select the Purchase Order, receiving store and receipt details.')
                ->columns(2)
                ->schema([
                    Select::make('purchase_order_id')
                        ->label('Purchase Order')
                        ->options(fn (): array => PurchaseOrder::query()
                            ->with('supplier')
                            ->whereIn('status', [
                                PurchaseOrder::STATUS_ORDERED,
                                PurchaseOrder::STATUS_PARTIALLY_RECEIVED,
                            ])
                            ->whereHas('items', fn ($query) => $query->where('unit_price', '>', 0))
                            ->whereDoesntHave('items', function ($query) {
                                $query->where(function ($invalid) {
                                    $invalid->where('quantity', '<=', 0)
                                        ->orWhere('unit_price', '<=', 0);
                                });
                            })
                            ->orderByDesc('order_date')
                            ->get()
                            ->mapWithKeys(fn (PurchaseOrder $order): array => [
                                $order->id => $order->po_number
                                    . ' — '
                                    . ($order->supplier?->name ?? 'Unknown supplier')
                                    . ' — '
                                    . $order->status,
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('items', []))
                        ->disabled(fn (?GoodsReceipt $record): bool => $record !== null)
                        ->dehydrated()
                        ->required()
                        ->native(false),

                    Select::make('store_id')
                        ->label('Receiving Store')
                        ->helperText('All goods in this receipt will be received into this store.')
                        ->options(fn (): array => Store::query()
                            ->where('status', 'active')
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required()
                        ->native(false),

                    DatePicker::make('receipt_date')
                        ->label('Receipt Date')
                        ->default(today())
                        ->required()
                        ->native(false),

                    TextInput::make('delivery_note_number')
                        ->label('Delivery Note / Reference Number')
                        ->maxLength(100),

                    Select::make('received_by')
                        ->label('Received By')
                        ->helperText('The staff member who physically received the goods.')
                        ->options(fn (): array => User::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->default(fn () => auth()->id())
                        ->searchable()
                        ->preload()
                        ->native(false),

                    Select::make('inspection_status')
                        ->label('Inspection Status')
                        ->options([
                            GoodsReceipt::INSPECTION_PENDING => 'Pending Inspection',
                            GoodsReceipt::INSPECTION_PASSED => 'Passed',
                            GoodsReceipt::INSPECTION_PARTIAL => 'Partially Accepted',
                            GoodsReceipt::INSPECTION_REJECTED => 'Rejected',
                        ])
                        ->default(GoodsReceipt::INSPECTION_PENDING)
                        ->required()
                        ->live()
                        ->native(false),

                    Textarea::make('inspection_notes')
                        ->label('Inspection Notes')
                        ->rows(2)
                        ->maxLength(5000)
                        ->columnSpanFull(),

                    Textarea::make('notes')
                        ->label('Additional Notes')
                        ->rows(2)
                        ->maxLength(5000)
                        ->columnSpanFull(),
                ]),

            Section::make('Received Items')
                ->description('Enter only the quantities physically delivered now. Damaged goods count toward the Purchase Order received quantity, but not into stock.')
                ->schema([
                    Repeater::make('items')
                        ->label('Receipt Items')
                        ->schema([
                            Select::make('purchase_order_item_id')
                                ->label('Purchase Order Item')
                                ->options(function (Get $get): array {
                                    $orderId = $get('../../purchase_order_id');

                                    if (! $orderId) {
                                        return [];
                                    }

                                    $currentReceiptId = request()->route('record');
                                    $currentReceiptId = is_numeric($currentReceiptId)
                                        ? (int) $currentReceiptId
                                        : null;

                                    return PurchaseOrderItem::query()
                                        ->where('purchase_order_id', $orderId)
                                        ->where('unit_price', '>', 0)
                                        ->orderBy('id')
                                        ->get()
                                        ->map(function (PurchaseOrderItem $item) use ($currentReceiptId) {
                                            $draftReserved = DB::table('goods_receipt_items as gri')
                                                ->join('goods_receipts as gr', 'gr.id', '=', 'gri.goods_receipt_id')
                                                ->where('gr.purchase_order_id', $item->purchase_order_id)
                                                ->where('gr.status', GoodsReceipt::STATUS_DRAFT)
                                                ->where('gri.purchase_order_item_id', $item->id)
                                                ->when(
                                                    $currentReceiptId !== null,
                                                    fn ($query) => $query->where('gr.id', '!=', $currentReceiptId),
                                                )
                                                ->sum('gri.received_quantity');

                                            $remaining = max(
                                                0,
                                                (float) $item->quantity
                                                    - (float) $item->quantity_received
                                                    - (float) $draftReserved,
                                            );

                                            return [
                                                'item' => $item,
                                                'remaining' => $remaining,
                                            ];
                                        })
                                        ->filter(fn (array $row): bool => $row['remaining'] > 0)
                                        ->mapWithKeys(function (array $row): array {
                                            $item = $row['item'];
                                            $remaining = $row['remaining'];

                                            $inventoryLabel = $item->inventory_item_id
                                                ? (
                                                    InventoryItem::query()
                                                        ->whereKey($item->inventory_item_id)
                                                        ->where('is_active', true)
                                                        ->exists()
                                                        ? ''
                                                        : ' — INACTIVE ITEM'
                                                )
                                                : ' — Non-inventory item';

                                            return [
                                                $item->id => $item->item_name
                                                    . ' | Ordered: ' . number_format((float) $item->quantity, 3)
                                                    . ' | Previously received: ' . number_format((float) $item->quantity_received, 3)
                                                    . ' | Remaining: ' . number_format($remaining, 3)
                                                    . $inventoryLabel,
                                            ];
                                        })
                                        ->all();
                                })
                                ->searchable()
                                ->live()
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->required()
                                ->native(false)
                                ->columnSpanFull(),

                            TextInput::make('received_quantity')
                                ->label('Received Now')
                                ->numeric()
                                ->minValue(0.001)
                                ->step(0.001)
                                ->maxValue(function (Get $get): ?float {
                                    $itemId = $get('../purchase_order_item_id');

                                    if (! $itemId) {
                                        return null;
                                    }

                                    $item = PurchaseOrderItem::query()->find($itemId);

                                    if (! $item) {
                                        return null;
                                    }

                                    $currentReceiptId = request()->route('record');
                                    $currentReceiptId = is_numeric($currentReceiptId)
                                        ? (int) $currentReceiptId
                                        : null;

                                    $draftReserved = DB::table('goods_receipt_items as gri')
                                        ->join('goods_receipts as gr', 'gr.id', '=', 'gri.goods_receipt_id')
                                        ->where('gr.purchase_order_id', $item->purchase_order_id)
                                        ->where('gr.status', GoodsReceipt::STATUS_DRAFT)
                                        ->where('gri.purchase_order_item_id', $item->id)
                                        ->when(
                                            $currentReceiptId !== null,
                                            fn ($query) => $query->where('gr.id', '!=', $currentReceiptId),
                                        )
                                        ->sum('gri.received_quantity');

                                    return max(
                                        0,
                                        (float) $item->quantity
                                            - (float) $item->quantity_received
                                            - (float) $draftReserved,
                                    );
                                })
                                ->required(),

                            TextInput::make('damaged_quantity')
                                ->label('Damaged Quantity')
                                ->helperText('This quantity is included in received goods but excluded from stock.')
                                ->numeric()
                                ->default(0)
                                ->minValue(0)
                                ->step(0.001)
                                ->maxValue(fn (Get $get): float => max(
                                    0,
                                    (float) ($get('../received_quantity') ?? 0),
                                ))
                                ->live(),

                            Textarea::make('notes')
                                ->label('Item Notes')
                                ->rows(2)
                                ->maxLength(5000)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->defaultItems(1)
                        ->addActionLabel('Add Another Received Item')
                        ->reorderable(false)
                        ->collapsible()
                        ->required()
                        ->minItems(1)
                        ->maxItems(200)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
