<?php

namespace App\Filament\Resources\PurchaseRequests\Pages;

use App\Filament\Resources\PurchaseRequests\PurchaseRequestResource;
use App\Services\PurchaseRequestService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPurchaseRequest extends EditRecord
{
    protected static string $resource = PurchaseRequestResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['items'] = $this->record->items->map(fn ($item): array => [
            'inventory_item_id' => $item->inventory_item_id,
            'item_name' => $item->item_name,
            'measurement_unit_id' => $item->measurement_unit_id,
            'quantity' => $item->quantity,
            'estimated_unit_cost' => $item->estimated_unit_cost,
            'notes' => $item->notes,
        ])->all();

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PurchaseRequestService::class)->updateDraft(
            $record,
            auth()->user(),
            $data,
        );
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
