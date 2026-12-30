<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmEmployeeSalaryAllocation extends Model
{
    protected $table = 'hr_employee_salary_allocations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['basic_salary' => 'decimal:2', 'estimated_earnings' => 'decimal:2', 'estimated_deductions' => 'decimal:2', 'estimated_employer_cost' => 'decimal:2', 'estimated_net_salary' => 'decimal:2', 'budget_cost_amount' => 'decimal:2', 'reviewed_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function salaryStructure(): BelongsTo
    {
        return $this->belongsTo(HrmSalaryStructure::class, 'salary_structure_id');
    }
}
