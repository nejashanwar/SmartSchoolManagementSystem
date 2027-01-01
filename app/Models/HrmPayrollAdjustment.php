<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmPayrollAdjustment extends Model
{
    protected $table = 'hr_payroll_adjustments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollRun::class, 'payroll_run_id');
    }

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollItem::class, 'payroll_item_id');
    }

    public function applyToPeriod(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollPeriod::class, 'apply_to_period_id');
    }

    public function appliedToPayrollItem(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollItem::class, 'applied_to_payroll_item_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function hrReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_reviewed_by');
    }

    public function financeReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
