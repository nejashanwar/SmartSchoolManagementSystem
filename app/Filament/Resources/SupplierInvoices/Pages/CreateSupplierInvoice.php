<?php

namespace App\Filament\Resources\SupplierInvoices\Pages;

use App\Filament\Resources\SupplierInvoices\SupplierInvoiceResource;
use App\Models\SupplierInvoice;
use App\Services\SupplierInvoiceService;
use Filament\Resources\Pages\CreateRecord;

class CreateSupplierInvoice extends CreateRecord
{
    protected static string $resource = SupplierInvoiceResource::class;

    protected function handleRecordCreation(array $data): SupplierInvoice
    {
        return app(SupplierInvoiceService::class)->createDraft(
            auth()->user(),
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return SupplierInvoiceResource::getUrl('view', [
            'record' => $this->record,
        ]);
    }
}
