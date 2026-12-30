<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmEmployee;
use App\Models\HrmEmployeeSalaryAllocation;
use App\Models\HrmPayrollBudget;
use App\Models\HrmPayrollPeriod;
use App\Models\HrmSalaryStructure;
use App\Services\HrmPayrollService;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class SalaryBudgetPlanningTab extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $formsOpen = false;

    public array $periodData = ['code' => '', 'name' => '', 'starts_on' => '', 'ends_on' => '', 'proration_policy' => 'none', 'fixed_proration_divisor' => null, 'payment_due_on' => null];

    public array $budgetData = ['payroll_period_id' => '', 'fiscal_year_id' => '', 'total_budget' => '', 'currency' => 'ETB', 'budget_basis' => 'gross_salary', 'notes' => ''];

    public array $departmentData = ['department_id' => '', 'allocated_amount' => '', 'notes' => ''];

    public array $allocationData = ['payroll_period_id' => '', 'employee_id' => '', 'salary_structure_id' => '', 'notes' => ''];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function toggleForms(): void
    {
        $this->formsOpen = ! $this->formsOpen;
    }

    public function savePeriod(): void
    {
        $data = $this->validate(['periodData.code' => ['required', 'string', 'max:40', Rule::unique('hr_payroll_periods', 'code')], 'periodData.name' => ['required', 'string', 'max:120'], 'periodData.starts_on' => ['required', 'date'], 'periodData.ends_on' => ['required', 'date', 'after_or_equal:periodData.starts_on'], 'periodData.proration_policy' => ['required', Rule::in(['none', 'calendar_days', 'working_days', 'fixed_divisor'])], 'periodData.fixed_proration_divisor' => ['nullable', 'numeric', 'gt:0'], 'periodData.payment_due_on' => ['nullable', 'date']])['periodData'];
        app(HrmPayrollService::class)->savePeriod($data);
        $this->periodData = ['code' => '', 'name' => '', 'starts_on' => '', 'ends_on' => '', 'proration_policy' => 'none', 'fixed_proration_divisor' => null, 'payment_due_on' => null];
        $this->dispatch('notify', message: __('Payroll period saved.'));
    }

    public function saveBudget(): void
    {
        $data = $this->validate(['budgetData.payroll_period_id' => ['required', 'exists:hr_payroll_periods,id'], 'budgetData.fiscal_year_id' => ['required', 'exists:fiscal_years,id'], 'budgetData.total_budget' => ['required', 'numeric', 'gt:0', 'decimal:0,2'], 'budgetData.currency' => ['required', 'size:3'], 'budgetData.budget_basis' => ['required', Rule::in(['gross_salary', 'total_employer_cost'])], 'budgetData.notes' => ['nullable', 'string', 'max:2000']])['budgetData'];
        app(HrmPayrollService::class)->saveBudget($data);
        $this->dispatch('notify', message: __('Finance salary budget saved.'));
    }

    public function saveDepartmentBudget(int $budgetId): void
    {
        $data = $this->validate(['departmentData.department_id' => ['required', 'exists:hr_departments,id'], 'departmentData.allocated_amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'], 'departmentData.notes' => ['nullable', 'string', 'max:1000']])['departmentData'];
        $budget = HrmPayrollBudget::query()->with('departmentBudgets')->findOrFail($budgetId);
        $departments = $budget->departmentBudgets->map(fn ($row) => ['department_id' => $row->department_id, 'allocated_amount' => $row->allocated_amount, 'notes' => $row->notes])->all();
        $departments = collect($departments)->reject(fn ($row) => (int) $row['department_id'] === (int) $data['department_id'])->push($data)->values()->all();
        app(HrmPayrollService::class)->saveBudget($budget->only(['payroll_period_id', 'fiscal_year_id', 'total_budget', 'currency', 'budget_basis', 'notes']) + ['departments' => $departments], $budget);
        $this->departmentData = ['department_id' => '', 'allocated_amount' => '', 'notes' => ''];
        $this->dispatch('notify', message: __('Department budget saved.'));
    }

    public function approveBudget(int $budgetId): void
    {
        app(HrmPayrollService::class)->approveBudget(HrmPayrollBudget::findOrFail($budgetId));
        $this->dispatch('notify', message: __('Payroll budget approved.'));
    }

    public function saveAllocation(): void
    {
        $data = $this->validate(['allocationData.payroll_period_id' => ['required', 'exists:hr_payroll_periods,id'], 'allocationData.employee_id' => ['required', 'exists:hr_employees,id'], 'allocationData.salary_structure_id' => ['required', 'exists:hr_salary_structures,id'], 'allocationData.notes' => ['nullable', 'string', 'max:2000']])['allocationData'];
        app(HrmPayrollService::class)->allocateEmployee($data);
        $this->dispatch('notify', message: __('Employee salary allocation prepared.'));
    }

    public function allocationAction(int $id, string $action): void
    {
        app(HrmPayrollService::class)->advanceAllocation(HrmEmployeeSalaryAllocation::findOrFail($id), $action);
        $this->dispatch('notify', message: __('Salary allocation updated.'));
    }

    public function render()
    {
        $search = trim($this->search);

        return view('livewire.hrm.salary-budget-planning-tab', [
            'periods' => HrmPayrollPeriod::query()
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest('starts_on')
                ->get(),
            'budgets' => HrmPayrollBudget::query()
                ->with(['period', 'departmentBudgets.department'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('total_budget', 'like', "%{$search}%")
                    ->orWhere('currency', 'like', "%{$search}%")
                    ->orWhere('budget_basis', 'like', "%{$search}%")
                    ->orWhereHas('period', fn ($periodQuery) => $periodQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"))
                    ->orWhereHas('departmentBudgets.department', fn ($departmentQuery) => $departmentQuery
                        ->where('name', 'like', "%{$search}%"))))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest()
                ->get(),
            'departments' => HrmDepartment::query()->where('status', 'active')->orderBy('name')->get(),
            'employees' => HrmEmployee::query()->where(function ($query): void {
                $query->whereIn('employment_status', ['active', 'on_leave'])->orWhere(fn ($separated) => $separated->where('employment_status', 'separated')->whereNotNull('separated_on'));
            })->orderBy('first_name')->get(),
            'structures' => HrmSalaryStructure::query()->where('status', 'approved')->with('employee')->latest('effective_from')->get(),
            'allocations' => HrmEmployeeSalaryAllocation::query()
                ->with(['employee.department', 'period'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('status', 'like', "%{$search}%")
                    ->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery
                        ->where('employee_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('period', fn ($periodQuery) => $periodQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"))))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest()
                ->paginate(15),
        ]);
    }
}
