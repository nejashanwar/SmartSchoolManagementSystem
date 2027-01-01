<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmPayrollItem extends Model
{
    protected $table = 'hr_payroll_items';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'employee_snapshot' => 'array',
            'salary_structure_snapshot' => 'array',
            'basic_salary' => 'decimal:2',
            'total_earnings' => 'decimal:2',
            'gross_salary' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'employee_pension_amount' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'employer_contributions' => 'decimal:2',
            'total_employer_cost' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'calculation_breakdown' => 'array',
            'formula_version' => 'integer',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmDepartment::class, 'department_id');
    }

    public function employeeSalaryStructure(): BelongsTo
    {
        return $this->belongsTo(HrmEmployeeSalaryStructure::class, 'employee_salary_structure_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(HrmPayrollItemComponent::class, 'payroll_item_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(HrmPayrollPayment::class, 'payroll_item_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(HrmPayrollAdjustment::class, 'payroll_item_id');
    }
}
