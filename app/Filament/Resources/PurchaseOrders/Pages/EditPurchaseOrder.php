<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Filament\Resources\Pages\EditRecord;

class EditPurchaseOrder extends EditRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = $this->record->items
            ->map(fn ($item): array => [
                'purchase_request_item_id' => $item->purchase_request_item_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'notes' => $item->notes,
            ])
            ->all();

        return $data;
    }

    protected function handleRecordUpdate($record, array $data): PurchaseOrder
    {
        return app(PurchaseOrderService::class)->updateDraft(
            auth()->user(),
            $record,
            $data,
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return PurchaseOrderResource::getUrl('view', [
            'record' => $this->record,
        ]);
    }
}
