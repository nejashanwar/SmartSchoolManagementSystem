<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmPayrollRun extends Model
{
    protected $table = 'hr_payroll_runs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['gross_total' => 'decimal:2', 'deduction_total' => 'decimal:2', 'employer_cost_total' => 'decimal:2', 'net_total' => 'decimal:2', 'calculation_summary' => 'array', 'calculated_at' => 'datetime', 'posted_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(HrmPayrollItem::class, 'payroll_run_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(HrmPayrollApproval::class, 'payroll_run_id');
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollPeriod::class, 'payroll_period_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }
}
