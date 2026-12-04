<?php

namespace App\Filament\Resources\GradeRegistrationFees;

use App\Filament\Resources\GradeRegistrationFees\Pages\CreateGradeRegistrationFee;
use App\Filament\Resources\GradeRegistrationFees\Pages\ListGradeRegistrationFees;
use App\Filament\Resources\GradeRegistrationFees\Schemas\GradeRegistrationFeeForm;
use App\Filament\Resources\GradeRegistrationFees\Tables\GradeRegistrationFeesTable;
use App\Models\GradeRegistrationFee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class GradeRegistrationFeeResource extends Resource
{
    protected static ?string $model = GradeRegistrationFee::class;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;
    protected static string|UnitEnum|null $navigationGroup = 'Fee Management';
    protected static ?string $navigationLabel = 'Registration Fees';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:GradeRegistrationFee') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:GradeRegistrationFee') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return GradeRegistrationFeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GradeRegistrationFeesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradeRegistrationFees::route('/'),
            'create' => CreateGradeRegistrationFee::route('/create'),
        ];
    }
}
