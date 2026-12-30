<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\PayrollApprovalsTab;
use App\Livewire\Hrm\PayrollPaymentsReconciliationTab;
use App\Livewire\Hrm\PayrollProcessingTab;
use App\Livewire\Hrm\SalaryBudgetPlanningTab;
use App\Livewire\Hrm\SalaryStructuresComponentsTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class PayrollManagement extends HrmTabbedPage
{
    protected static ?string $slug = 'hrm/payroll-management';

    protected static ?string $navigationLabel = 'Payroll Management';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 5;

    protected static function pagePermission(): string
    {
        return 'ViewAny:PayrollManagement';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'salary-budget-planning' => static::tab('Salary & Budget Planning', 'Finance budgets and employee salary allocations.'),
            'salary-structures-components' => static::tab('Salary Structures & Components', 'Effective-dated salary structures, earnings and deductions.'),
            'payroll-processing' => static::tab('Payroll Processing', 'Payroll periods, calculation and review.'),
            'payroll-approvals' => static::tab('Payroll Approvals', 'HR review, Finance verification and management approval.'),
            'payroll-payments-reconciliation' => static::tab('Payroll Payments & Reconciliation', 'Employee payments, outstanding balances and Finance reconciliation.'),
        ];
    }

    protected static function tabPermission(string $key): string
    {
        return 'View:'.match ($key) {
            'salary-budget-planning' => 'PayrollBudgetPlanning',
            'salary-structures-components' => 'PayrollSalaryStructures',
            'payroll-processing' => 'PayrollProcessing',
            'payroll-approvals' => 'PayrollApprovals',
            'payroll-payments-reconciliation' => 'PayrollPayments',
            default => 'PayrollManagementTab',
        };
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'salary-budget-planning' => SalaryBudgetPlanningTab::class,
            'salary-structures-components' => SalaryStructuresComponentsTab::class,
            'payroll-processing' => PayrollProcessingTab::class,
            'payroll-approvals' => PayrollApprovalsTab::class,
            'payroll-payments-reconciliation' => PayrollPaymentsReconciliationTab::class,
            default => null,
        };
    }
}
