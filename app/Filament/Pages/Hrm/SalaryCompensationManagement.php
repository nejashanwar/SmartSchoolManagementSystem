<?php

namespace App\Filament\Pages\Hrm;

use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\HrmEmployeeSalaryAllocationResource;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryAllocations\Pages\ListHrmEmployeeSalaryAllocations;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\HrmEmployeeSalaryStructureResource;
use App\Filament\Clusters\PayrollManagement\Resources\HrmEmployeeSalaryStructures\Pages\ListHrmEmployeeSalaryStructures;
use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\HrmPayrollBudgetResource;
use App\Filament\Clusters\PayrollManagement\Resources\HrmPayrollBudgets\Pages\ListHrmPayrollBudgets;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\HrmSalaryComponentResource;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryComponents\Pages\ListHrmSalaryComponents;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\HrmSalaryGradeResource;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryGrades\Pages\ListHrmSalaryGrades;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\HrmSalaryStructureResource;
use App\Filament\Clusters\PayrollManagement\Resources\HrmSalaryStructures\Pages\ListHrmSalaryStructures;
use Filament\Pages\Page;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SalaryCompensationManagement extends Page
{
    protected string $view = 'filament.pages.hrm.salary-compensation-management';

    protected static ?string $slug = 'salary-compensation-management';

    protected static ?string $navigationLabel = 'Salary & Compensation Management';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 2;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return collect([
            HrmPayrollBudgetResource::class,
            HrmSalaryGradeResource::class,
            HrmSalaryComponentResource::class,
            HrmSalaryStructureResource::class,
            HrmEmployeeSalaryStructureResource::class,
            HrmEmployeeSalaryAllocationResource::class,
        ])->contains(
            fn (string $resource): bool => $resource::canViewAny(),
        );
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Salary & Compensation Management')
                ->persistTabInQueryString('salary-compensation-tab')
                ->tabs([
                    Tab::make('Salary Budget Management')
                        ->visible(fn (): bool => HrmPayrollBudgetResource::canViewAny())
                        ->schema([
                            Livewire::make(ListHrmPayrollBudgets::class)
                                ->columnSpanFull(),
                        ]),

                    Tab::make('Salary Grades')
                        ->visible(fn (): bool => HrmSalaryGradeResource::canViewAny())
                        ->schema([
                            Livewire::make(ListHrmSalaryGrades::class)
                                ->columnSpanFull(),
                        ]),

                    Tab::make('Salary Components')
                        ->visible(fn (): bool => HrmSalaryComponentResource::canViewAny())
                        ->schema([
                            Livewire::make(ListHrmSalaryComponents::class)
                                ->columnSpanFull(),
                        ]),

                    Tab::make('Salary Structures')
                        ->visible(fn (): bool => HrmSalaryStructureResource::canViewAny())
                        ->schema([
                            Livewire::make(ListHrmSalaryStructures::class)
                                ->columnSpanFull(),
                        ]),

                    Tab::make('Employee Salary Structures')
                        ->visible(fn (): bool => HrmEmployeeSalaryStructureResource::canViewAny())
                        ->schema([
                            Livewire::make(ListHrmEmployeeSalaryStructures::class)
                                ->columnSpanFull(),
                        ]),

                    Tab::make('Employee Salary Allocations')
                        ->visible(fn (): bool => HrmEmployeeSalaryAllocationResource::canViewAny())
                        ->schema([
                            Livewire::make(ListHrmEmployeeSalaryAllocations::class)
                                ->columnSpanFull(),
                        ]),
                ])
                ->columnSpanFull(),
        ]);
    }
}
