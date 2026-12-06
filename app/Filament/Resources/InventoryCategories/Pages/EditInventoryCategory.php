<?php

namespace App\Filament\Resources\InventoryCategories\Pages;

use App\Filament\Resources\InventoryCategories\InventoryCategoryResource;
use App\Models\InventoryCategory;
use App\Services\ValidateInventoryCategoryParent;
use Filament\Resources\Pages\EditRecord;

class EditInventoryCategory extends EditRecord
{
    protected static string $resource = InventoryCategoryResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var InventoryCategory $record */
        $record = $this->getRecord();

        app(ValidateInventoryCategoryParent::class)->validate(
            isset($data['parent_id']) ? (int) $data['parent_id'] : null,
            $record
        );

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
