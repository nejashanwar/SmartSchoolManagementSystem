<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HrmPayrollBudget extends Model
{
    protected $table = 'hr_payroll_budgets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'total_budget' => 'decimal:2',
            'reserved_amount' => 'decimal:2',
            'allocated_amount' => 'decimal:2',
            'actual_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollPeriod::class, 'payroll_period_id');
    }

    public function departmentBudgets(): HasMany
    {
        return $this->hasMany(HrmDepartmentPayrollBudget::class, 'payroll_budget_id');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(HrmPayrollBudgetTransfer::class, 'payroll_budget_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
