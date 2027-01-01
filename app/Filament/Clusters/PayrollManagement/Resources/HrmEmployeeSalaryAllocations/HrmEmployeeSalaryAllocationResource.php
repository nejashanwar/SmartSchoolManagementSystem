<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations;

use App\Filament\Clusters\PayrollManagement\PayrollManagementCluster;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Pages\CreateHrmEmployeeSalaryAllocation;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Pages\EditHrmEmployeeSalaryAllocation;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Pages\ListHrmEmployeeSalaryAllocations;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Schemas\HrmEmployeeSalaryAllocationForm;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Tables\HrmEmployeeSalaryAllocationsTable;
use App\Models\HrmEmployeeSalaryAllocation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HrmEmployeeSalaryAllocationResource extends Resource
{
    protected static ?string $navigationParentItem = 'Payroll Management';

    protected static ?string $model = HrmEmployeeSalaryAllocation::class;

    protected static ?string $slug = 'employee-salary-allocations';

    protected static ?string $navigationLabel = 'Employee Salary Allocation';

    protected static ?string $modelLabel = 'Employee Salary Allocation';

    protected static ?string $pluralModelLabel = 'Employee Salary Allocations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $cluster = PayrollManagementCluster::class;

    protected static ?int $navigationSort = 6;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:HrmEmployeeSalaryAllocation') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:HrmEmployeeSalaryAllocation') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('Update:HrmEmployeeSalaryAllocation') ?? false;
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
        return HrmEmployeeSalaryAllocationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmEmployeeSalaryAllocationsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'period',
                'employee',
                'department',
                'position',
                'employeeSalaryStructure.salaryStructure',
                'preparer',
                'hrReviewer',
                'financeVerifier',
                'approver',
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmEmployeeSalaryAllocations::route('/'),
            'create' => CreateHrmEmployeeSalaryAllocation::route('/create'),
            'edit' => EditHrmEmployeeSalaryAllocation::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

}
