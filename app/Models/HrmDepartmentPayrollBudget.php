<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmDepartmentPayrollBudget extends Model
{
    protected $table = 'hr_department_payroll_budgets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'allocated_amount' => 'decimal:2',
            'reserved_amount' => 'decimal:2',
            'actual_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollBudget::class, 'payroll_budget_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmDepartment::class, 'department_id');
    }

    public function salaryAllocations(): HasMany
    {
        return $this->hasMany(HrmEmployeeSalaryAllocation::class, 'department_id', 'department_id');
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(HrmPayrollBudgetTransfer::class, 'from_department_budget_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(HrmPayrollBudgetTransfer::class, 'to_department_budget_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
