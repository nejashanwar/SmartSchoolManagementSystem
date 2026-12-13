<?php

namespace App\Filament\Resources\SupplierInvoices;

use App\Filament\Resources\SupplierInvoices\Pages\CreateSupplierInvoice;
use App\Filament\Resources\SupplierInvoices\Pages\ListSupplierInvoices;
use App\Filament\Resources\SupplierInvoices\Pages\ViewSupplierInvoice;
use App\Filament\Resources\SupplierInvoices\Schemas\SupplierInvoiceForm;
use App\Filament\Resources\SupplierInvoices\Schemas\SupplierInvoiceInfolist;
use App\Filament\Resources\SupplierInvoices\Tables\SupplierInvoicesTable;
use App\Models\SupplierInvoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SupplierInvoiceResource extends Resource
{
    protected static ?string $model = SupplierInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Resource Management';

    protected static ?string $navigationParentItem = 'Procurement Management';

    protected static ?string $navigationLabel = 'Supplier Invoices';

    protected static ?string $modelLabel = 'Supplier Invoice';

    protected static ?string $pluralModelLabel = 'Supplier Invoices';

    protected static ?int $navigationSort = 11;

    public static function form(Schema $schema): Schema
    {
        return SupplierInvoiceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SupplierInvoiceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupplierInvoicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupplierInvoices::route('/'),
            'create' => CreateSupplierInvoice::route('/create'),
            'view' => ViewSupplierInvoice::route('/{record}'),
        ];
    }
}
