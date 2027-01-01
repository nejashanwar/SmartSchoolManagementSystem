<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\HrmDepartmentPayrollBudget;
use App\Models\HrmEmployee;
use App\Models\HrmEmployeeSalaryAllocation;
use App\Models\HrmEmployeeSalaryStructure;
use App\Models\HrmPayrollAccountMapping;
use App\Models\HrmPayrollAdjustment;
use App\Models\HrmPayrollApproval;
use App\Models\HrmPayrollBudget;
use App\Models\HrmPayrollInput;
use Illuminate\Support\Str;
use App\Models\HrmPayrollReconciliationItem;
use App\Models\HrmPayrollReconciliation;
use App\Models\HrmPayrollPaymentReversal;
use App\Models\HrmPayrollPayment;
use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollPeriod;
use App\Models\HrmPayrollRun;
use App\Models\HrmSalaryComponent;
use App\Models\HrmSalaryGrade;
use App\Models\HrmSalaryStructure;
use App\Models\HrmSalaryStructureComponent;
use App\Models\HrmSalaryStructureVersion;
use App\Models\JournalEntry;
use App\Services\HrmAuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPayrollService
{
    /*
    |--------------------------------------------------------------------------
    | Salary Grades
    |--------------------------------------------------------------------------
    */

    public function saveGrade(
        array $data,
        ?HrmSalaryGrade $grade = null
    ): HrmSalaryGrade {
        Gate::authorize($grade ? 'Update:HrmSalaryGrade' : 'Create:HrmSalaryGrade');

        $record = $grade ?? new HrmSalaryGrade();

        $record->fill($data);

        $record->save();

        app(HrmAuditService::class)->record(
            $grade ? 'salary_grade.updated' : 'salary_grade.created',
            $record,
            [],
            $record->only(['code', 'name', 'is_active'])
        );

        return $record;
    }

    /*
    |--------------------------------------------------------------------------
    | Salary Components
    |--------------------------------------------------------------------------
    */

    public function saveComponent(
        array $data,
        ?HrmSalaryComponent $component = null
    ): HrmSalaryComponent {
        Gate::authorize($component ? 'Update:HrmSalaryComponent' : 'Create:HrmSalaryComponent');

        $allowedTypes = [
            'earning',
            'deduction',
            'employer_contribution',
        ];

        if (! in_array($data['component_type'] ?? null, $allowedTypes, true)) {
            throw ValidationException::withMessages([
                'component_type' => __('Choose a valid salary component type.'),
            ]);
        }

        $calculationType = $data['calculation_type'] ?? 'fixed';

        if (! in_array($calculationType, [
            'fixed',
            'percentage',
            'formula',
            'one_time',
        ], true)) {
            throw ValidationException::withMessages([
                'calculation_type' => __('Unsupported salary calculation type.'),
            ]);
        }

        if ($calculationType === 'percentage') {
            $rate = (float) ($data['percentage_rate'] ?? 0);

            if ($rate < 0 || $rate > 100) {
                throw ValidationException::withMessages([
                    'percentage_rate' => __('Percentage rate must be between 0 and 100.'),
                ]);
            }
        }

        if ($calculationType === 'formula') {
            $config = $data['formula_config'] ?? [];
            $operation = $config['operation'] ?? null;

            $valid = match ($operation) {
                'percent_of_basic',
                'percent_of_gross' => (
                    (float) ($config['rate'] ?? 0) > 0
                    && (float) $config['rate'] <= 100
                ),

                'unpaid_leave_daily',
                'absence_daily' => (
                    (float) ($config['daily_divisor'] ?? 0) > 0
                ),

                default => false,
            };

            if (! $valid) {
                throw ValidationException::withMessages([
                    'formula_config' => __('Configure a supported payroll formula with valid parameters.'),
                ]);
            }

            if (
                in_array($operation, ['unpaid_leave_daily', 'absence_daily'], true)
                && $data['component_type'] !== 'deduction'
            ) {
                throw ValidationException::withMessages([
                    'component_type' => __('Leave and absence formulas must be deduction components.'),
                ]);
            }
        }

        $record = $component ?? new HrmSalaryComponent();

        if ($record->exists && $record->status !== 'draft') {
            throw ValidationException::withMessages([
                'component' => __('An active or approved component cannot be overwritten. Create a new component version instead.'),
            ]);
        }

        $record->fill($data);

        if (! $record->exists) {
            $record->created_by = auth()->id();
            $record->status = 'draft';
        }

        $record->save();

        app(HrmAuditService::class)->record(
            $component ? 'salary_component.updated' : 'salary_component.created',
            $record,
            [],
            $record->only([
                'code',
                'name',
                'component_type',
                'calculation_type',
                'default_amount',
                'percentage_rate',
                'formula_version',
            ])
        );

        return $record;
    }

    public function approveComponent(
        HrmSalaryComponent $component
    ): HrmSalaryComponent {
        Gate::authorize('Approve:HrmSalaryComponent');

        if ($component->status !== 'draft') {
            throw ValidationException::withMessages([
                'component' => __('Only a draft salary component can be activated.'),
            ]);
        }

        if ($component->created_by === auth()->id()) {
            throw ValidationException::withMessages([
                'component' => __('The person who prepared a salary component cannot approve it.'),
            ]);
        }

        if (
            $component->calculation_type === 'percentage'
            && (
                $component->percentage_rate === null
                || $component->percentage_rate < 0
                || $component->percentage_rate > 100
            )
        ) {
            throw ValidationException::withMessages([
                'percentage_rate' => __('Configure a valid percentage before approval.'),
            ]);
        }

        $component->forceFill([
            'status' => 'active',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ])->save();

        app(HrmAuditService::class)->record(
            'salary_component.approved',
            $component,
            ['status' => 'draft'],
            ['status' => 'active']
        );

        return $component;
    }

    /*
    |--------------------------------------------------------------------------
    | Salary Structure Templates and Versions
    |--------------------------------------------------------------------------
    */

    public function saveStructure(
        array $data,
        ?HrmSalaryStructure $structure = null
    ): HrmSalaryStructure {
        Gate::authorize($structure ? 'Update:HrmSalaryStructure' : 'Create:HrmSalaryStructure');

        $record = $structure ?? new HrmSalaryStructure();

        if ($record->exists && $record->status !== 'draft') {
            throw ValidationException::withMessages([
                'structure' => __('Only draft salary structure templates can be edited. Create a new version for changes to an active structure.'),
            ]);
        }

        $allowed = [
            'code',
            'name',
            'salary_grade_id',
            'description',
            'currency',
            'payment_frequency',
        ];

        $record->fill(
            array_intersect_key($data, array_flip($allowed))
        );

        if (! $record->exists) {
            $record->status = 'draft';
            $record->created_by = auth()->id();
        }

        $record->save();

        app(HrmAuditService::class)->record(
            $structure ? 'salary_structure.updated' : 'salary_structure.created',
            $record,
            [],
            $record->only([
                'code',
                'name',
                'salary_grade_id',
                'currency',
                'payment_frequency',
                'status',
            ])
        );

        return $record;
    }

    public function approveStructure(
        HrmSalaryStructure $structure
    ): HrmSalaryStructure {
        Gate::authorize('Approve:HrmSalaryStructure');

        if ($structure->status !== 'draft') {
            throw ValidationException::withMessages([
                'structure' => __('Only a draft salary structure template can be activated.'),
            ]);
        }

        if ($structure->created_by === auth()->id()) {
            throw ValidationException::withMessages([
                'structure' => __('The person who prepared a salary structure cannot approve it.'),
            ]);
        }

        $structure->forceFill([
            'status' => 'active',
        ])->save();

        app(HrmAuditService::class)->record(
            'salary_structure.activated',
            $structure,
            ['status' => 'draft'],
            ['status' => 'active']
        );

        return $structure;
    }

    public function addStructureComponent(
        HrmSalaryStructure $structure,
        array $data
    ): HrmSalaryStructureComponent {
        Gate::authorize('Update:HrmSalaryStructure');

        $component = HrmSalaryComponent::query()
            ->where('status', 'active')
            ->find($data['salary_component_id']);

        if (! $component) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'salary_component_id' => __('The selected salary component is unavailable or not approved. Please select an active salary component.'),
            ]);
        }

        return DB::transaction(function () use (
            $structure,
            $component,
            $data
        ): HrmSalaryStructureComponent {
            $version = null;

            if (! empty($data['salary_structure_version_id'])) {
                $version = HrmSalaryStructureVersion::query()
                    ->where('salary_structure_id', $structure->id)
                    ->whereKey($data['salary_structure_version_id'])
                    ->first();

                if (! $version) {
                    throw ValidationException::withMessages([
                        'salary_structure_version_id' => __(
                            'The selected version does not belong to this salary structure or no longer exists. Please select a valid draft version.'
                        ),
                    ]);
                }
            }

            if (! $version) {
                if (
                    ! isset($data['basic_salary'])
                    || ! isset($data['effective_from'])
                ) {
                    throw ValidationException::withMessages([
                        'basic_salary' => __('A new salary structure version requires a basic salary and effective date.'),
                    ]);
                }

                $versionNumber = (int) HrmSalaryStructureVersion::query()
                    ->where('salary_structure_id', $structure->id)
                    ->max('version_number') + 1;

                $version = HrmSalaryStructureVersion::query()->create([
                    'salary_structure_id' => $structure->id,
                    'version_number' => $versionNumber,
                    'basic_salary' => $data['basic_salary'],
                    'currency' => $structure->currency,
                    'effective_from' => $data['effective_from'],
                    'effective_until' => $data['effective_until'] ?? null,
                    'status' => 'draft',
                    'change_summary' => $data['change_summary'] ?? 'New salary structure version',
                    'prepared_by' => auth()->id(),
                ]);
            }

            if ($version->status !== 'draft') {
                throw ValidationException::withMessages([
                    'salary_structure_version_id' => __('Components can only be changed on a draft salary structure version.'),
                ]);
            }

            $assignment = HrmSalaryStructureComponent::query()->updateOrCreate(
                [
                    'salary_structure_version_id' => $version->id,
                    'salary_component_id' => $component->id,
                ],
                [
                    'amount' => $data['amount'] ?? 0,
                    'percentage_rate' => $data['percentage_rate'] ?? null,
                    'calculation_basis' => $data['calculation_basis'] ?? null,
                    'calculation_config' => $data['calculation_config'] ?? null,
                    'is_mandatory' => (bool) ($data['is_mandatory'] ?? false),
                ]
            );

            app(HrmAuditService::class)->record(
                'salary_structure.component_added',
                $assignment,
                [],
                [
                    'salary_structure_id' => $structure->id,
                    'salary_structure_version_id' => $version->id,
                    'salary_component_id' => $component->id,
                ]
            );

            return $assignment;
        }, attempts: 3);
    }


    /*
    |--------------------------------------------------------------------------
    | Salary Structure Version Approval
    |--------------------------------------------------------------------------
    */

    public function submitSalaryStructureVersion(
        HrmSalaryStructureVersion $version
    ): HrmSalaryStructureVersion {
        Gate::authorize('Submit:HrmSalaryStructureVersion');

        return DB::transaction(function () use ($version): HrmSalaryStructureVersion {
            $version = HrmSalaryStructureVersion::query()
                ->lockForUpdate()
                ->findOrFail($version->id);

            if ($version->status !== 'draft') {
                throw ValidationException::withMessages([
                    'version' => __('Only draft salary structure versions can be submitted.'),
                ]);
            }

            $version->status = 'submitted';
            $version->save();

            app(HrmAuditService::class)->record(
                'salary_structure_version.submitted',
                $version,
                ['status' => 'draft'],
                ['status' => 'submitted']
            );

            return $version->fresh(['salaryStructure', 'components', 'preparer']);
        }, attempts: 3);
    }

    public function approveSalaryStructureVersion(
        HrmSalaryStructureVersion $version
    ): HrmSalaryStructureVersion {
        Gate::authorize('Approve:HrmSalaryStructureVersion');

        return DB::transaction(function () use ($version): HrmSalaryStructureVersion {
            $version = HrmSalaryStructureVersion::query()
                ->lockForUpdate()
                ->findOrFail($version->id);

            if ($version->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'version' => __('Only submitted salary structure versions can be approved.'),
                ]);
            }

            if ((int) $version->prepared_by === (int) auth()->id()) {
                throw ValidationException::withMessages([
                    'version' => __('The person who prepared this salary structure version cannot approve it.'),
                ]);
            }

            $version->forceFill([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ])->save();

            app(HrmAuditService::class)->record(
                'salary_structure_version.approved',
                $version,
                ['status' => 'submitted'],
                [
                    'status' => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => $version->approved_at,
                ]
            );

            return $version->fresh(['salaryStructure', 'components', 'preparer', 'approver']);
        }, attempts: 3);
    }

    public function rejectSalaryStructureVersion(
        HrmSalaryStructureVersion $version
    ): HrmSalaryStructureVersion {
        Gate::authorize('Reject:HrmSalaryStructureVersion');

        return DB::transaction(function () use ($version): HrmSalaryStructureVersion {
            $version = HrmSalaryStructureVersion::query()
                ->lockForUpdate()
                ->findOrFail($version->id);

            if ($version->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'version' => __('Only submitted salary structure versions can be rejected.'),
                ]);
            }

            if ((int) $version->prepared_by === (int) auth()->id()) {
                throw ValidationException::withMessages([
                    'version' => __('The person who prepared this salary structure version cannot reject it.'),
                ]);
            }

            $version->status = 'rejected';
            $version->save();

            app(HrmAuditService::class)->record(
                'salary_structure_version.rejected',
                $version,
                ['status' => 'submitted'],
                ['status' => 'rejected']
            );

            return $version->fresh(['salaryStructure', 'components', 'preparer']);
        }, attempts: 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Payroll Periods
    |--------------------------------------------------------------------------
    */

    public function savePeriod(
        array $data,
        ?HrmPayrollPeriod $period = null
    ): HrmPayrollPeriod {
        Gate::authorize($period ? 'Update:HrmPayrollPeriod' : 'Create:HrmPayrollPeriod');

        if ($period && $period->status !== 'draft') {
            throw ValidationException::withMessages([
                'period' => __('Only draft payroll periods can be edited.'),
            ]);
        }

        if ($data['ends_on'] < $data['starts_on']) {
            throw ValidationException::withMessages([
                'ends_on' => __('Payroll period end date must follow its start date.'),
            ]);
        }

        if (
            ($data['proration_policy'] ?? 'none') === 'fixed_divisor'
            && (float) ($data['fixed_proration_divisor'] ?? 0) <= 0
        ) {
            throw ValidationException::withMessages([
                'fixed_proration_divisor' => __('A positive fixed proration divisor is required.'),
            ]);
        }

        $query = HrmPayrollPeriod::query()
            ->where('status', '!=', 'cancelled')
            ->whereDate('starts_on', '<=', $data['ends_on'])
            ->whereDate('ends_on', '>=', $data['starts_on']);

        if ($period) {
            $query->whereKeyNot($period->id);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'starts_on' => __('Payroll periods cannot overlap.'),
            ]);
        }

        return DB::transaction(function () use ($data, $period): HrmPayrollPeriod {
            $record = $period ?? new HrmPayrollPeriod();

            $before = $record->exists
                ? $record->only(['code', 'name', 'starts_on', 'ends_on', 'status'])
                : [];

            $record->fill($data);

            if (! $record->exists) {
                $record->created_by = auth()->id();
                $record->status = 'draft';
            }

            $record->save();

            app(HrmAuditService::class)->record(
                $period ? 'payroll_period.updated' : 'payroll_period.created',
                $record,
                $before,
                $record->only(['code', 'name', 'starts_on', 'ends_on', 'status'])
            );

            return $record;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Finance Payroll Budgets
    |--------------------------------------------------------------------------
    */

    public function saveBudget(
        array $data,
        ?HrmPayrollBudget $budget = null
    ): HrmPayrollBudget {
        Gate::authorize($budget ? 'Update:HrmPayrollBudget' : 'Create:HrmPayrollBudget');

        return DB::transaction(function () use ($data, $budget): HrmPayrollBudget {
            $record = $budget ?? HrmPayrollBudget::query()
                ->firstOrNew([
                    'payroll_period_id' => $data['payroll_period_id'],
                ]);

            if ($record->exists && ! in_array($record->status, ['draft', 'submitted'], true)) {
                throw ValidationException::withMessages([
                    'budget' => __('An approved, locked or closed payroll budget cannot be edited.'),
                ]);
            }

            $departmentsProvided = array_key_exists('departments', $data);

            $departments = collect($data['departments'] ?? [])
                ->filter(fn ($row) => filled($row['department_id'] ?? null));

            $before = $record->exists
                ? $record->only(['total_budget', 'budget_basis', 'status'])
                : [];

            $record->fill(
                collect($data)->except('departments')->all()
            );

            if (! $record->exists) {
                $record->status = 'draft';
                $record->prepared_by = auth()->id();
            }

            $record->save();

            /*
             * Existing department budget rows are never deleted.
             * This preserves the budget history.
             */
            if ($departmentsProvided) {
                foreach ($departments as $row) {
                    $departmentBudget = HrmDepartmentPayrollBudget::query()
                        ->firstOrNew([
                            'payroll_budget_id' => $record->id,
                            'department_id' => $row['department_id'],
                        ]);

                    if (
                        $departmentBudget->exists
                        && ! in_array($departmentBudget->status, ['draft', 'submitted'], true)
                    ) {
                        if (
                            (float) $departmentBudget->allocated_amount
                            !== (float) ($row['allocated_amount'] ?? 0)
                        ) {
                            throw ValidationException::withMessages([
                                'departments' => __('An approved department allocation cannot be overwritten.'),
                            ]);
                        }

                        continue;
                    }

                    $departmentBudget->fill([
                        'allocated_amount' => $row['allocated_amount'] ?? 0,
                        'notes' => $row['notes'] ?? null,
                        'status' => 'draft',
                    ])->save();
                }
            }

            $departmentTotal = (float) $record->departmentBudgets()
                ->sum('allocated_amount');

            if ($departmentTotal > (float) $record->total_budget) {
                throw ValidationException::withMessages([
                    'departments' => __('Department budgets cannot exceed the total Finance budget.'),
                ]);
            }

            app(HrmAuditService::class)->record(
                $budget ? 'payroll_budget.updated' : 'payroll_budget.created',
                $record,
                $before,
                [
                    'total_budget' => $record->total_budget,
                    'budget_basis' => $record->budget_basis,
                    'department_total' => $departmentTotal,
                ]
            );

            return $record->load('departmentBudgets');
        }, attempts: 3);
    }

    public function approveBudget(
        HrmPayrollBudget $budget
    ): HrmPayrollBudget {
        Gate::authorize('Approve:HrmPayrollBudget');

        return DB::transaction(function () use ($budget): HrmPayrollBudget {
            $budget = HrmPayrollBudget::query()
                ->with('departmentBudgets')
                ->lockForUpdate()
                ->findOrFail($budget->id);

            if (! in_array($budget->status, ['draft', 'submitted'], true)) {
                throw ValidationException::withMessages([
                    'budget' => __('Only a draft or submitted budget can be approved.'),
                ]);
            }

            if ($budget->prepared_by === auth()->id()) {
                throw ValidationException::withMessages([
                    'budget' => __('The person who prepared the Finance budget cannot approve it.'),
                ]);
            }

            $departmentTotal = (float) $budget->departmentBudgets
                ->sum('allocated_amount');

            if ($departmentTotal > (float) $budget->total_budget) {
                throw ValidationException::withMessages([
                    'budget' => __('Department budgets exceed the total Finance budget.'),
                ]);
            }

            if ($budget->total_budget <= 0) {
                throw ValidationException::withMessages([
                    'total_budget' => __('The total payroll budget must be greater than zero.'),
                ]);
            }

            $budget->forceFill([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ])->save();

            $budget->departmentBudgets()->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            app(HrmAuditService::class)->record(
                'payroll_budget.approved',
                $budget,
                ['status' => 'draft'],
                [
                    'status' => 'approved',
                    'total_budget' => $budget->total_budget,
                    'department_total' => $departmentTotal,
                ]
            );

            return $budget->fresh('departmentBudgets');
        }, attempts: 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Salary Assignments
    |--------------------------------------------------------------------------
    */

    public function saveEmployeeSalaryStructure(
        array $data,
        ?HrmEmployeeSalaryStructure $assignment = null
    ): HrmEmployeeSalaryStructure {
        Gate::authorize(
            $assignment
                ? 'Update:HrmEmployeeSalaryStructure'
                : 'Create:HrmEmployeeSalaryStructure'
        );

        return DB::transaction(function () use ($data, $assignment): HrmEmployeeSalaryStructure {
            if ($assignment && $assignment->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => __('Only draft salary assignments can be edited.'),
                ]);
            }

            $employee = HrmEmployee::query()->findOrFail($data['employee_id']);

            if (! in_array($employee->employment_status, ['active', 'on_leave'], true)) {
                throw ValidationException::withMessages([
                    'employee_id' => __('Only active employees or employees on leave can receive a new salary assignment.'),
                ]);
            }

            if (! $employee->department_id) {
                throw ValidationException::withMessages([
                    'employee_id' => __('Assign the employee to a department before creating a salary assignment.'),
                ]);
            }

            $structure = HrmSalaryStructure::query()
                ->where('status', 'active')
                ->findOrFail($data['salary_structure_id']);

            $version = HrmSalaryStructureVersion::query()
                ->where('salary_structure_id', $structure->id)
                ->whereIn('status', ['approved', 'active'])
                ->findOrFail($data['salary_structure_version_id']);

            $start = \Illuminate\Support\Carbon::parse($data['effective_from'])->startOfDay();
            $end = filled($data['effective_until'] ?? null)
                ? \Illuminate\Support\Carbon::parse($data['effective_until'])->startOfDay()
                : null;

            if ($end && $end->lt($start)) {
                throw ValidationException::withMessages([
                    'effective_until' => __('The end date must be on or after the start date.'),
                ]);
            }

            if (
                $start->lt($version->effective_from->copy()->startOfDay())
                || ($version->effective_until && $start->gt($version->effective_until->copy()->endOfDay()))
            ) {
                throw ValidationException::withMessages([
                    'effective_from' => __('The assignment start date must fall within the selected salary version effective dates.'),
                ]);
            }

            if ($end && $version->effective_until && $end->gt($version->effective_until)) {
                throw ValidationException::withMessages([
                    'effective_until' => __('The assignment cannot continue beyond the selected salary version end date.'),
                ]);
            }

            $overlap = HrmEmployeeSalaryStructure::query()
                ->where('employee_id', $employee->id)
                ->whereIn('status', ['pending_approval', 'approved', 'active'])
                ->when($assignment, fn ($query) => $query->whereKeyNot($assignment->id))
                ->whereDate('effective_from', '<=', ($end?->toDateString() ?? '9999-12-31'))
                ->where(function ($query) use ($start): void {
                    $query->whereNull('effective_until')
                        ->orWhereDate('effective_until', '>=', $start->toDateString());
                })
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'effective_from' => __('This employee already has an approved or pending salary assignment that overlaps these dates.'),
                ]);
            }

            $record = $assignment ?? new HrmEmployeeSalaryStructure();

            $record->fill([
                'employee_id' => $employee->id,
                'salary_structure_id' => $structure->id,
                'salary_structure_version_id' => $version->id,
                'effective_from' => $start->toDateString(),
                'effective_until' => $end?->toDateString(),
                'status' => 'draft',
                'assigned_by' => $assignment?->assigned_by ?? auth()->id(),
                'notes' => $data['notes'] ?? null,
            ]);

            $record->save();

            app(HrmAuditService::class)->record(
                $assignment ? 'employee_salary_assignment_updated' : 'employee_salary_assignment_created',
                $record,
                [],
                $record->getAttributes(),
            );

            return $record->fresh([
                'employee',
                'salaryStructure',
                'salaryStructureVersion',
            ]);
        }, attempts: 3);
    }

    public function approveEmployeeSalaryStructure(
        HrmEmployeeSalaryStructure $assignment
    ): HrmEmployeeSalaryStructure {
        Gate::authorize('Approve:HrmEmployeeSalaryStructure');

        return DB::transaction(function () use ($assignment): HrmEmployeeSalaryStructure {
            $assignment = HrmEmployeeSalaryStructure::query()
                ->lockForUpdate()
                ->findOrFail($assignment->id);

            if (! in_array($assignment->status, ['draft', 'pending_approval'], true)) {
                throw ValidationException::withMessages([
                    'assignment' => __('Only draft or pending salary assignments can be approved.'),
                ]);
            }

            if ((int) $assignment->assigned_by === (int) auth()->id()) {
                throw ValidationException::withMessages([
                    'assignment' => __('The person who prepared this salary assignment cannot approve it.'),
                ]);
            }

            $version = HrmSalaryStructureVersion::query()
                ->where('salary_structure_id', $assignment->salary_structure_id)
                ->whereIn('status', ['approved', 'active'])
                ->findOrFail($assignment->salary_structure_version_id);

            $today = now()->startOfDay();

            $assignment->status = $assignment->effective_from->startOfDay()->lte($today)
                ? 'active'
                : 'approved';
            $assignment->approved_by = auth()->id();
            $assignment->approved_at = now();
            $assignment->save();

            app(HrmAuditService::class)->record(
                'employee_salary_assignment_approved',
                $assignment,
                [],
                $assignment->getAttributes(),
            );

            return $assignment->fresh([
                'employee',
                'salaryStructure',
                'salaryStructureVersion',
                'approver',
            ]);
        }, attempts: 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Salary Allocations
    |--------------------------------------------------------------------------
    */

    public function allocateEmployee(
        array $data,
        ?HrmEmployeeSalaryAllocation $allocation = null
    ): HrmEmployeeSalaryAllocation {
        Gate::authorize(
            $allocation
                ? 'Update:HrmEmployeeSalaryAllocation'
                : 'Create:HrmEmployeeSalaryAllocation'
        );

        return DB::transaction(function () use ($data, $allocation): HrmEmployeeSalaryAllocation {
            $period = HrmPayrollPeriod::query()
                ->with('budget.departmentBudgets')
                ->lockForUpdate()
                ->findOrFail($data['payroll_period_id']);

            if (! $period->budget || $period->budget->status !== 'approved') {
                throw ValidationException::withMessages([
                    'payroll_period_id' => __('Approve the Finance payroll budget before preparing employee allocations.'),
                ]);
            }

            if (! in_array($period->status, ['draft', 'open'], true)) {
                throw ValidationException::withMessages([
                    'payroll_period_id' => __('This payroll period is not open for new allocations.'),
                ]);
            }

            $employee = HrmEmployee::query()
                ->with(['department', 'position'])
                ->findOrFail($data['employee_id']);

            $eligibleByDates = (
                ! $employee->joined_on
                || $employee->joined_on->lte($period->ends_on)
            ) && (
                ! $employee->separated_on
                || $employee->separated_on->gte($period->starts_on)
            );

            $eligibleStatus = in_array(
                $employee->employment_status,
                ['active', 'on_leave', 'separated'],
                true
            );

            if (! $eligibleStatus || ! $eligibleByDates) {
                throw ValidationException::withMessages([
                    'employee_id' => __('Employee is not eligible for this payroll period.'),
                ]);
            }

            if (! $employee->department_id) {
                throw ValidationException::withMessages([
                    'employee_id' => __('The employee must have an assigned department.'),
                ]);
            }

            $assignment = HrmEmployeeSalaryStructure::query()
                ->with(['salaryStructure', 'salaryStructureVersion'])
                ->findOrFail($data['employee_salary_structure_id']);

            if ((int) $assignment->employee_id !== (int) $employee->id) {
                throw ValidationException::withMessages([
                    'employee_salary_structure_id' => __('The selected salary assignment belongs to another employee.'),
                ]);
            }

            if (! in_array($assignment->status, ['approved', 'active'], true)) {
                throw ValidationException::withMessages([
                    'employee_salary_structure_id' => __('The employee salary assignment must be approved or active.'),
                ]);
            }

            $calc = app(HrmSalaryCalculationService::class)->calculate(
                $assignment,
                $period->starts_on->toDateString(),
                $period->ends_on->toDateString(),
                $period->proration_policy,
                $period->fixed_proration_divisor
                    ? (float) $period->fixed_proration_divisor
                    : null,
                $employee,
                $period->proration_config ?? [],
            );

            $cost = $period->budget->budget_basis === 'total_employer_cost'
                ? $calc['total_employer_cost']
                : $calc['gross_salary'];

            $record = $allocation ?? HrmEmployeeSalaryAllocation::query()
                ->firstOrNew([
                    'payroll_period_id' => $period->id,
                    'employee_id' => $employee->id,
                ]);

            if (
                $record->exists
                && ! in_array($record->status, ['draft', 'rejected'], true)
            ) {
                throw ValidationException::withMessages([
                    'allocation' => __('Only draft or rejected allocations can be changed.'),
                ]);
            }

            $record->fill([
                'payroll_period_id' => $period->id,
                'employee_id' => $employee->id,
                'department_id' => $employee->department_id,
                'position_id' => $employee->position_id,
                'employee_salary_structure_id' => $assignment->id,
                'basic_salary' => $calc['basic_salary'],
                'estimated_earnings' => $calc['earnings'],
                'estimated_deductions' => $calc['deductions'],
                'estimated_employer_contributions' => $calc['employer_contributions'],
                'estimated_net_salary' => $calc['net_salary'],
                'budget_cost_amount' => $cost,
                'notes' => $data['notes'] ?? null,
            ]);

            if (! $record->exists) {
                $record->status = 'draft';
                $record->prepared_by = auth()->id();
            } else {
                $record->status = 'draft';
            }

            $record->save();

            app(HrmAuditService::class)->record(
                $allocation ? 'salary_allocation.updated' : 'salary_allocation.created',
                $record,
                [],
                [
                    'employee_id' => $employee->id,
                    'period_id' => $period->id,
                    'employee_salary_structure_id' => $assignment->id,
                    'budget_cost_amount' => $cost,
                ]
            );

            return $record->fresh([
                'employee',
                'employeeSalaryStructure',
            ]);
        }, attempts: 3);
    }

    public function advanceAllocation(
        HrmEmployeeSalaryAllocation $allocation,
        string $action
    ): HrmEmployeeSalaryAllocation {
        $stages = [
            'submit' => ['draft', 'submitted', 'Submit:HrmEmployeeSalaryAllocation'],
            'hr_review' => ['submitted', 'hr_review', 'Review:HrmEmployeeSalaryAllocation'],
            'finance_verify' => ['hr_review', 'finance_verification', 'Verify:HrmEmployeeSalaryAllocation'],
            'approve' => ['finance_verification', 'approved', 'Approve:HrmEmployeeSalaryAllocation'],
            'management_approve' => ['finance_verification', 'approved', 'Approve:HrmEmployeeSalaryAllocation'],
        ];

        if (! isset($stages[$action])) {
            throw ValidationException::withMessages([
                'allocation' => __('Choose a valid allocation workflow action.'),
            ]);
        }

        [$expected, $next, $permission] = $stages[$action];

        Gate::authorize($permission);

        return DB::transaction(function () use (
            $allocation,
            $action,
            $expected,
            $next
        ): HrmEmployeeSalaryAllocation {
            $allocation = HrmEmployeeSalaryAllocation::query()
                ->lockForUpdate()
                ->findOrFail($allocation->id);

            if ($allocation->status !== $expected) {
                throw ValidationException::withMessages([
                    'allocation' => __('Salary allocation is not at the required approval stage.'),
                ]);
            }

            if ($action !== 'submit' && $allocation->prepared_by === auth()->id()) {
                throw ValidationException::withMessages([
                    'allocation' => __('The person who prepared an allocation cannot review or approve it.'),
                ]);
            }

            if (
                $action === 'finance_verify'
                && (int) $allocation->hr_reviewed_by === (int) auth()->id()
            ) {
                throw ValidationException::withMessages([
                    'allocation' => __('HR reviewer and Finance verifier must be different people.'),
                ]);
            }

            if ($action === 'approve' || $action === 'management_approve') {
                if (
                    (int) $allocation->hr_reviewed_by === (int) auth()->id()
                    || (int) $allocation->finance_verified_by === (int) auth()->id()
                ) {
                    throw ValidationException::withMessages([
                        'allocation' => __('The final approver must be different from the HR reviewer and Finance verifier.'),
                    ]);
                }

                $period = HrmPayrollPeriod::query()
                    ->with('budget.departmentBudgets')
                    ->lockForUpdate()
                    ->findOrFail($allocation->payroll_period_id);

                $budget = $period->budget;

                if (! $budget || $budget->status !== 'approved') {
                    throw ValidationException::withMessages([
                        'budget' => __('An approved Finance budget is required.'),
                    ]);
                }

                $departmentBudget = $budget->departmentBudgets
                    ->firstWhere('department_id', $allocation->department_id);

                if (! $departmentBudget || $departmentBudget->status !== 'approved') {
                    throw ValidationException::withMessages([
                        'department_budget' => __('An approved department budget is required.'),
                    ]);
                }

                $deptUsed = (float) HrmEmployeeSalaryAllocation::query()
                    ->where('payroll_period_id', $period->id)
                    ->where('department_id', $allocation->department_id)
                    ->where('status', 'approved')
                    ->whereKeyNot($allocation->id)
                    ->sum('budget_cost_amount');

                $allUsed = (float) HrmEmployeeSalaryAllocation::query()
                    ->where('payroll_period_id', $period->id)
                    ->where('status', 'approved')
                    ->whereKeyNot($allocation->id)
                    ->sum('budget_cost_amount');

                if (
                    $deptUsed + (float) $allocation->budget_cost_amount
                    > (float) $departmentBudget->allocated_amount
                    || $allUsed + (float) $allocation->budget_cost_amount
                    > (float) $budget->total_budget
                ) {
                    throw ValidationException::withMessages([
                        'budget' => __('Salary allocation exceeds the remaining department or total Finance budget.'),
                    ]);
                }
            }

            $updates = ['status' => $next];

            if ($action === 'hr_review') {
                $updates['hr_reviewed_by'] = auth()->id();
                $updates['hr_reviewed_at'] = now();
            }

            if ($action === 'finance_verify') {
                $updates['finance_verified_by'] = auth()->id();
                $updates['finance_verified_at'] = now();
            }

            if ($action === 'approve' || $action === 'management_approve') {
                $updates['approved_by'] = auth()->id();
                $updates['approved_at'] = now();
            }

            $before = ['status' => $allocation->status];

            $allocation->forceFill($updates)->save();

            app(HrmAuditService::class)->record(
                'salary_allocation.'.$next,
                $allocation,
                $before,
                [
                    'status' => $next,
                    'actor_id' => auth()->id(),
                ]
            );

            return $allocation;
        }, attempts: 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Payroll Calculation
    |--------------------------------------------------------------------------
    */

    public function calculatePayroll(
        HrmPayrollPeriod $period
    ): HrmPayrollRun {
        Gate::authorize('Process:HrmPayrollRun');

        return DB::transaction(function () use ($period): HrmPayrollRun {
            $period = HrmPayrollPeriod::query()
                ->with('budget.departmentBudgets')
                ->lockForUpdate()
                ->findOrFail($period->id);

            if (! $period->budget || $period->budget->status !== 'approved') {
                throw ValidationException::withMessages([
                    'period' => __('An approved Finance payroll budget is required.'),
                ]);
            }

            if (! in_array($period->status, ['open', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'period' => __('The payroll period must be open before payroll calculation.'),
                ]);
            }

            if (HrmPayrollRun::query()->where('payroll_period_id', $period->id)->exists()) {
                throw ValidationException::withMessages([
                    'period' => __('A payroll run already exists for this period.'),
                ]);
            }

            $allocations = HrmEmployeeSalaryAllocation::query()
                ->with([
                    'employee.department',
                    'employee.position',
                    'employeeSalaryStructure.salaryStructure',
                    'employeeSalaryStructure.salaryStructureVersion.components.salaryComponent',
                ])
                ->where('payroll_period_id', $period->id)
                ->where('status', 'approved')
                ->orderBy('id')
                ->get();

            if ($allocations->isEmpty()) {
                throw ValidationException::withMessages([
                    'period' => __('At least one approved employee salary allocation is required.'),
                ]);
            }

            $adjustments = HrmPayrollAdjustment::query()
                ->where('apply_to_period_id', $period->id)
                ->where('status', 'approved')
                ->orderBy('id')
                ->get();

            $adjustmentsByEmployee = $adjustments->groupBy('employee_id');

            $run = HrmPayrollRun::query()->create([
                'payroll_period_id' => $period->id,
                'run_number' => app(CodeGenerator::class)->generate(
                    new HrmPayrollRun(),
                    'run_number',
                    'PAY'
                ),
                'status' => 'calculating',
                'created_by' => auth()->id(),
                'calculation_version' => 1,
            ]);

            $totals = [
                'basic' => 0,
                'earnings' => 0,
                'gross' => 0,
                'tax' => 0,
                'pension' => 0,
                'other_deductions' => 0,
                'deductions' => 0,
                'net' => 0,
                'employer_contributions' => 0,
                'employer_cost' => 0,
            ];

            $departmentTotals = [];
            $appliedAdjustmentIds = [];

            foreach ($allocations as $allocation) {
                $assignment = $allocation->employeeSalaryStructure;

                if (! $assignment) {
                    throw ValidationException::withMessages([
                        'salary_structure' => __('An approved allocation has no employee salary assignment.'),
                    ]);
                }

                $employee = $allocation->employee;

                $calc = app(HrmSalaryCalculationService::class)->calculate(
                    $assignment,
                    $period->starts_on->toDateString(),
                    $period->ends_on->toDateString(),
                    $period->proration_policy,
                    $period->fixed_proration_divisor
                        ? (float) $period->fixed_proration_divisor
                        : null,
                    $employee,
                    $period->proration_config ?? [],
                );

                $employeeAdjustments = $adjustmentsByEmployee->get(
                    $allocation->employee_id,
                    collect()
                );

                foreach ($employeeAdjustments as $adjustment) {
                    $amount = (float) $adjustment->amount;

                    if ($amount == 0) {
                        throw ValidationException::withMessages([
                            'adjustment' => __('An approved payroll adjustment cannot be zero.'),
                        ]);
                    }

                    $componentType = null;
                    $componentAmount = abs($amount);

                    if (in_array($adjustment->adjustment_type, ['earning', 'arrears'], true)) {
                        $componentType = 'earning';
                        $calc['earnings'] += $componentAmount;
                        $calc['gross_salary'] += $componentAmount;
                        $calc['net_salary'] += $componentAmount;
                    } elseif (in_array($adjustment->adjustment_type, ['deduction', 'recovery'], true)) {
                        $componentType = 'deduction';
                        $calc['deductions'] += $componentAmount;
                        $calc['net_salary'] -= $componentAmount;
                    } elseif (in_array($adjustment->adjustment_type, ['correction', 'reversal'], true)) {
                        $componentType = $amount > 0 ? 'earning' : 'deduction';

                        if ($amount > 0) {
                            $calc['earnings'] += $componentAmount;
                            $calc['gross_salary'] += $componentAmount;
                            $calc['net_salary'] += $componentAmount;
                        } else {
                            $calc['deductions'] += $componentAmount;
                            $calc['net_salary'] -= $componentAmount;
                        }
                    } else {
                        throw ValidationException::withMessages([
                            'adjustment' => __('Unsupported payroll adjustment type.'),
                        ]);
                    }

                    $calc['components'][] = [
                        'salary_component_id' => null,
                        'component_code' => 'ADJ-'.$adjustment->id,
                        'component_name' => $adjustment->description ?: __('Payroll adjustment'),
                        'component_type' => $componentType,
                        'calculation_type' => 'fixed',
                        'quantity' => 1,
                        'basis_amount' => 0,
                        'rate' => null,
                        'amount' => $componentAmount,
                        'formula_version' => 1,
                        'calculation_details' => [
                            'adjustment_id' => $adjustment->id,
                            'adjustment_type' => $adjustment->adjustment_type,
                            'reason' => $adjustment->reason,
                        ],
                    ];

                    $appliedAdjustmentIds[] = $adjustment->id;
                }

                $calc['gross_salary'] = round(
                    $calc['basic_salary'] + $calc['earnings'],
                    2
                );

                $calc['deductions'] = round($calc['deductions'], 2);
                $calc['net_salary'] = round(
                    $calc['gross_salary'] - $calc['deductions'],
                    2
                );

                if ($calc['net_salary'] < 0) {
                    throw ValidationException::withMessages([
                        'net_salary' => __('Payroll adjustments make an employee net salary negative.'),
                    ]);
                }

                $calc['total_employer_cost'] = round(
                    $calc['gross_salary'] + $calc['employer_contributions'],
                    2
                );

                $structure = $assignment->salaryStructure;
                $version = $assignment->salaryStructureVersion;

                $departmentName = $employee->department?->name;
                $positionName = $employee->position?->title;

                $item = $run->items()->create([
                    'employee_id' => $employee->id,
                    'department_id' => $allocation->department_id,
                    'employee_salary_structure_id' => $assignment->id,

                    'employee_snapshot' => [
                        'employee_id' => $employee->id,
                        'employee_number' => $employee->employee_number,
                        'full_name' => $employee->full_name,
                        'department_id' => $employee->department_id,
                        'department' => $departmentName,
                        'position_id' => $employee->position_id,
                        'position' => $positionName,
                    ],

                    'salary_structure_snapshot' => [
                        'salary_structure_id' => $structure?->id,
                        'salary_structure_code' => $structure?->code,
                        'salary_structure_name' => $structure?->name,
                        'salary_structure_version_id' => $version?->id,
                        'version_number' => $version?->version_number,
                        'currency' => $structure?->currency,
                        'basic_salary' => $calc['basic_salary'],
                    ],

                    'basic_salary' => $calc['basic_salary'],
                    'total_earnings' => $calc['earnings'],
                    'gross_salary' => $calc['gross_salary'],

                    // Tax and pension remain zero until verified configurations
                    // are explicitly implemented and approved.
                    'tax_amount' => 0,
                    'employee_pension_amount' => 0,
                    'other_deductions' => $calc['deductions'],
                    'total_deductions' => $calc['deductions'],

                    'net_salary' => $calc['net_salary'],
                    'employer_contributions' => $calc['employer_contributions'],
                    'total_employer_cost' => $calc['total_employer_cost'],

                    'paid_amount' => 0,
                    'outstanding_amount' => $calc['net_salary'],
                    'payment_status' => 'not_yet_paid',

                    'formula_version' => 1,
                    'calculation_breakdown' => $calc,
                ]);

                foreach ($calc['components'] as $line) {
                    $item->components()->create($line);
                }

                foreach ($employeeAdjustments as $adjustment) {
                    $adjustment->forceFill([
                        'status' => 'applied',
                        'applied_to_payroll_item_id' => $item->id,
                    ])->save();

                    app(HrmAuditService::class)->record(
                        'payroll.adjustment.applied',
                        $adjustment,
                        ['status' => 'approved'],
                        [
                            'status' => 'applied',
                            'payroll_item_id' => $item->id,
                        ]
                    );
                }

                $totals['basic'] += $calc['basic_salary'];
                $totals['earnings'] += $calc['earnings'];
                $totals['gross'] += $calc['gross_salary'];
                $totals['tax'] += 0;
                $totals['pension'] += 0;
                $totals['other_deductions'] += $calc['deductions'];
                $totals['deductions'] += $calc['deductions'];
                $totals['net'] += $calc['net_salary'];
                $totals['employer_contributions'] += $calc['employer_contributions'];
                $totals['employer_cost'] += $calc['total_employer_cost'];

                $departmentCost = $period->budget->budget_basis === 'total_employer_cost'
                    ? $calc['total_employer_cost']
                    : $calc['gross_salary'];

                $departmentTotals[$allocation->department_id] =
                    ($departmentTotals[$allocation->department_id] ?? 0)
                    + $departmentCost;
            }

            if (count($appliedAdjustmentIds) !== $adjustments->count()) {
                throw ValidationException::withMessages([
                    'adjustment' => __('An approved adjustment targets an employee without an approved salary allocation in this period.'),
                ]);
            }

            foreach ($period->budget->departmentBudgets as $departmentBudget) {
                $actual = (float) ($departmentTotals[$departmentBudget->department_id] ?? 0);

                if ($actual > (float) $departmentBudget->allocated_amount) {
                    throw ValidationException::withMessages([
                        'department_budget' => __('Calculated payroll exceeds a department salary budget.'),
                    ]);
                }
            }

            $budgetTotal = $period->budget->budget_basis === 'total_employer_cost'
                ? $totals['employer_cost']
                : $totals['gross'];

            if ($budgetTotal > (float) $period->budget->total_budget) {
                throw ValidationException::withMessages([
                    'budget' => __('Calculated payroll exceeds the approved Finance budget.'),
                ]);
            }

            $run->forceFill([
                'status' => 'calculated',
                'employee_count' => $allocations->count(),

                'basic_salary_total' => round($totals['basic'], 2),
                'earnings_total' => round($totals['earnings'], 2),
                'gross_total' => round($totals['gross'], 2),

                'tax_total' => round($totals['tax'], 2),
                'pension_employee_total' => round($totals['pension'], 2),
                'other_deductions_total' => round($totals['other_deductions'], 2),
                'deduction_total' => round($totals['deductions'], 2),

                'net_total' => round($totals['net'], 2),
                'employer_contributions_total' => round($totals['employer_contributions'], 2),
                'total_employer_cost' => round($totals['employer_cost'], 2),

                'calculated_by' => auth()->id(),
                'calculated_at' => now(),
                'calculation_version' => 1,

                'calculation_summary' => [
                    'department_totals' => $departmentTotals,
                    'budget_basis' => $period->budget->budget_basis,
                    'budget_utilization' => round($budgetTotal, 2),
                    'budget_limit' => (float) $period->budget->total_budget,
                    'adjustment_ids' => $appliedAdjustmentIds,
                ],
            ])->save();

            $period->forceFill([
                'status' => 'processing',
            ])->save();

            app(HrmAuditService::class)->record(
                'payroll.calculated',
                $run,
                [],
                [
                    'employee_count' => $run->employee_count,
                    'gross_total' => $run->gross_total,
                    'net_total' => $run->net_total,
                    'total_employer_cost' => $run->total_employer_cost,
                ]
            );

            return $run->load(['items.components', 'period']);
        }, attempts: 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Payroll Approval Workflow
    |--------------------------------------------------------------------------
    */

    public function advanceRun(
        HrmPayrollRun $run,
        string $action,
        ?string $notes = null
    ): HrmPayrollRun {
        $stages = [
            'hr_review' => [
                'Review:HrmPayrollRun',
                'calculated',
                'hr_review',
            ],
            'finance_verify' => [
                'Verify:HrmPayrollRun',
                'hr_review',
                'finance_verification',
            ],
            'management_review' => [
                'Review:HrmPayrollRun',
                'finance_verification',
                'management_approval',
            ],
            'management_approve' => [
                'Approve:HrmPayrollRun',
                'management_approval',
                'approved',
            ],
            // Compatibility with the previous approval screen.
            'approve' => [
                'Approve:HrmPayrollRun',
                'finance_verification',
                'approved',
            ],
        ];

        if (! isset($stages[$action])) {
            throw ValidationException::withMessages([
                'run' => __('Choose a valid payroll approval action.'),
            ]);
        }

        [$permission, $expected, $next] = $stages[$action];

        Gate::authorize($permission);

        return DB::transaction(function () use (
            $run,
            $action,
            $expected,
            $next,
            $notes
        ): HrmPayrollRun {
            $run = HrmPayrollRun::query()
                ->with('approvals')
                ->lockForUpdate()
                ->findOrFail($run->id);

            if ($run->status !== $expected) {
                throw ValidationException::withMessages([
                    'run' => __('Payroll run is not at the required approval stage.'),
                ]);
            }

            $previousActors = $run->approvals
                ->where('decision', 'approved')
                ->pluck('actor_id')
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->all();

            if (in_array((int) auth()->id(), $previousActors, true)) {
                throw ValidationException::withMessages([
                    'run' => __('Payroll approval stages require separate reviewers.'),
                ]);
            }

            $run->approvals()->create([
                'stage' => $action,
                'decision' => 'approved',
                'actor_id' => auth()->id(),
                'notes' => $notes,
                'snapshot_totals' => [
                    'basic_salary_total' => $run->basic_salary_total,
                    'earnings_total' => $run->earnings_total,
                    'gross_total' => $run->gross_total,
                    'deduction_total' => $run->deduction_total,
                    'net_total' => $run->net_total,
                    'employer_contributions_total' => $run->employer_contributions_total,
                    'total_employer_cost' => $run->total_employer_cost,
                    'employee_count' => $run->employee_count,
                ],
                'decided_at' => now(),
            ]);

            $run->forceFill([
                'status' => $next,
            ])->save();

            app(HrmAuditService::class)->record(
                'payroll.'.$action,
                $run,
                ['status' => $expected],
                [
                    'status' => $next,
                    'actor_id' => auth()->id(),
                ]
            );

            return $run->fresh(['approvals', 'items']);
        }, attempts: 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Payroll Finance Account Mapping
    |--------------------------------------------------------------------------
    */

    public function configureAccount(
        string $mappingType,
        int $accountId
    ): HrmPayrollAccountMapping {
        Gate::authorize('Manage:HrmPayrollAccountMapping');

        $expenseMappings = [
            'salary_expense',
            'employer_contribution_expense',
        ];

        $liabilityMappings = [
            'salary_payable',
            'deductions_payable',
            'employer_contribution_payable',
        ];

        if (
            ! in_array($mappingType, $expenseMappings, true)
            && ! in_array($mappingType, $liabilityMappings, true)
        ) {
            throw ValidationException::withMessages([
                'mapping_type' => __('Unsupported payroll Finance mapping type.'),
            ]);
        }

        $expectedType = in_array($mappingType, $expenseMappings, true)
            ? ChartOfAccount::TYPE_EXPENSE
            : ChartOfAccount::TYPE_LIABILITY;

        $account = ChartOfAccount::query()->findOrFail($accountId);

        if (
            ! $account->isPostable()
            || $account->account_type !== $expectedType
        ) {
            throw ValidationException::withMessages([
                'chart_of_account_id' => __('Choose an active postable Finance account of the required account type.'),
            ]);
        }

        $mapping = HrmPayrollAccountMapping::query()->updateOrCreate(
            ['mapping_type' => $mappingType],
            [
                'chart_of_account_id' => $account->id,
                'is_active' => true,
                'configured_by' => auth()->id(),
            ]
        );

        app(HrmAuditService::class)->record(
            'payroll_account_mapping.configured',
            $mapping,
            [],
            [
                'mapping_type' => $mappingType,
                'chart_of_account_id' => $account->id,
            ]
        );

        return $mapping;
    }

    /*
    |--------------------------------------------------------------------------
    | Finance Journal Integration
    |--------------------------------------------------------------------------
    */

    public function createFinanceJournal(
        HrmPayrollRun $run
    ): JournalEntry {
        Gate::authorize('Post:HrmPayrollRun');

        return DB::transaction(function () use ($run): JournalEntry {
            $run = HrmPayrollRun::query()
                ->lockForUpdate()
                ->findOrFail($run->id);

            if ($run->status !== 'approved' || $run->journal_entry_id) {
                throw ValidationException::withMessages([
                    'run' => __('Only an approved payroll run without an existing Finance journal can be sent to Finance.'),
                ]);
            }

            if ($run->net_total < 0 || $run->gross_total < 0) {
                throw ValidationException::withMessages([
                    'run' => __('Payroll totals are invalid.'),
                ]);
            }

            $period = HrmPayrollPeriod::query()->findOrFail(
                $run->payroll_period_id
            );

            if (! $period->fiscal_year_id) {
                throw ValidationException::withMessages([
                    'fiscal_year_id' => __('Assign a Finance fiscal year to the payroll period before creating its journal.'),
                ]);
            }

            $mappings = HrmPayrollAccountMapping::query()
                ->with('chartOfAccount')
                ->where('is_active', true)
                ->get()
                ->keyBy('mapping_type');

            $requiredMappings = [
                'salary_expense' => ChartOfAccount::TYPE_EXPENSE,
                'salary_payable' => ChartOfAccount::TYPE_LIABILITY,
                'deductions_payable' => ChartOfAccount::TYPE_LIABILITY,
            ];

            if ((float) $run->employer_contributions_total > 0) {
                $requiredMappings['employer_contribution_expense'] =
                    ChartOfAccount::TYPE_EXPENSE;

                $requiredMappings['employer_contribution_payable'] =
                    ChartOfAccount::TYPE_LIABILITY;
            }

            foreach ($requiredMappings as $mappingType => $expectedType) {
                $mapping = $mappings->get($mappingType);
                $account = $mapping?->chartOfAccount;

                if (
                    ! $mapping
                    || ! $account
                    || ! $account->isPostable()
                    || $account->account_type !== $expectedType
                ) {
                    throw ValidationException::withMessages([
                        'accounts' => __(
                            'Payroll Finance mapping :mapping must reference an active postable account of the correct account type.',
                            ['mapping' => $mappingType]
                        ),
                    ]);
                }
            }

            $lines = [];

            if ((float) $run->gross_total > 0) {
                $lines[] = [
                    'chart_of_account_id' => $mappings['salary_expense']->chart_of_account_id,
                    'description' => 'Gross employee salaries',
                    'debit' => $run->gross_total,
                    'credit' => 0,
                ];
            }

            if ((float) $run->net_total > 0) {
                $lines[] = [
                    'chart_of_account_id' => $mappings['salary_payable']->chart_of_account_id,
                    'description' => 'Net salaries payable to employees',
                    'debit' => 0,
                    'credit' => $run->net_total,
                ];
            }

            if ((float) $run->deduction_total > 0) {
                $lines[] = [
                    'chart_of_account_id' => $mappings['deductions_payable']->chart_of_account_id,
                    'description' => 'Employee payroll deductions payable',
                    'debit' => 0,
                    'credit' => $run->deduction_total,
                ];
            }

            if ((float) $run->employer_contributions_total > 0) {
                $lines[] = [
                    'chart_of_account_id' => $mappings['employer_contribution_expense']->chart_of_account_id,
                    'description' => 'Employer payroll contribution expense',
                    'debit' => $run->employer_contributions_total,
                    'credit' => 0,
                ];

                $lines[] = [
                    'chart_of_account_id' => $mappings['employer_contribution_payable']->chart_of_account_id,
                    'description' => 'Employer contributions payable',
                    'debit' => 0,
                    'credit' => $run->employer_contributions_total,
                ];
            }

            if (count($lines) < 2) {
                throw ValidationException::withMessages([
                    'run' => __('Payroll does not contain enough journal lines to create a Finance entry.'),
                ]);
            }

            $debitTotal = round(
                collect($lines)->sum(fn ($line) => (float) $line['debit']),
                2
            );

            $creditTotal = round(
                collect($lines)->sum(fn ($line) => (float) $line['credit']),
                2
            );

            if ($debitTotal !== $creditTotal) {
                throw ValidationException::withMessages([
                    'run' => __('Payroll journal is not balanced. Review the payroll totals and account mappings.'),
                ]);
            }

            $journal = app(JournalEntryService::class)->createDraft(
                auth()->user(),
                [
                    'fiscal_year_id' => $period->fiscal_year_id,
                    'entry_date' => $period->ends_on->toDateString(),
                    'description' => 'HRM payroll '.$run->run_number,
                    'reference' => $run->run_number,
                    'source_type' => HrmPayrollRun::class,
                    'source_id' => $run->id,
                    'lines' => $lines,
                ]
            );

            $run->forceFill([
                'journal_entry_id' => $journal->id,
                'status' => 'awaiting_finance_posting',
            ])->save();

            app(HrmAuditService::class)->record(
                'payroll.finance_journal_created',
                $run,
                ['journal_entry_id' => null],
                [
                    'journal_entry_id' => $journal->id,
                    'journal_status' => $journal->status,
                ]
            );

            return $journal;
        }, attempts: 3);
    }

    public function syncFinanceStatus(
        HrmPayrollRun $run
    ): HrmPayrollRun {
        Gate::authorize('View:HrmPayrollRun');

        return DB::transaction(function () use ($run): HrmPayrollRun {
            $run = HrmPayrollRun::query()
                ->with('journalEntry')
                ->lockForUpdate()
                ->findOrFail($run->id);

            if (
                $run->journalEntry?->status === JournalEntry::STATUS_POSTED
                && $run->status === 'awaiting_finance_posting'
            ) {
                $before = [
                    'status' => $run->status,
                    'journal_status' => $run->journalEntry->status,
                ];

                $run->forceFill([
                    'status' => 'posted',
                    'posted_at' => $run->journalEntry->posted_at ?? now(),
                ])->save();

                app(HrmAuditService::class)->record(
                    'payroll.finance_posted',
                    $run,
                    $before,
                    [
                        'status' => 'posted',
                        'journal_entry_id' => $run->journal_entry_id,
                    ]
                );
            }

            return $run->fresh(['journalEntry', 'items']);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Employee Payroll Payments
    |--------------------------------------------------------------------------
    */

    public function createEmployeePayment(
        HrmPayrollItem $item,
        array $data
    ): HrmPayrollPayment {
        Gate::authorize('Process:HrmPayrollPayment');

        return DB::transaction(function () use ($item, $data): HrmPayrollPayment {
            $item = HrmPayrollItem::query()
                ->with('payrollRun')
                ->lockForUpdate()
                ->findOrFail($item->id);

            if ($item->payrollRun?->status !== 'posted') {
                throw ValidationException::withMessages([
                    'payroll_item' => __('Employee payments can only be created after the payroll Finance journal is posted.'),
                ]);
            }

            $method = $data['payment_method'] ?? 'bank_transfer';

            if (! in_array($method, ['cash', 'bank_transfer', 'mobile_money', 'other'], true)) {
                throw ValidationException::withMessages([
                    'payment_method' => __('Unsupported payroll payment method.'),
                ]);
            }

            if (in_array($method, ['bank_transfer', 'mobile_money'], true)
                && empty($data['provider_reference'])
                && empty($data['proof_document_path'])) {
                throw ValidationException::withMessages([
                    'provider_reference' => __('Bank and mobile money payments require a provider reference or proof document.'),
                ]);
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('Payment amount must be greater than zero.'),
                ]);
            }

            $this->refreshPayrollItemPaymentState($item);

            if ($amount > (float) $item->outstanding_amount) {
                throw ValidationException::withMessages([
                    'amount' => __('Payment amount exceeds the employee outstanding salary balance.'),
                ]);
            }

            $idempotencyKey = $data['idempotency_key'] ?? null;

            if ($idempotencyKey) {
                $existing = HrmPayrollPayment::query()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    if ((int) $existing->payroll_item_id !== (int) $item->id
                        || round((float) $existing->amount, 2) !== $amount) {
                        throw ValidationException::withMessages([
                            'idempotency_key' => __('This idempotency key has already been used for a different payment.'),
                        ]);
                    }

                    return $existing;
                }
            }

            $payment = HrmPayrollPayment::query()->create([
                'payroll_item_id' => $item->id,
                'original_payment_id' => $data['original_payment_id'] ?? null,
                'reference_number' => $data['reference_number']
                    ?? 'HRM-PAY-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'idempotency_key' => $idempotencyKey,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'amount' => $amount,
                'payment_method' => $method,
                'status' => 'pending',
                'provider_reference' => $data['provider_reference'] ?? null,
                'account_reference' => $data['account_reference'] ?? null,
                'proof_document_path' => $data['proof_document_path'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            app(HrmAuditService::class)->record(
                'payroll.payment.created',
                $payment,
                [],
                [
                    'payroll_item_id' => $item->id,
                    'amount' => $amount,
                    'status' => 'pending',
                ]
            );

            return $payment;
        }, attempts: 3);
    }

    public function confirmEmployeePayment(
        HrmPayrollPayment $payment
    ): HrmPayrollPayment {
        Gate::authorize('Confirm:HrmPayrollPayment');

        return DB::transaction(function () use ($payment): HrmPayrollPayment {
            $payment = HrmPayrollPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            $item = HrmPayrollItem::query()
                ->lockForUpdate()
                ->findOrFail($payment->payroll_item_id);

            if ($payment->status !== 'pending' && $payment->status !== 'processing') {
                throw ValidationException::withMessages([
                    'payment' => __('Only pending or processing payments can be confirmed.'),
                ]);
            }

            if (in_array($payment->payment_method, ['bank_transfer', 'mobile_money'], true)
                && empty($payment->provider_reference)
                && empty($payment->proof_document_path)) {
                throw ValidationException::withMessages([
                    'payment' => __('A provider reference or proof document is required before confirmation.'),
                ]);
            }

            $confirmedAmount = (float) HrmPayrollPayment::query()
                ->where('payroll_item_id', $item->id)
                ->whereIn('status', ['confirmed', 'reversed'])
                ->whereKeyNot($payment->id)
                ->sum('amount');

            $postedReversals = (float) HrmPayrollPaymentReversal::query()
                ->whereHas('payment', fn ($query) => $query->where('payroll_item_id', $item->id))
                ->where('status', 'posted')
                ->sum('amount');

            $netPaidBeforeConfirmation = max(0, $confirmedAmount - $postedReversals);

            if (round($netPaidBeforeConfirmation + (float) $payment->amount, 2)
                > round((float) $item->net_salary, 2)) {
                throw ValidationException::withMessages([
                    'amount' => __('Confirming this payment would exceed the employee approved net salary.'),
                ]);
            }

            $payment->forceFill([
                'status' => 'confirmed',
                'confirmed_by' => auth()->id(),
                'confirmed_at' => now(),
            ])->save();

            $this->refreshPayrollItemPaymentState($item);

            app(HrmAuditService::class)->record(
                'payroll.payment.confirmed',
                $payment,
                ['status' => 'pending'],
                [
                    'status' => 'confirmed',
                    'confirmed_by' => auth()->id(),
                    'payroll_item_id' => $item->id,
                ]
            );

            return $payment->fresh();
        }, attempts: 3);
    }

    public function failEmployeePayment(
        HrmPayrollPayment $payment,
        string $reason
    ): HrmPayrollPayment {
        Gate::authorize('Process:HrmPayrollPayment');

        return DB::transaction(function () use ($payment, $reason): HrmPayrollPayment {
            $payment = HrmPayrollPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if (! in_array($payment->status, ['pending', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'payment' => __('Only pending or processing payments can be marked as failed.'),
                ]);
            }

            if (trim($reason) === '') {
                throw ValidationException::withMessages([
                    'failure_reason' => __('A failure reason is required.'),
                ]);
            }

            $payment->forceFill([
                'status' => 'failed',
                'failure_reason' => $reason,
            ])->save();

            app(HrmAuditService::class)->record(
                'payroll.payment.failed',
                $payment,
                ['status' => 'pending'],
                ['status' => 'failed', 'failure_reason' => $reason]
            );

            return $payment->fresh();
        }, attempts: 3);
    }

    public function requestPaymentReversal(
        HrmPayrollPayment $payment,
        array $data
    ): HrmPayrollPaymentReversal {
        Gate::authorize('Reverse:HrmPayrollPayment');

        return DB::transaction(function () use ($payment, $data): HrmPayrollPaymentReversal {
            $payment = HrmPayrollPayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($payment->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'payment' => __('Only confirmed payments can be reversed.'),
                ]);
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);
            $reason = trim((string) ($data['reason'] ?? ''));

            $alreadyReversed = (float) HrmPayrollPaymentReversal::query()
                ->where('payroll_payment_id', $payment->id)
                ->where('status', 'posted')
                ->sum('amount');

            $pendingReversals = (float) HrmPayrollPaymentReversal::query()
                ->where('payroll_payment_id', $payment->id)
                ->whereIn('status', ['pending', 'approved'])
                ->sum('amount');

            $available = round(
                (float) $payment->amount - $alreadyReversed - $pendingReversals,
                2
            );

            if ($amount <= 0 || $amount > $available) {
                throw ValidationException::withMessages([
                    'amount' => __('Reversal amount must be positive and cannot exceed the unreversed payment amount.'),
                ]);
            }

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => __('A reason is required for a payment reversal.'),
                ]);
            }

            $reversal = HrmPayrollPaymentReversal::query()->create([
                'payroll_payment_id' => $payment->id,
                'reversal_reference' => $data['reversal_reference']
                    ?? 'HRM-REV-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'amount' => $amount,
                'reason' => $reason,
                'proof_document_path' => $data['proof_document_path'] ?? null,
                'status' => 'pending',
                'requested_by' => auth()->id(),
            ]);

            app(HrmAuditService::class)->record(
                'payroll.payment_reversal.requested',
                $reversal,
                [],
                [
                    'payment_id' => $payment->id,
                    'amount' => $amount,
                    'status' => 'pending',
                ]
            );

            return $reversal;
        }, attempts: 3);
    }

    public function approvePaymentReversal(
        HrmPayrollPaymentReversal $reversal,
        JournalEntry $postedJournal
    ): HrmPayrollPaymentReversal {
        Gate::authorize('Reverse:HrmPayrollPayment');

        return DB::transaction(function () use ($reversal, $postedJournal): HrmPayrollPaymentReversal {
            $reversal = HrmPayrollPaymentReversal::query()
                ->lockForUpdate()
                ->findOrFail($reversal->id);

            $payment = HrmPayrollPayment::query()
                ->lockForUpdate()
                ->findOrFail($reversal->payroll_payment_id);

            if ($reversal->status !== 'pending') {
                throw ValidationException::withMessages([
                    'reversal' => __('Only pending payment reversals can be approved.'),
                ]);
            }

            if ($reversal->requested_by === auth()->id()) {
                throw ValidationException::withMessages([
                    'reversal' => __('The reversal requester cannot approve the same reversal.'),
                ]);
            }

            $journal = JournalEntry::query()->findOrFail($postedJournal->id);

            if ($journal->status !== JournalEntry::STATUS_POSTED) {
                throw ValidationException::withMessages([
                    'journal_entry' => __('A payment reversal can only be finalized after its Finance reversal journal is posted.'),
                ]);
            }

            $postedTotal = (float) HrmPayrollPaymentReversal::query()
                ->where('payroll_payment_id', $payment->id)
                ->where('status', 'posted')
                ->sum('amount');

            if (round($postedTotal + (float) $reversal->amount, 2) > (float) $payment->amount) {
                throw ValidationException::withMessages([
                    'reversal' => __('Total posted reversals cannot exceed the original payment amount.'),
                ]);
            }

            $reversal->forceFill([
                'status' => 'posted',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'journal_entry_id' => $journal->id,
            ])->save();

            $newPostedTotal = (float) HrmPayrollPaymentReversal::query()
                ->where('payroll_payment_id', $payment->id)
                ->where('status', 'posted')
                ->sum('amount');

            if (round($newPostedTotal, 2) >= round((float) $payment->amount, 2)) {
                $payment->forceFill(['status' => 'reversed'])->save();
            }

            $item = HrmPayrollItem::query()
                ->lockForUpdate()
                ->findOrFail($payment->payroll_item_id);

            $this->refreshPayrollItemPaymentState($item);

            app(HrmAuditService::class)->record(
                'payroll.payment_reversal.posted',
                $reversal,
                ['status' => 'pending'],
                [
                    'status' => 'posted',
                    'journal_entry_id' => $journal->id,
                    'approved_by' => auth()->id(),
                ]
            );

            return $reversal->fresh();
        }, attempts: 3);
    }

    private function refreshPayrollItemPaymentState(
        HrmPayrollItem $item
    ): void {
        $confirmed = (float) HrmPayrollPayment::query()
            ->where('payroll_item_id', $item->id)
            ->whereIn('status', ['confirmed', 'reversed'])
            ->sum('amount');

        $reversed = (float) HrmPayrollPaymentReversal::query()
            ->whereHas('payment', fn ($query) => $query->where('payroll_item_id', $item->id))
            ->where('status', 'posted')
            ->sum('amount');

        $paid = round(max(0, $confirmed - $reversed), 2);
        $net = round((float) $item->net_salary, 2);
        $outstanding = round(max(0, $net - $paid), 2);

        $hasPending = HrmPayrollPayment::query()
            ->where('payroll_item_id', $item->id)
            ->whereIn('status', ['pending', 'processing'])
            ->exists();

        $hasFailed = HrmPayrollPayment::query()
            ->where('payroll_item_id', $item->id)
            ->where('status', 'failed')
            ->exists();

        $status = match (true) {
            $paid >= $net && $net > 0 => 'paid',
            $paid > 0 => 'partially_paid',
            $hasPending => 'pending',
            $hasFailed => 'failed',
            default => 'not_yet_paid',
        };

        $item->forceFill([
            'paid_amount' => $paid,
            'outstanding_amount' => $outstanding,
            'payment_status' => $status,
        ])->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Payroll Reconciliation
    |--------------------------------------------------------------------------
    */

    public function reconcilePayrollRun(
        HrmPayrollRun $run,
        ?string $reason = null
    ): HrmPayrollReconciliation {
        Gate::authorize('Reconcile:HrmPayrollRun');

        return DB::transaction(function () use ($run, $reason): HrmPayrollReconciliation {
            $run = HrmPayrollRun::query()
                ->with(['journalEntry', 'items'])
                ->lockForUpdate()
                ->findOrFail($run->id);

            if (! in_array($run->status, ['posted', 'closed'], true)) {
                throw ValidationException::withMessages([
                    'run' => __('Only Finance-posted or closed payroll runs can be reconciled.'),
                ]);
            }

            $items = $run->items;
            $approvedAmount = round((float) $run->net_total, 2);

            $paymentAmount = round((float) $items->sum(
                fn ($item) => (float) $item->paid_amount
            ), 2);

            $outstanding = round((float) $items->sum(
                fn ($item) => (float) $item->outstanding_amount
            ), 2);

            $journalAmount = 0.0;

            if ($run->journalEntry) {
                $journalAmount = round(
                    (float) $run->journalEntry->lines()
                        ->where('credit', '>', 0)
                        ->sum('credit'),
                    2
                );
            }

            $status = match (true) {
                ! $run->journalEntry || $run->journalEntry->status !== JournalEntry::STATUS_POSTED
                    => 'mismatch',
                $paymentAmount <= 0 => 'pending',
                $paymentAmount < $approvedAmount => 'partially_matched',
                $paymentAmount >= $approvedAmount && $outstanding < 0.01
                    && abs($journalAmount - ((float) $run->gross_total + (float) $run->employer_contributions_total)) < 0.01
                    => 'matched',
                default => 'mismatch',
            };

            $reconciliation = HrmPayrollReconciliation::query()
                ->firstOrNew(['payroll_run_id' => $run->id]);

            $reconciliation->fill([
                'journal_entry_id' => $run->journal_entry_id,
                'approved_payroll_amount' => $approvedAmount,
                'journal_amount' => $journalAmount,
                'payment_amount' => $paymentAmount,
                'outstanding_amount' => $outstanding,
                'status' => $status,
                'reason' => $reason,
                'responsible_user_id' => auth()->id(),
                'snapshot' => [
                    'run_number' => $run->run_number,
                    'gross_total' => (float) $run->gross_total,
                    'net_total' => (float) $run->net_total,
                    'employer_contributions_total' => (float) $run->employer_contributions_total,
                    'journal_status' => $run->journalEntry?->status,
                    'payment_amount' => $paymentAmount,
                    'outstanding_amount' => $outstanding,
                    'reconciled_by' => auth()->id(),
                    'reconciled_at' => now()->toISOString(),
                ],
            ])->save();

            $reconciliation->items()->delete();

            $reconciliation->items()->createMany([
                [
                    'source_type' => 'payroll_run',
                    'source_id' => $run->id,
                    'reference_number' => $run->run_number,
                    'expected_amount' => $approvedAmount,
                    'actual_amount' => $paymentAmount,
                    'difference_amount' => round($approvedAmount - $paymentAmount, 2),
                    'status' => $paymentAmount >= $approvedAmount ? 'matched' : 'pending',
                    'notes' => 'Approved net payroll compared with confirmed employee payments.',
                ],
                [
                    'source_type' => 'journal_entry',
                    'source_id' => $run->journal_entry_id,
                    'reference_number' => $run->run_number,
                    'expected_amount' => round(
                        (float) $run->gross_total + (float) $run->employer_contributions_total,
                        2
                    ),
                    'actual_amount' => $journalAmount,
                    'difference_amount' => round(
                        (float) $run->gross_total
                        + (float) $run->employer_contributions_total
                        - $journalAmount,
                        2
                    ),
                    'status' => abs(
                        $journalAmount
                        - ((float) $run->gross_total + (float) $run->employer_contributions_total)
                    ) < 0.01 ? 'matched' : 'mismatch',
                    'notes' => 'Payroll expense debit side compared with the posted Finance journal.',
                ],
            ]);

            app(HrmAuditService::class)->record(
                'payroll.reconciled',
                $reconciliation,
                [],
                [
                    'payroll_run_id' => $run->id,
                    'status' => $status,
                    'payment_amount' => $paymentAmount,
                    'outstanding_amount' => $outstanding,
                ]
            );

            return $reconciliation->fresh(['items', 'journalEntry']);
        }, attempts: 3);
    }

}
