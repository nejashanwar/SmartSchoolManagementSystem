<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures;

use App\Filament\Clusters\PayrollManagement\PayrollManagementCluster;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Pages\CreateHrmEmployeeSalaryStructure;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Pages\EditHrmEmployeeSalaryStructure;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Pages\ListHrmEmployeeSalaryStructures;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Schemas\HrmEmployeeSalaryStructureForm;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Tables\HrmEmployeeSalaryStructuresTable;
use App\Models\HrmEmployeeSalaryStructure;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmEmployeeSalaryStructureResource extends Resource
{
    protected static ?string $navigationParentItem = 'Payroll Management';

    protected static ?string $model = HrmEmployeeSalaryStructure::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?string $navigationLabel = 'Employee Salary Assignments';

    protected static ?string $modelLabel = 'Employee Salary Assignment';

    protected static ?string $pluralModelLabel = 'Employee Salary Assignments';

    protected static ?int $navigationSort = 5;

    protected static ?string $cluster = PayrollManagementCluster::class;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:HrmEmployeeSalaryStructure') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:HrmEmployeeSalaryStructure') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('Update:HrmEmployeeSalaryStructure')
            && in_array($record->status, ['draft'], true);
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
        return HrmEmployeeSalaryStructureForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmEmployeeSalaryStructuresTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmEmployeeSalaryStructures::route('/'),
            'create' => CreateHrmEmployeeSalaryStructure::route('/create'),
            'edit' => EditHrmEmployeeSalaryStructure::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

}
