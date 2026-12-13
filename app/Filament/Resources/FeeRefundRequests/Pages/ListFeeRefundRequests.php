<?php

namespace App\Filament\Resources\FeeRefundRequests\Pages;

use App\Filament\Resources\FeeRefundRequests\FeeRefundRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFeeRefundRequests extends ListRecords
{
    protected static string $resource = FeeRefundRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Request Refund')
                ->visible(fn (): bool =>
                    auth()->user()?->can('Create:FeeRefundRequest') ?? false
                ),
        ];
    }
}
