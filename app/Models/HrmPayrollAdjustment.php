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
        return ['amount' => 'decimal:2', 'reviewed_at' => 'datetime'];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollRun::class, 'payroll_run_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollItem::class, 'payroll_item_id');
    }
}
