<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmPayrollReconciliation extends Model
{
    protected $table = 'hr_payroll_reconciliations';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['approved_payroll_amount' => 'decimal:2', 'journal_amount' => 'decimal:2', 'payment_amount' => 'decimal:2', 'outstanding_amount' => 'decimal:2', 'resolved_at' => 'datetime', 'snapshot' => 'array'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollRun::class, 'payroll_run_id');
    }
}
