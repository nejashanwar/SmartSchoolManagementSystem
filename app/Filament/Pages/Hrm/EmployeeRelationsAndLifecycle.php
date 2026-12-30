<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\DisciplinaryManagementTab;
use App\Livewire\Hrm\EmployeeClearanceTab;
use App\Livewire\Hrm\EmploymentLifecycleHistoryTab;
use App\Livewire\Hrm\PromotionTransferTab;
use App\Livewire\Hrm\SeparationManagementTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class EmployeeRelationsAndLifecycle extends HrmTabbedPage
{
    protected static ?string $slug = 'hrm/employee-relations-lifecycle';

    protected static ?string $navigationLabel = 'Employee Relations & Lifecycle';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 7;

    protected static function pagePermission(): string
    {
        return 'ViewAny:EmployeeRelationsAndLifecycle';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'promotion-transfer' => static::tab('Promotion & Transfer', 'Approved changes to employee department and position.'),
            'disciplinary-management' => static::tab('Disciplinary Management', 'Restricted employee relations cases and decisions.'),
            'separation-management' => static::tab('Separation Management', 'Employee separation, clearance and final settlement.'),
            'employee-clearance' => static::tab('Employee Clearance', 'Department, property, financial and HR clearance.'),
            'employment-lifecycle-history' => static::tab('Employment Lifecycle History', 'Historical employment events and decisions.'),
        ];
    }

    protected static function tabPermission(string $key): string
    {
        return 'View:'.match ($key) {
            'promotion-transfer' => 'PromotionTransfer',
            'disciplinary-management' => 'DisciplinaryManagement',
            'separation-management' => 'SeparationManagement',
            'employee-clearance' => 'EmployeeClearance',
            'employment-lifecycle-history' => 'EmploymentLifecycleHistory',
            default => 'EmployeeRelationsAndLifecycleTab',
        };
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'promotion-transfer' => PromotionTransferTab::class,
            'disciplinary-management' => DisciplinaryManagementTab::class,
            'separation-management' => SeparationManagementTab::class,
            'employee-clearance' => EmployeeClearanceTab::class,
            'employment-lifecycle-history' => EmploymentLifecycleHistoryTab::class,
            default => null,
        };
    }
}
