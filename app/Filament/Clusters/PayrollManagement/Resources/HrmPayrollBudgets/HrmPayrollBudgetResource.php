<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets;

use App\Filament\Clusters\PayrollManagement\PayrollManagementCluster;
use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Pages\CreateHrmPayrollBudget;
use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Pages\EditHrmPayrollBudget;
use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Pages\ListHrmPayrollBudgets;
use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Schemas\HrmPayrollBudgetForm;
use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Tables\HrmPayrollBudgetsTable;
use App\Models\HrmPayrollBudget;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmPayrollBudgetResource extends Resource
{
    protected static ?string $navigationParentItem = 'Payroll Management';

    protected static ?string $model = HrmPayrollBudget::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Salary & Budget Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Payroll Budget';

    protected static ?string $pluralModelLabel = 'Salary & Budget Management';

    protected static ?string $cluster = PayrollManagementCluster::class;


    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:HrmPayrollBudget') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:HrmPayrollBudget') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('Update:HrmPayrollBudget') ?? false;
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
        return HrmPayrollBudgetForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmPayrollBudgetsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmPayrollBudgets::route('/'),
            'create' => CreateHrmPayrollBudget::route('/create'),
            'edit' => EditHrmPayrollBudget::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

}
