<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\DepartmentsTab;
use App\Livewire\Hrm\EmployeeDocumentsTab;
use App\Livewire\Hrm\EmployeeHistoryTab;
use App\Livewire\Hrm\EmployeesTab;
use App\Livewire\Hrm\PositionsTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class EmployeeManagement extends HrmTabbedPage
{
    protected string $view = 'filament.pages.hrm.employee-management';

    protected static ?string $slug = 'hrm/employee-management';

    protected static ?string $navigationLabel = 'Employee Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 2;

    protected static function pagePermission(): string
    {
        return 'ViewAny:EmployeeManagement';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'employees' => static::tab('Employees', 'Employee records and profiles.'),
            'departments' => static::tab('Departments', 'School departments and their heads.'),
            'positions' => static::tab('Positions', 'Positions, qualifications and teaching classification.'),
            'employee-documents' => static::tab('Employee Documents', 'Private employee documents and verification.'),
            'employee-history' => static::tab('Employee History', 'Employment and lifecycle history.'),
        ];
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'employees' => EmployeesTab::class,
            'departments' => DepartmentsTab::class,
            'positions' => PositionsTab::class,
            'employee-documents' => EmployeeDocumentsTab::class,
            'employee-history' => EmployeeHistoryTab::class,
            default => null,
        };
    }
}
