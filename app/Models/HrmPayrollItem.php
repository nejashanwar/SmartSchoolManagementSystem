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
        return ['employee_snapshot' => 'array', 'salary_structure_snapshot' => 'array', 'calculation_breakdown' => 'array', 'basic_salary' => 'decimal:2', 'gross_salary' => 'decimal:2', 'total_deductions' => 'decimal:2', 'employer_cost' => 'decimal:2', 'net_salary' => 'decimal:2'];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(HrmPayrollPayment::class, 'payroll_item_id');
    }

    public function components(): HasMany
    {
        return $this->hasMany(HrmPayrollItemComponent::class, 'payroll_item_id');
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }
}
