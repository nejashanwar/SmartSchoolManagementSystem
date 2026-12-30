<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmSalaryComponent;
use App\Models\HrmSalaryGrade;
use App\Models\HrmSalaryStructure;
use App\Services\HrmPayrollService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class SalaryStructuresComponentsTab extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public bool $formsOpen = false;

    public array $componentData = ['code' => '', 'name' => '', 'component_type' => 'allowance', 'calculation_type' => 'fixed', 'frequency' => 'recurring', 'default_amount' => '0', 'percentage_rate' => null, 'daily_divisor' => null, 'calculation_basis' => 'basic_salary', 'formula_operation' => 'percent_of_basic', 'effective_from' => null, 'effective_to' => null];

    public array $gradeData = ['code' => '', 'name' => '', 'description' => ''];

    public array $structureData = ['employee_id' => '', 'salary_grade_id' => null, 'basic_salary' => '', 'currency' => 'ETB', 'payment_frequency' => 'monthly', 'effective_from' => '', 'effective_to' => null, 'notes' => ''];

    public array $assignmentData = ['salary_structure_id' => '', 'salary_component_id' => '', 'amount' => '0', 'percentage_rate' => null, 'effective_from' => null, 'effective_to' => null];

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
    }

    public function toggleForms(): void
    {
        $this->formsOpen = ! $this->formsOpen;
    }

    public function saveComponent(): void
    {
        $data = $this->validate(['componentData.code' => ['required', 'string', 'max:50', Rule::unique('hr_salary_components', 'code')], 'componentData.name' => ['required', 'string', 'max:140'], 'componentData.component_type' => ['required', Rule::in(['allowance', 'earning', 'overtime', 'bonus', 'deduction', 'tax', 'pension', 'loan', 'unpaid_leave', 'absence', 'employer_contribution'])], 'componentData.calculation_type' => ['required', Rule::in(['fixed', 'percentage', 'formula'])], 'componentData.frequency' => ['required', Rule::in(['recurring', 'one_time'])], 'componentData.default_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'componentData.percentage_rate' => ['nullable', 'numeric', 'min:0', 'max:100'], 'componentData.daily_divisor' => ['nullable', 'numeric', 'gt:0'], 'componentData.formula_operation' => ['required', Rule::in(['percent_of_basic', 'percent_of_gross', 'unpaid_leave_daily', 'absence_daily'])], 'componentData.calculation_basis' => ['nullable', Rule::in(['basic_salary', 'gross_salary'])], 'componentData.effective_from' => ['nullable', 'date'], 'componentData.effective_to' => ['nullable', 'date', 'after_or_equal:componentData.effective_from']])['componentData'];
        if ($data['calculation_type'] === 'formula') {
            $isPercent = in_array($data['formula_operation'], ['percent_of_basic', 'percent_of_gross'], true);
            if ($isPercent && ! $data['percentage_rate']) {
                $this->addError('componentData.percentage_rate', __('A percentage rate is required for this approved formula.'));
            }
            if (! $isPercent && ! $data['daily_divisor']) {
                $this->addError('componentData.daily_divisor', __('A daily divisor is required for an attendance or unpaid leave formula.'));
            }
            if (($isPercent && ! $data['percentage_rate']) || (! $isPercent && ! $data['daily_divisor'])) {
                return;
            }
            $data['formula_config'] = ['operation' => $data['formula_operation'], 'rate' => (float) ($data['percentage_rate'] ?? 0), 'daily_divisor' => (float) ($data['daily_divisor'] ?? 0)];
        }
        unset($data['formula_operation'], $data['daily_divisor']);
        $data['formula_version'] = 1;
        app(HrmPayrollService::class)->saveComponent($data);
        $this->dispatch('notify', message: __('Salary component saved as a draft.'));
    }

    public function saveGrade(): void
    {
        $data = $this->validate(['gradeData.code' => ['required', 'string', 'max:40', Rule::unique('hr_salary_grades', 'code')], 'gradeData.name' => ['required', 'string', 'max:120'], 'gradeData.description' => ['nullable', 'string', 'max:2000']])['gradeData'];
        app(HrmPayrollService::class)->saveGrade($data + ['is_active' => true]);
        $this->gradeData = ['code' => '', 'name' => '', 'description' => ''];
        $this->dispatch('notify', message: __('Salary grade saved.'));
    }

    public function approveComponent(int $id): void
    {
        app(HrmPayrollService::class)->approveComponent(HrmSalaryComponent::findOrFail($id));
        $this->dispatch('notify', message: __('Salary component approved.'));
    }

    public function saveStructure(): void
    {
        $data = $this->validate(['structureData.employee_id' => ['required', 'exists:hr_employees,id'], 'structureData.salary_grade_id' => ['nullable', 'exists:hr_salary_grades,id'], 'structureData.basic_salary' => ['required', 'numeric', 'gt:0', 'decimal:0,2'], 'structureData.currency' => ['required', 'size:3'], 'structureData.payment_frequency' => ['required', Rule::in(['monthly', 'biweekly', 'weekly'])], 'structureData.effective_from' => ['required', 'date'], 'structureData.effective_to' => ['nullable', 'date', 'after_or_equal:structureData.effective_from'], 'structureData.notes' => ['nullable', 'string', 'max:2000']])['structureData'];
        app(HrmPayrollService::class)->saveStructure($data);
        $this->dispatch('notify', message: __('Draft salary structure saved.'));
    }

    public function addComponentToStructure(): void
    {
        $data = $this->validate(['assignmentData.salary_structure_id' => ['required', 'exists:hr_salary_structures,id'], 'assignmentData.salary_component_id' => ['required', 'exists:hr_salary_components,id'], 'assignmentData.amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'assignmentData.percentage_rate' => ['nullable', 'numeric', 'min:0', 'max:100'], 'assignmentData.effective_from' => ['nullable', 'date'], 'assignmentData.effective_to' => ['nullable', 'date', 'after_or_equal:assignmentData.effective_from']])['assignmentData'];
        app(HrmPayrollService::class)->addStructureComponent(HrmSalaryStructure::findOrFail($data['salary_structure_id']), $data);
        $this->dispatch('notify', message: __('Salary component assigned.'));
    }

    public function approveStructure(int $id): void
    {
        app(HrmPayrollService::class)->approveStructure(HrmSalaryStructure::findOrFail($id));
        $this->dispatch('notify', message: __('Salary structure approved.'));
    }

    public function render()
    {
        $search = trim($this->search);

        return view('livewire.hrm.salary-structures-components-tab', [
            'components' => HrmSalaryComponent::query()
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('component_type', 'like', "%{$search}%")
                    ->orWhere('calculation_type', 'like', "%{$search}%")))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest()
                ->get(),
            'structures' => HrmSalaryStructure::query()
                ->with(['employee.department', 'salaryGrade', 'components.salaryComponent'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('basic_salary', 'like', "%{$search}%")
                    ->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery
                        ->where('employee_number', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('salaryGrade', fn ($gradeQuery) => $gradeQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"))
                    ->orWhereHas('components.salaryComponent', fn ($componentQuery) => $componentQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"))))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest('effective_from')
                ->get(),
            'employees' => HrmEmployee::query()->where(function ($query): void {
                $query->whereIn('employment_status', ['active', 'on_leave'])->orWhere(fn ($separated) => $separated->where('employment_status', 'separated')->whereNotNull('separated_on'));
            })->orderBy('first_name')->get(),
            'grades' => HrmSalaryGrade::query()
                ->where('is_active', true)
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")))
                ->orderBy('name')
                ->get(),
            'approvedComponents' => HrmSalaryComponent::query()->where('status', 'approved')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
