<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmPayrollBudget extends Model
{
    protected $table = 'hr_payroll_budgets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['total_budget' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function departmentBudgets(): HasMany
    {
        return $this->hasMany(HrmDepartmentPayrollBudget::class, 'payroll_budget_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollPeriod::class, 'payroll_period_id');
    }
}
