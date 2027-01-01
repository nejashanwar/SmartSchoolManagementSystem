<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures;

use App\Filament\Clusters\PayrollManagement\PayrollManagementCluster;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Pages\CreateHrmSalaryStructure;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Pages\EditHrmSalaryStructure;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Pages\ListHrmSalaryStructures;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Schemas\HrmSalaryStructureForm;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Tables\HrmSalaryStructuresTable;
use App\Models\HrmSalaryStructure;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmSalaryStructureResource extends Resource
{
    protected static ?string $navigationParentItem = 'Payroll Management';

    protected static ?string $model = HrmSalaryStructure::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Salary Structures & Components';

    protected static ?string $modelLabel = 'Salary Structure';

    protected static ?string $pluralModelLabel = 'Salary Structures & Components';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = PayrollManagementCluster::class;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:HrmSalaryStructure') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:HrmSalaryStructure') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('Update:HrmSalaryStructure') ?? false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return HrmSalaryStructureForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmSalaryStructuresTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmSalaryStructures::route('/'),
            'create' => CreateHrmSalaryStructure::route('/create'),
            'edit' => EditHrmSalaryStructure::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

}
