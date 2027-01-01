<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmPayrollReconciliation extends Model
{
    protected $table = 'hr_payroll_reconciliations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'approved_payroll_amount' => 'decimal:2',
            'journal_amount' => 'decimal:2',
            'payment_amount' => 'decimal:2',
            'outstanding_amount' => 'decimal:2',
            'resolved_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollRun::class, 'payroll_run_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'journal_entry_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(HrmPayrollReconciliationItem::class, 'reconciliation_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
