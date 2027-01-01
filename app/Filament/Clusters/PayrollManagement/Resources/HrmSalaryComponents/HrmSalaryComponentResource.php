<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents;

use App\Filament\Clusters\PayrollManagement\PayrollManagementCluster;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Pages\CreateHrmSalaryComponent;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Pages\EditHrmSalaryComponent;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Pages\ListHrmSalaryComponents;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Schemas\HrmSalaryComponentForm;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Tables\HrmSalaryComponentsTable;
use App\Models\HrmSalaryComponent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmSalaryComponentResource extends Resource
{
    protected static ?string $navigationParentItem = 'Payroll Management';

    protected static ?string $model = HrmSalaryComponent::class;

    protected static ?string $cluster = PayrollManagementCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Salary Components';

    protected static ?string $modelLabel = 'Salary Component';

    protected static ?string $pluralModelLabel = 'Salary Components';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:HrmSalaryComponent') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:HrmSalaryComponent') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('Update:HrmSalaryComponent') ?? false;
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
        return HrmSalaryComponentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmSalaryComponentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmSalaryComponents::route('/'),
            'create' => CreateHrmSalaryComponent::route('/create'),
            'edit' => EditHrmSalaryComponent::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

}
