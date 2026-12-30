<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmDepartmentPayrollBudget extends Model
{
    protected $table = 'hr_department_payroll_budgets';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['allocated_amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmDepartment::class, 'department_id');
    }

    public function payrollBudget(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollBudget::class, 'payroll_budget_id');
    }
}
