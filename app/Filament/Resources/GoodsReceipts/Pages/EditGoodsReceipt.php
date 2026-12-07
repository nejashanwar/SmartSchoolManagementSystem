<?php

namespace App\Filament\Resources\GoodsReceipts\Pages;

use App\Filament\Resources\GoodsReceipts\GoodsReceiptResource;
use App\Models\GoodsReceipt;
use App\Services\GoodsReceiptService;
use Filament\Resources\Pages\EditRecord;

class EditGoodsReceipt extends EditRecord
{
    protected static string $resource = GoodsReceiptResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = $this->record->items
            ->map(fn ($item): array => [
                'purchase_order_item_id' => $item->purchase_order_item_id,
                'received_quantity' => $item->received_quantity,
                'damaged_quantity' => $item->damaged_quantity,
                'notes' => $item->notes,
            ])
            ->all();

        return $data;
    }

    protected function handleRecordUpdate($record, array $data): GoodsReceipt
    {
        return app(GoodsReceiptService::class)->updateDraft(
            $record,
            auth()->user(),
            $data,
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return GoodsReceiptResource::getUrl('view', [
            'record' => $this->record,
        ]);
    }
}
