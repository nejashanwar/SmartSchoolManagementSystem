<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\HrmDepartmentPayrollBudget;
use App\Models\HrmEmployee;
use App\Models\HrmEmployeeSalaryAllocation;
use App\Models\HrmEmployeeSalaryComponent;
use App\Models\HrmPayrollAccountMapping;
use App\Models\HrmPayrollAdjustment;
use App\Models\HrmPayrollBudget;
use App\Models\HrmPayrollPeriod;
use App\Models\HrmPayrollRun;
use App\Models\HrmSalaryComponent;
use App\Models\HrmSalaryGrade;
use App\Models\HrmSalaryStructure;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPayrollService
{
    public function saveGrade(array $data, ?HrmSalaryGrade $grade = null): HrmSalaryGrade
    {
        Gate::authorize($grade ? 'Update:HrmSalaryGrade' : 'Create:HrmSalaryGrade');
        $record = $grade ?? new HrmSalaryGrade;
        $record->fill($data)->save();
        app(HrmAuditService::class)->record($grade ? 'salary_grade.updated' : 'salary_grade.created', $record, [], $record->only(['code', 'name', 'is_active']));

        return $record;
    }

    public function saveComponent(array $data, ?HrmSalaryComponent $component = null): HrmSalaryComponent
    {
        Gate::authorize($component ? 'Update:HrmSalaryComponent' : 'Create:HrmSalaryComponent');
        if (($data['calculation_type'] ?? 'fixed') === 'percentage' && (float) ($data['percentage_rate'] ?? 0) < 0) {
            throw ValidationException::withMessages(['percentage_rate' => __('Percentage rate cannot be negative.')]);
        }
        if (($data['calculation_type'] ?? null) === 'formula') {
            $operation = $data['formula_config']['operation'] ?? null;
            $percentValid = in_array($operation, ['percent_of_basic', 'percent_of_gross'], true) && (float) ($data['formula_config']['rate'] ?? 0) > 0 && (float) $data['formula_config']['rate'] <= 100;
            $dailyValid = in_array($operation, ['unpaid_leave_daily', 'absence_daily'], true) && (float) ($data['formula_config']['daily_divisor'] ?? 0) > 0;
            if (! $percentValid && ! $dailyValid) {
                throw ValidationException::withMessages(['formula_config' => __('Configure a supported payroll formula and its rate or daily divisor before saving.')]);
            }
            if (($data['component_type'] ?? null) === 'unpaid_leave' && $operation !== 'unpaid_leave_daily') {
                throw ValidationException::withMessages(['formula_config' => __('Unpaid leave deductions require the unpaid leave daily formula.')]);
            }
            if (($data['component_type'] ?? null) === 'absence' && $operation !== 'absence_daily') {
                throw ValidationException::withMessages(['formula_config' => __('Absence deductions require the absence daily formula.')]);
            }
        }
        if (($data['component_type'] ?? '') === 'employer_contribution' && empty($data['formula_config'])) {
            $data['requires_approval'] = true;
        }
        $record = $component ?? new HrmSalaryComponent;
        if ($record->exists && $record->status !== 'draft') {
            throw ValidationException::withMessages(['component' => __('Approved salary components cannot be overwritten; create a new effective version.')]);
        }
        $record->fill($data);
        if (! $record->exists) {
            $record->created_by = auth()->id();
        }
        $record->save();
        app(HrmAuditService::class)->record($component ? 'salary_component.updated' : 'salary_component.created', $record, [], $record->only(['code', 'name', 'component_type', 'calculation_type', 'default_amount', 'percentage_rate', 'formula_version']));

        return $record;
    }

    public function approveComponent(HrmSalaryComponent $component): HrmSalaryComponent
    {
        Gate::authorize('Approve:HrmSalaryComponent');
        if ($component->status !== 'draft') {
            throw ValidationException::withMessages(['component' => __('Only a draft salary component can be approved.')]);
        }
        if ($component->calculation_type === 'percentage' && ($component->percentage_rate === null || $component->percentage_rate < 0)) {
            throw ValidationException::withMessages(['percentage_rate' => __('Configure a valid percentage before approval.')]);
        }
        if ($component->calculation_type === 'formula') {
            $operation = $component->formula_config['operation'] ?? null;
            $percentValid = in_array($operation, ['percent_of_basic', 'percent_of_gross'], true) && (float) ($component->formula_config['rate'] ?? 0) > 0 && (float) $component->formula_config['rate'] <= 100;
            $dailyValid = in_array($operation, ['unpaid_leave_daily', 'absence_daily'], true) && (float) ($component->formula_config['daily_divisor'] ?? 0) > 0;
            if (! $percentValid && ! $dailyValid) {
                throw ValidationException::withMessages(['formula_config' => __('The salary component formula is missing or invalid.')]);
            }
            if (($component->component_type === 'unpaid_leave' && $operation !== 'unpaid_leave_daily') || ($component->component_type === 'absence' && $operation !== 'absence_daily')) {
                throw ValidationException::withMessages(['formula_config' => __('Salary deduction formula does not match its component type.')]);
            }
        }
        if ($component->created_by === auth()->id()) {
            throw ValidationException::withMessages(['component' => __('The person who prepared a salary component cannot approve it.')]);
        }
        $component->forceFill(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()])->save();
        app(HrmAuditService::class)->record('salary_component.approved', $component, ['status' => 'draft'], ['status' => 'approved', 'formula_version' => $component->formula_version]);

        return $component;
    }

    public function saveStructure(array $data, ?HrmSalaryStructure $structure = null): HrmSalaryStructure
    {
        Gate::authorize($structure ? 'Update:HrmSalaryStructure' : 'Create:HrmSalaryStructure');
        if ($data['effective_to'] && $data['effective_to'] < $data['effective_from']) {
            throw ValidationException::withMessages(['effective_to' => __('Salary structure end date must follow its effective date.')]);
        }
        $record = $structure ?? new HrmSalaryStructure;
        if ($record->exists && $record->status !== 'draft') {
            throw ValidationException::withMessages(['structure' => __('Only draft salary structures can be edited.')]);
        }
        $query = HrmSalaryStructure::query()->where('employee_id', $data['employee_id'])->where('status', 'approved')
            ->whereDate('effective_from', '<=', $data['effective_to'] ?: '9999-12-31')
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $data['effective_from']));
        if ($record->exists) {
            $query->whereKeyNot($record->getKey());
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['effective_from' => __('Approved salary structures for one employee cannot have overlapping effective dates.')]);
        }
        $record->fill($data);
        if (! $record->exists) {
            $record->status = 'draft';
            $record->prepared_by = auth()->id();
        }
        $record->save();
        app(HrmAuditService::class)->record($structure ? 'salary_structure.updated' : 'salary_structure.created', $record, [], $record->only(['employee_id', 'salary_grade_id', 'basic_salary', 'effective_from', 'effective_to']));

        return $record;
    }

    public function approveStructure(HrmSalaryStructure $structure): HrmSalaryStructure
    {
        Gate::authorize('Approve:HrmSalaryStructure');
        if ($structure->status !== 'draft') {
            throw ValidationException::withMessages(['structure' => __('Only a draft salary structure can be approved.')]);
        }
        if ($structure->prepared_by === auth()->id()) {
            throw ValidationException::withMessages(['structure' => __('The person who prepared a salary structure cannot approve it.')]);
        }
        $overlap = HrmSalaryStructure::query()->where('employee_id', $structure->employee_id)->where('status', 'approved')->whereKeyNot($structure->getKey())
            ->whereDate('effective_from', '<=', $structure->effective_to?->toDateString() ?? '9999-12-31')
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $structure->effective_from->toDateString()))->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['structure' => __('Approved salary structure dates cannot overlap.')]);
        }
        $structure->forceFill(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()])->save();
        app(HrmAuditService::class)->record('salary_structure.approved', $structure, ['status' => 'draft'], ['status' => 'approved', 'approved_by' => auth()->id()]);

        return $structure;
    }

    public function addStructureComponent(HrmSalaryStructure $structure, array $data): HrmEmployeeSalaryComponent
    {
        Gate::authorize('Update:HrmSalaryStructure');
        if ($structure->status !== 'draft') {
            throw ValidationException::withMessages(['structure' => __('Only draft salary structures can have components changed.')]);
        }
        $component = HrmSalaryComponent::query()->where('status', 'approved')->findOrFail($data['salary_component_id']);
        $assignment = HrmEmployeeSalaryComponent::query()->firstOrNew(['salary_structure_id' => $structure->getKey(), 'salary_component_id' => $component->getKey()]);
        $assignment->fill(['amount' => $data['amount'] ?? 0, 'percentage_rate' => $data['percentage_rate'] ?? null, 'effective_from' => $data['effective_from'] ?? null, 'effective_to' => $data['effective_to'] ?? null, 'is_active' => true])->save();
        app(HrmAuditService::class)->record('salary_structure.component_added', $assignment, [], ['salary_structure_id' => $structure->getKey(), 'salary_component_id' => $component->getKey()]);

        return $assignment;
    }

    public function savePeriod(array $data, ?HrmPayrollPeriod $period = null): HrmPayrollPeriod
    {
        Gate::authorize($period ? 'Update:HrmPayrollPeriod' : 'Create:HrmPayrollPeriod');
        if ($period && $period->status !== 'draft') {
            throw ValidationException::withMessages(['period' => __('Only draft payroll periods can be edited.')]);
        }
        if ($data['ends_on'] < $data['starts_on']) {
            throw ValidationException::withMessages(['ends_on' => __('Payroll period end date must follow its start date.')]);
        }
        if (($data['proration_policy'] ?? 'none') === 'fixed_divisor' && (float) ($data['fixed_proration_divisor'] ?? 0) <= 0) {
            throw ValidationException::withMessages(['fixed_proration_divisor' => __('A positive fixed proration divisor is required.')]);
        }
        $query = HrmPayrollPeriod::query()->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on']);
        if ($period) {
            $query->whereKeyNot($period->getKey());
        }
        if ($query->exists()) {
            throw ValidationException::withMessages(['starts_on' => __('Payroll periods cannot overlap.')]);
        }
        $record = $period ?? new HrmPayrollPeriod;
        $before = $record->exists ? $record->only(['name', 'starts_on', 'ends_on', 'payment_due_on']) : [];
        $record->fill($data);
        if (! $record->exists) {
            $record->created_by = auth()->id();
            $record->status = 'draft';
        }
        $record->save();
        app(HrmAuditService::class)->record($period ? 'payroll_period.updated' : 'payroll_period.created', $record, $before, $record->only(['code', 'starts_on', 'ends_on', 'payment_due_on']));

        return $record;
    }

    public function saveBudget(array $data, ?HrmPayrollBudget $budget = null): HrmPayrollBudget
    {
        Gate::authorize($budget ? 'Update:HrmPayrollBudget' : 'Create:HrmPayrollBudget');

        return DB::transaction(function () use ($data, $budget): HrmPayrollBudget {
            $record = $budget ?? HrmPayrollBudget::query()->firstOrNew(['payroll_period_id' => $data['payroll_period_id']]);
            if ($record->status === 'approved') {
                throw ValidationException::withMessages(['budget' => __('An approved payroll budget is locked for this period.')]);
            }
            $syncDepartments = array_key_exists('departments', $data);
            $departments = collect($data['departments'] ?? [])->filter(fn ($row) => filled($row['department_id'] ?? null));
            $departmentTotal = $syncDepartments
                ? round((float) $departments->sum(fn ($row) => (float) ($row['allocated_amount'] ?? 0)), 2)
                : (float) $record->departmentBudgets()->sum('allocated_amount');
            if ($departmentTotal > (float) $data['total_budget']) {
                throw ValidationException::withMessages(['departments' => __('Department budgets cannot exceed the total salary budget.')]);
            }
            $before = $record->exists ? $record->only(['total_budget', 'budget_basis', 'status']) : [];
            $record->fill(collect($data)->except('departments')->all());
            if (! $record->exists) {
                $record->status = 'draft';
                $record->prepared_by = auth()->id();
            }
            $record->save();
            if ($syncDepartments) {
                foreach ($departments as $row) {
                    HrmDepartmentPayrollBudget::query()->updateOrCreate(
                        ['payroll_budget_id' => $record->getKey(), 'department_id' => $row['department_id']],
                        ['allocated_amount' => $row['allocated_amount'], 'status' => 'draft', 'notes' => $row['notes'] ?? null],
                    );
                }
                $record->departmentBudgets()->whereNotIn('department_id', $departments->pluck('department_id'))->delete();
            }
            app(HrmAuditService::class)->record($budget ? 'payroll_budget.updated' : 'payroll_budget.created', $record, $before, [
                'total_budget' => $record->total_budget, 'budget_basis' => $record->budget_basis, 'department_total' => $departmentTotal,
            ]);

            return $record->load('departmentBudgets');
        }, attempts: 3);
    }

    public function approveBudget(HrmPayrollBudget $budget): HrmPayrollBudget
    {
        Gate::authorize('Approve:HrmPayrollBudget');

        return DB::transaction(function () use ($budget): HrmPayrollBudget {
            $budget = HrmPayrollBudget::query()->with('departmentBudgets')->lockForUpdate()->findOrFail($budget->getKey());
            if ($budget->status !== 'draft') {
                throw ValidationException::withMessages(['budget' => __('Only a draft payroll budget can be approved.')]);
            }
            if ($budget->prepared_by === auth()->id()) {
                throw ValidationException::withMessages(['budget' => __('The person who prepared the Finance budget cannot approve it.')]);
            }
            if ($budget->departmentBudgets->sum('allocated_amount') > $budget->total_budget) {
                throw ValidationException::withMessages(['budget' => __('Department budgets exceed the approved total budget.')]);
            }
            $budget->forceFill(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()])->save();
            $budget->departmentBudgets()->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);
            app(HrmAuditService::class)->record('payroll_budget.approved', $budget, ['status' => 'draft'], ['status' => 'approved', 'total_budget' => $budget->total_budget]);

            return $budget;
        });
    }

    public function allocateEmployee(array $data, ?HrmEmployeeSalaryAllocation $allocation = null): HrmEmployeeSalaryAllocation
    {
        Gate::authorize($allocation ? 'Update:HrmEmployeeSalaryAllocation' : 'Create:HrmEmployeeSalaryAllocation');

        return DB::transaction(function () use ($data, $allocation): HrmEmployeeSalaryAllocation {
            $period = HrmPayrollPeriod::query()->with('budget')->findOrFail($data['payroll_period_id']);
            if (! $period->budget || $period->budget->status !== 'approved') {
                throw ValidationException::withMessages(['payroll_period_id' => __('Approve the Finance payroll budget before preparing employee allocations.')]);
            }
            $employee = HrmEmployee::query()->with(['department', 'position'])->findOrFail($data['employee_id']);
            $eligibleByDates = (! $employee->joined_on || $employee->joined_on->lte($period->ends_on))
                && (! $employee->separated_on || $employee->separated_on->gte($period->starts_on));
            $eligibleStatus = in_array($employee->employment_status, ['active', 'on_leave'], true)
                || ($employee->employment_status === 'separated' && $employee->separated_on && $eligibleByDates);
            if (! $eligibleStatus || ! $eligibleByDates) {
                throw ValidationException::withMessages(['employee_id' => __('Employee is not eligible for this payroll period.')]);
            }
            $structure = HrmSalaryStructure::query()->with('components.salaryComponent')->findOrFail($data['salary_structure_id']);
            if ((int) $structure->employee_id !== (int) $employee->getKey()) {
                throw ValidationException::withMessages(['salary_structure_id' => __('The selected salary structure belongs to another employee.')]);
            }
            $calc = app(HrmSalaryCalculationService::class)->calculate($structure, $period->starts_on->toDateString(), $period->ends_on->toDateString(), $period->proration_policy, $period->fixed_proration_divisor ? (float) $period->fixed_proration_divisor : null, $employee);
            $cost = $period->budget->budget_basis === 'total_employer_cost' ? $calc['gross_salary'] + $calc['employer_cost'] : $calc['gross_salary'];
            $record = $allocation ?? HrmEmployeeSalaryAllocation::query()->firstOrNew(['payroll_period_id' => $period->getKey(), 'employee_id' => $employee->getKey()]);
            if ($record->exists && ! in_array($record->status, ['draft', 'rejected'], true)) {
                throw ValidationException::withMessages(['allocation' => __('Only draft or rejected salary allocations can be changed.')]);
            }
            $record->fill([
                'payroll_period_id' => $period->getKey(), 'employee_id' => $employee->getKey(),
                'department_id' => $employee->department_id, 'position_id' => $employee->position_id,
                'salary_structure_id' => $structure->getKey(), 'basic_salary' => $calc['basic_salary'],
                'estimated_earnings' => $calc['earnings'], 'estimated_deductions' => $calc['deductions'],
                'estimated_employer_cost' => $calc['employer_cost'], 'estimated_net_salary' => $calc['net_salary'],
                'budget_cost_amount' => $cost, 'notes' => $data['notes'] ?? null,
            ]);
            if (! $record->exists) {
                $record->status = 'draft';
                $record->prepared_by = auth()->id();
            }
            $record->save();
            app(HrmAuditService::class)->record($allocation ? 'salary_allocation.updated' : 'salary_allocation.created', $record, [], [
                'employee_id' => $employee->getKey(), 'period_id' => $period->getKey(), 'budget_cost_amount' => $cost,
            ]);

            return $record;
        }, attempts: 3);
    }

    public function advanceAllocation(HrmEmployeeSalaryAllocation $allocation, string $action): HrmEmployeeSalaryAllocation
    {
        $map = [
            'submit' => ['Draft', 'submitted', 'Submit'], 'hr_review' => ['HRReview', 'hr_review', 'Review'],
            'finance_verify' => ['FinanceVerification', 'finance_verified', 'Verify'], 'approve' => ['ManagementApproval', 'approved', 'Approve'],
        ];
        if (! isset($map[$action])) {
            throw ValidationException::withMessages(['allocation' => __('Choose a valid allocation action.')]);
        }
        [$permissionSuffix, $next, $verb] = $map[$action];
        Gate::authorize($verb.':HrmEmployeeSalaryAllocation');

        return DB::transaction(function () use ($allocation, $action, $next): HrmEmployeeSalaryAllocation {
            $allocation = HrmEmployeeSalaryAllocation::query()->lockForUpdate()->findOrFail($allocation->getKey());
            $expected = ['submit' => 'draft', 'hr_review' => 'submitted', 'finance_verify' => 'hr_review', 'approve' => 'finance_verified'][$action];
            if ($allocation->status !== $expected) {
                throw ValidationException::withMessages(['allocation' => __('Salary allocation is not at the required approval stage.')]);
            }
            if (in_array($action, ['hr_review', 'finance_verify', 'approve'], true) && $allocation->prepared_by === auth()->id()) {
                throw ValidationException::withMessages(['allocation' => __('The person who prepared an allocation cannot approve that allocation.')]);
            }
            $period = HrmPayrollPeriod::query()->with('budget.departmentBudgets')->findOrFail($allocation->payroll_period_id);
            $departmentBudget = $period->budget?->departmentBudgets->firstWhere('department_id', $allocation->department_id);
            if ($action === 'approve') {
                if (! $departmentBudget) {
                    throw ValidationException::withMessages(['allocation' => __('An approved department budget is required before salary allocation approval.')]);
                }
                $deptUsed = HrmEmployeeSalaryAllocation::query()->where('payroll_period_id', $period->getKey())->where('department_id', $allocation->department_id)->where('status', 'approved')->whereKeyNot($allocation->getKey())->sum('budget_cost_amount');
                $allUsed = HrmEmployeeSalaryAllocation::query()->where('payroll_period_id', $period->getKey())->where('status', 'approved')->whereKeyNot($allocation->getKey())->sum('budget_cost_amount');
                if ($deptUsed + $allocation->budget_cost_amount > $departmentBudget->allocated_amount || $allUsed + $allocation->budget_cost_amount > $period->budget->total_budget) {
                    throw ValidationException::withMessages(['allocation' => __('Salary allocation exceeds the remaining department or total Finance budget.')]);
                }
            }
            if ($action === 'finance_verify' && $allocation->reviewed_by === auth()->id()) {
                throw ValidationException::withMessages(['allocation' => __('HR reviewer and Finance verifier must be different people.')]);
            }
            if ($action === 'approve') {
                $financeVerifierId = AuditEvent::query()->where('event', 'hrm.salary_allocation.finance_verified')
                    ->where('subject_type', $allocation->getMorphClass())->where('subject_id', $allocation->getKey())->latest('id')->value('causer_id');
                if ($allocation->reviewed_by === auth()->id() || $allocation->prepared_by === auth()->id() || (int) $financeVerifierId === (int) auth()->id()) {
                    throw ValidationException::withMessages(['allocation' => __('The final approver must be separate from the preparer, HR reviewer and Finance verifier.')]);
                }
            }
            $updates = ['status' => $next];
            if ($action === 'hr_review') {
                $updates += ['reviewed_by' => auth()->id(), 'reviewed_at' => now()];
            }
            if ($action === 'approve') {
                $updates += ['approved_by' => auth()->id(), 'approved_at' => now()];
            }
            $before = ['status' => $allocation->status];
            $allocation->forceFill($updates)->save();
            app(HrmAuditService::class)->record('salary_allocation.'.$next, $allocation, $before, ['status' => $next, 'actor_id' => auth()->id()]);

            return $allocation;
        }, attempts: 3);
    }

    public function calculatePayroll(HrmPayrollPeriod $period): HrmPayrollRun
    {
        Gate::authorize('Process:HrmPayrollRun');

        return DB::transaction(function () use ($period): HrmPayrollRun {
            $period = HrmPayrollPeriod::query()->with('budget.departmentBudgets')->lockForUpdate()->findOrFail($period->getKey());
            if (! $period->budget || $period->budget->status !== 'approved') {
                throw ValidationException::withMessages(['period' => __('An approved Finance payroll budget is required.')]);
            }
            if (HrmPayrollRun::query()->where('payroll_period_id', $period->getKey())->exists()) {
                throw ValidationException::withMessages(['period' => __('A payroll run already exists for this period.')]);
            }
            $adjustments = HrmPayrollAdjustment::query()->with('item')->where('apply_to_period_id', $period->getKey())->where('status', 'approved')->get();
            $adjustmentsByEmployee = $adjustments->groupBy(fn ($adjustment) => $adjustment->item?->employee_id);
            $allocations = HrmEmployeeSalaryAllocation::query()->with(['employee.department', 'employee.position', 'salaryStructure.components.salaryComponent'])
                ->where('payroll_period_id', $period->getKey())->where('status', 'approved')->orderBy('id')->get();
            if ($allocations->isEmpty()) {
                throw ValidationException::withMessages(['period' => __('At least one approved employee salary allocation is required.')]);
            }
            foreach ($period->budget->departmentBudgets as $deptBudget) {
                $total = $allocations->where('department_id', $deptBudget->department_id)->sum('budget_cost_amount');
                if ($total > $deptBudget->allocated_amount) {
                    throw ValidationException::withMessages(['budget' => __('Approved salary allocations exceed a department budget.')]);
                }
            }
            $budgetTotal = $allocations->sum('budget_cost_amount');
            if ($budgetTotal > $period->budget->total_budget) {
                throw ValidationException::withMessages(['budget' => __('Approved salary allocations exceed the total budget.')]);
            }
            $run = HrmPayrollRun::query()->create([
                'payroll_period_id' => $period->getKey(),
                'run_number' => app(CodeGenerator::class)->generate(new HrmPayrollRun, 'run_number', 'PAY'),
                'status' => 'calculated', 'calculated_by' => auth()->id(), 'calculated_at' => now(), 'formula_version' => 1,
            ]);
            $totals = ['gross' => 0.0, 'deductions' => 0.0, 'employer_cost' => 0.0, 'net' => 0.0];
            $deptTotals = [];
            $appliedAdjustmentIds = [];
            foreach ($allocations as $allocation) {
                $calc = app(HrmSalaryCalculationService::class)->calculate($allocation->salaryStructure, $period->starts_on->toDateString(), $period->ends_on->toDateString(), $period->proration_policy, $period->fixed_proration_divisor ? (float) $period->fixed_proration_divisor : null, $allocation->employee);
                $employeeAdjustments = $adjustmentsByEmployee->get($allocation->employee_id, collect());
                foreach ($employeeAdjustments as $adjustment) {
                    $amount = (float) $adjustment->amount;
                    if ($adjustment->adjustment_type === 'earning') {
                        $calc['earnings'] += $amount;
                        $calc['gross_salary'] += $amount;
                        $calc['net_salary'] += $amount;
                    } elseif ($adjustment->adjustment_type === 'deduction') {
                        if ($calc['net_salary'] < $amount) {
                            throw ValidationException::withMessages(['adjustment' => __('Approved payroll adjustments would make the employee net salary negative.')]);
                        }
                        $calc['deductions'] += $amount;
                        $calc['net_salary'] -= $amount;
                    } else {
                        $calc['employer_cost'] += $amount;
                    }
                    $calc['components'][] = [
                        'salary_component_id' => null, 'component_code' => 'ADJUSTMENT-'.$adjustment->getKey(),
                        'component_name' => __('Approved payroll adjustment'), 'component_type' => $adjustment->adjustment_type,
                        'calculation_type' => 'fixed', 'basis_amount' => 0, 'rate' => null, 'amount' => $amount,
                        'formula_version' => 1, 'calculation_details' => ['adjustment_id' => $adjustment->getKey(), 'reason' => $adjustment->reason],
                    ];
                    $appliedAdjustmentIds[] = $adjustment->getKey();
                }
                $item = $run->items()->create([
                    'employee_id' => $allocation->employee_id, 'department_id' => $allocation->department_id,
                    'salary_structure_id' => $allocation->salary_structure_id,
                    'employee_snapshot' => ['employee_number' => $allocation->employee->employee_number, 'full_name' => $allocation->employee->full_name, 'department' => $allocation->employee->department->name, 'position' => $allocation->employee->position->title],
                    'salary_structure_snapshot' => ['basic_salary' => $calc['basic_salary'], 'currency' => $allocation->salaryStructure->currency, 'grade_id' => $allocation->salaryStructure->salary_grade_id],
                    'basic_salary' => $calc['basic_salary'], 'gross_salary' => $calc['gross_salary'], 'total_deductions' => $calc['deductions'],
                    'employer_cost' => $calc['employer_cost'], 'net_salary' => $calc['net_salary'], 'formula_version' => 1,
                    'calculation_breakdown' => $calc,
                ]);
                foreach ($calc['components'] as $line) {
                    $item->components()->create($line);
                }
                foreach ($employeeAdjustments as $adjustment) {
                    $adjustment->forceFill(['status' => 'applied', 'applied_to_payroll_item_id' => $item->getKey()])->save();
                    app(HrmAuditService::class)->record('payroll.adjustment.applied', $adjustment, ['status' => 'approved'], ['status' => 'applied', 'payroll_item_id' => $item->getKey()]);
                }
                $totals['gross'] += $calc['gross_salary'];
                $totals['deductions'] += $calc['deductions'];
                $totals['employer_cost'] += $calc['employer_cost'];
                $totals['net'] += $calc['net_salary'];
                $deptCost = $period->budget->budget_basis === 'total_employer_cost' ? $calc['gross_salary'] + $calc['employer_cost'] : $calc['gross_salary'];
                $deptTotals[$allocation->department_id] = ($deptTotals[$allocation->department_id] ?? 0) + $deptCost;
            }
            if (count($appliedAdjustmentIds) !== $adjustments->count()) {
                throw ValidationException::withMessages(['adjustment' => __('An approved payroll adjustment targets an employee without an approved salary allocation in this period.')]);
            }
            $basisTotal = $period->budget->budget_basis === 'total_employer_cost' ? $totals['gross'] + $totals['employer_cost'] : $totals['gross'];
            if ($basisTotal > $period->budget->total_budget) {
                throw ValidationException::withMessages(['budget' => __('Calculated payroll exceeds the Finance budget.')]);
            }
            $run->forceFill([
                'employee_count' => $allocations->count(), 'gross_total' => round($totals['gross'], 2),
                'deduction_total' => round($totals['deductions'], 2), 'employer_cost_total' => round($totals['employer_cost'], 2),
                'net_total' => round($totals['net'], 2), 'calculation_summary' => ['departments' => $deptTotals, 'budget_utilization' => $basisTotal],
            ])->save();
            $period->update(['status' => 'processing']);
            app(HrmAuditService::class)->record('payroll.calculated', $run, [], ['employee_count' => $run->employee_count, 'gross_total' => $run->gross_total, 'net_total' => $run->net_total]);

            return $run->load('items');
        }, attempts: 3);
    }

    public function advanceRun(HrmPayrollRun $run, string $action, ?string $notes = null): HrmPayrollRun
    {
        $stages = [
            'hr_review' => ['Review:HrmPayrollRun', 'calculated', 'hr_review'],
            'finance_verify' => ['Verify:HrmPayrollRun', 'hr_review', 'finance_verification'],
            'management_approve' => ['Approve:HrmPayrollRun', 'finance_verification', 'approved'],
        ];
        if (! isset($stages[$action])) {
            throw ValidationException::withMessages(['run' => __('Choose a valid payroll approval action.')]);
        }
        [$permission, $expected, $next] = $stages[$action];
        Gate::authorize($permission);

        return DB::transaction(function () use ($run, $action, $expected, $next, $notes): HrmPayrollRun {
            $run = HrmPayrollRun::query()->with('approvals')->lockForUpdate()->findOrFail($run->getKey());
            if ($run->status !== $expected) {
                throw ValidationException::withMessages(['run' => __('Payroll run is not at the required approval stage.')]);
            }
            $alreadyActed = $run->approvals->where('actor_id', auth()->id())->isNotEmpty();
            if ($alreadyActed) {
                throw ValidationException::withMessages(['run' => __('Payroll approval stages require separate reviewers.')]);
            }
            $run->approvals()->create(['stage' => $action, 'decision' => 'approved', 'actor_id' => auth()->id(), 'notes' => $notes, 'snapshot_totals' => [
                'gross_total' => $run->gross_total, 'deduction_total' => $run->deduction_total, 'net_total' => $run->net_total,
                'employer_cost_total' => $run->employer_cost_total, 'employee_count' => $run->employee_count,
            ], 'decided_at' => now()]);
            $run->forceFill(['status' => $next])->save();
            app(HrmAuditService::class)->record('payroll.'.$action, $run, ['status' => $expected], ['status' => $next, 'actor_id' => auth()->id()]);

            return $run;
        }, attempts: 3);
    }

    public function configureAccount(string $mappingType, int $accountId): HrmPayrollAccountMapping
    {
        Gate::authorize('Manage:HrmPayrollAccountMapping');
        $expectedType = in_array($mappingType, ['salary_expense', 'employer_contribution_expense'], true) ? ChartOfAccount::TYPE_EXPENSE : ChartOfAccount::TYPE_LIABILITY;
        $account = ChartOfAccount::query()->findOrFail($accountId);
        if (! $account->is_active || $account->is_group || $account->account_type !== $expectedType) {
            throw ValidationException::withMessages(['chart_of_account_id' => __('Choose an active postable Finance account of the required type.')]);
        }

        return HrmPayrollAccountMapping::query()->updateOrCreate(['mapping_type' => $mappingType], ['chart_of_account_id' => $account->getKey(), 'is_active' => true, 'configured_by' => auth()->id()]);
    }

    public function createFinanceJournal(HrmPayrollRun $run): JournalEntry
    {
        Gate::authorize('Post:HrmPayrollRun');

        return DB::transaction(function () use ($run): JournalEntry {
            $run = HrmPayrollRun::query()->with('items')->lockForUpdate()->findOrFail($run->getKey());
            if ($run->status !== 'approved' || $run->journal_entry_id) {
                throw ValidationException::withMessages(['run' => __('Only an approved, unposted payroll run can be sent to Finance.')]);
            }
            $mappings = HrmPayrollAccountMapping::query()->where('is_active', true)->get()->keyBy('mapping_type');
            foreach (['salary_expense', 'salary_payable', 'deductions_payable'] as $required) {
                if (! $mappings->has($required)) {
                    throw ValidationException::withMessages(['accounts' => __('Configure all required payroll Finance account mappings first.')]);
                }
            }
            if ((float) $run->employer_cost_total > 0 && (! $mappings->has('employer_contribution_expense') || ! $mappings->has('employer_contribution_payable'))) {
                throw ValidationException::withMessages(['accounts' => __('Employer contribution Finance accounts are required for this payroll.')]);
            }
            $lines = [
                ['chart_of_account_id' => $mappings['salary_expense']->chart_of_account_id, 'description' => 'Payroll gross salaries', 'debit' => $run->gross_total, 'credit' => 0],
                ['chart_of_account_id' => $mappings['salary_payable']->chart_of_account_id, 'description' => 'Net salaries payable', 'debit' => 0, 'credit' => $run->net_total],
            ];
            if ((float) $run->deduction_total > 0) {
                $lines[] = ['chart_of_account_id' => $mappings['deductions_payable']->chart_of_account_id, 'description' => 'Payroll deductions payable', 'debit' => 0, 'credit' => $run->deduction_total];
            }
            if ((float) $run->employer_cost_total > 0) {
                $lines[] = ['chart_of_account_id' => $mappings['employer_contribution_expense']->chart_of_account_id, 'description' => 'Employer payroll contributions', 'debit' => $run->employer_cost_total, 'credit' => 0];
                $lines[] = ['chart_of_account_id' => $mappings['employer_contribution_payable']->chart_of_account_id, 'description' => 'Employer contributions payable', 'debit' => 0, 'credit' => $run->employer_cost_total];
            }
            $period = HrmPayrollPeriod::query()->findOrFail($run->payroll_period_id);
            $fiscalYearId = HrmPayrollBudget::query()->where('payroll_period_id', $period->getKey())->value('fiscal_year_id');
            if (! $fiscalYearId) {
                throw ValidationException::withMessages(['fiscal_year_id' => __('Select the Finance fiscal year on the payroll budget before posting.')]);
            }
            $journal = app(JournalEntryService::class)->createDraft(auth()->user(), [
                'fiscal_year_id' => $fiscalYearId, 'entry_date' => $period->ends_on->toDateString(),
                'description' => 'HRM payroll '.$run->run_number, 'reference' => $run->run_number,
                'source_type' => HrmPayrollRun::class, 'source_id' => $run->getKey(), 'lines' => $lines,
            ]);
            $run->forceFill(['journal_entry_id' => $journal->getKey(), 'status' => 'awaiting_finance_posting'])->save();
            app(HrmAuditService::class)->record('payroll.finance_journal_created', $run, ['journal_entry_id' => null], ['journal_entry_id' => $journal->getKey(), 'journal_status' => $journal->status]);

            return $journal;
        }, attempts: 3);
    }

    public function syncFinanceStatus(HrmPayrollRun $run): HrmPayrollRun
    {
        Gate::authorize('View:HrmPayrollRun');
        $run = HrmPayrollRun::query()->with('journalEntry')->findOrFail($run->getKey());
        if ($run->journalEntry?->status === JournalEntry::STATUS_POSTED && $run->status === 'awaiting_finance_posting') {
            $before = ['status' => $run->status, 'journal_status' => $run->journalEntry->status];
            $run->forceFill(['status' => 'posted', 'posted_at' => $run->journalEntry->posted_at ?? now()])->save();
            app(HrmAuditService::class)->record('payroll.finance_posted', $run, $before, ['status' => 'posted', 'journal_entry_id' => $run->journal_entry_id]);
        }

        return $run;
    }
}
