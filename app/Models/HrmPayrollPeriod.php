<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HrmPayrollPeriod extends Model
{
    protected $table = 'hr_payroll_periods';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'payment_due_on' => 'date', 'fixed_proration_divisor' => 'decimal:2'];
    }

    public function budget(): HasOne
    {
        return $this->hasOne(HrmPayrollBudget::class, 'payroll_period_id');
    }

    public function run(): HasOne
    {
        return $this->hasOne(HrmPayrollRun::class, 'payroll_period_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
