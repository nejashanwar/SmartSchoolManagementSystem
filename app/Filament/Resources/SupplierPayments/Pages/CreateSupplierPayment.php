<?php

namespace App\Filament\Resources\SupplierPayments\Pages;

use App\Filament\Resources\SupplierPayments\SupplierPaymentResource;
use App\Models\SupplierPayment;
use App\Services\SupplierPaymentService;
use Filament\Resources\Pages\CreateRecord;

class CreateSupplierPayment extends CreateRecord
{
    protected static string $resource = SupplierPaymentResource::class;

    protected function handleRecordCreation(array $data): SupplierPayment
    {
        return app(SupplierPaymentService::class)->createDraft(
            auth()->user(),
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return SupplierPaymentResource::getUrl('view', [
            'record' => $this->record,
        ]);
    }
}
