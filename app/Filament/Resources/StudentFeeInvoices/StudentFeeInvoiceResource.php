<?php

namespace App\Filament\Resources\StudentFeeInvoices;

use App\Filament\Resources\StudentFeeInvoices\Pages\CreateStudentFeeInvoice;
use App\Filament\Resources\StudentFeeInvoices\Pages\ListStudentFeeInvoices;
use App\Filament\Resources\StudentFeeInvoices\Schemas\StudentFeeInvoiceForm;
use App\Filament\Resources\StudentFeeInvoices\Tables\StudentFeeInvoicesTable;
use App\Models\StudentFeeInvoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class StudentFeeInvoiceResource extends Resource
{
    protected static ?string $model = StudentFeeInvoice::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;
    protected static string|UnitEnum|null $navigationGroup = 'Fee Management';
    protected static ?string $navigationLabel = 'Student Invoices';
    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:StudentFeeInvoice') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:StudentFeeInvoice') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return StudentFeeInvoiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentFeeInvoicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentFeeInvoices::route('/'),
            'create' => CreateStudentFeeInvoice::route('/create'),
        ];
    }
}
