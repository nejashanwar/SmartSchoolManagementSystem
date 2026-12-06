<?php

namespace App\Filament\Resources\MeasurementUnits;

use App\Filament\Resources\MeasurementUnits\Pages\CreateMeasurementUnit;
use App\Filament\Resources\MeasurementUnits\Pages\EditMeasurementUnit;
use App\Filament\Resources\MeasurementUnits\Pages\ListMeasurementUnits;
use App\Filament\Resources\MeasurementUnits\Pages\ViewMeasurementUnit;
use App\Filament\Resources\MeasurementUnits\Schemas\MeasurementUnitForm;
use App\Filament\Resources\MeasurementUnits\Tables\MeasurementUnitsTable;
use App\Models\MeasurementUnit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MeasurementUnitResource extends Resource
{
    protected static ?string $model = MeasurementUnit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Resource Management';

    protected static ?string $navigationParentItem = 'Inventory & Stock Management';

    protected static ?string $navigationLabel = 'Measurement Units';

    protected static ?string $modelLabel = 'Measurement Unit';

    protected static ?string $pluralModelLabel = 'Measurement Units';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return MeasurementUnitForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MeasurementUnitsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMeasurementUnits::route('/'),
            'create' => CreateMeasurementUnit::route('/create'),
            'view' => ViewMeasurementUnit::route('/{record}'),
            'edit' => EditMeasurementUnit::route('/{record}/edit'),
        ];
    }
}
