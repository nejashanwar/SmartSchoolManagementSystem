<?php

namespace App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades;

use App\Filament\Clusters\PayrollManagement\PayrollManagementCluster;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Pages\CreateHrmSalaryGrade;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Pages\EditHrmSalaryGrade;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Pages\ListHrmSalaryGrades;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Schemas\HrmSalaryGradeForm;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Tables\HrmSalaryGradesTable;
use App\Models\HrmSalaryGrade;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HrmSalaryGradeResource extends Resource
{
    protected static ?string $navigationParentItem = 'Payroll Management';

    protected static ?string $model = HrmSalaryGrade::class;

    protected static ?string $cluster = PayrollManagementCluster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Salary Grades';

    protected static ?string $modelLabel = 'Salary Grade';

    protected static ?string $pluralModelLabel = 'Salary Grades';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('ViewAny:HrmSalaryGrade') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('Create:HrmSalaryGrade') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('Update:HrmSalaryGrade') ?? false;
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
        return HrmSalaryGradeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HrmSalaryGradesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHrmSalaryGrades::route('/'),
            'create' => CreateHrmSalaryGrade::route('/create'),
            'edit' => EditHrmSalaryGrade::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

}
