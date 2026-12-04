<?php

namespace App\Filament\Resources\StudentFeeInvoices\Pages;

use App\Filament\Resources\StudentFeeInvoices\StudentFeeInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStudentFeeInvoices extends ListRecords
{
    protected static string $resource = StudentFeeInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Generate Monthly Invoice')];
    }
}
