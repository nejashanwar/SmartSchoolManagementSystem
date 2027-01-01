<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HrmPayrollRun extends Model
{
    protected $table = 'hr_payroll_runs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'employee_count' => 'integer',
            'basic_salary_total' => 'decimal:2',
            'earnings_total' => 'decimal:2',
            'gross_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'pension_employee_total' => 'decimal:2',
            'other_deductions_total' => 'decimal:2',
            'deduction_total' => 'decimal:2',
            'net_total' => 'decimal:2',
            'employer_contributions_total' => 'decimal:2',
            'total_employer_cost' => 'decimal:2',
            'calculation_summary' => 'array',
            'calculation_version' => 'integer',
            'calculated_at' => 'datetime',
            'posted_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollPeriod::class, 'payroll_period_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(HrmPayrollItem::class, 'payroll_run_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(HrmPayrollApproval::class, 'payroll_run_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(HrmPayrollAdjustment::class, 'payroll_run_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function reconciliation(): HasOne
    {
        return $this->hasOne(HrmPayrollReconciliation::class, 'payroll_run_id');
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'calculated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
