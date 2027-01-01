<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HrmPayrollPeriod extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_payroll_periods';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'payment_due_on' => 'date',
            'fixed_proration_divisor' => 'decimal:2',
            'proration_config' => 'array',
            'closed_at' => 'datetime',
        ];
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class, 'fiscal_year_id');
    }

    public function budget(): HasOne
    {
        return $this->hasOne(HrmPayrollBudget::class, 'payroll_period_id');
    }

    public function run(): HasOne
    {
        return $this->hasOne(HrmPayrollRun::class, 'payroll_period_id');
    }

    public function salaryAllocations(): HasMany
    {
        return $this->hasMany(HrmEmployeeSalaryAllocation::class, 'payroll_period_id');
    }

    public function inputs(): HasMany
    {
        return $this->hasMany(HrmPayrollInput::class, 'payroll_period_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(HrmPayrollAdjustment::class, 'apply_to_period_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
