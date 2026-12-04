<?php

namespace App\Filament\Resources\GradeMonthlyFees;

use App\Filament\Resources\GradeMonthlyFees\Pages\CreateGradeMonthlyFee;
use App\Filament\Resources\GradeMonthlyFees\Pages\ListGradeMonthlyFees;
use App\Filament\Resources\GradeMonthlyFees\Schemas\GradeMonthlyFeeForm;
use App\Filament\Resources\GradeMonthlyFees\Tables\GradeMonthlyFeesTable;
use App\Models\GradeMonthlyFee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class GradeMonthlyFeeResource extends Resource
{
    protected static ?string $model = GradeMonthlyFee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Fee Management';

    protected static ?string $navigationLabel = 'Monthly Fee Configuration';

    protected static ?string $modelLabel = 'Monthly Fee';

    protected static ?string $pluralModelLabel = 'Monthly Fees';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return GradeMonthlyFeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GradeMonthlyFeesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGradeMonthlyFees::route('/'),
            'create' => CreateGradeMonthlyFee::route('/create'),
        ];
    }
}
