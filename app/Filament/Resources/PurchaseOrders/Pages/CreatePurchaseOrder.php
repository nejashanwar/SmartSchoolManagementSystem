<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseOrder extends CreateRecord
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function handleRecordCreation(array $data): PurchaseOrder
    {
        return app(PurchaseOrderService::class)->createDraft(
            auth()->user(),
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return PurchaseOrderResource::getUrl('view', [
            'record' => $this->record,
        ]);
    }
}
