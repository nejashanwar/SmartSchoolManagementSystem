<?php

namespace App\Filament\Resources\GoodsReceipts\Pages;

use App\Filament\Resources\GoodsReceipts\GoodsReceiptResource;
use App\Models\GoodsReceipt;
use App\Services\GoodsReceiptService;
use Filament\Resources\Pages\CreateRecord;

class CreateGoodsReceipt extends CreateRecord
{
    protected static string $resource = GoodsReceiptResource::class;

    protected function handleRecordCreation(array $data): GoodsReceipt
    {
        return app(GoodsReceiptService::class)->createDraft(
            auth()->user(),
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return GoodsReceiptResource::getUrl('view', [
            'record' => $this->record,
        ]);
    }
}
