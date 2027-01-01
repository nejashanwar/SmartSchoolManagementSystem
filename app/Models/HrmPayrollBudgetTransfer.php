<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmPayrollBudgetTransfer extends Model
{
    protected $table = 'hr_payroll_budget_transfers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(HrmPayrollBudget::class, 'payroll_budget_id');
    }

    public function sourceDepartmentBudget(): BelongsTo
    {
        return $this->belongsTo(HrmDepartmentPayrollBudget::class, 'from_department_budget_id');
    }

    public function destinationDepartmentBudget(): BelongsTo
    {
        return $this->belongsTo(HrmDepartmentPayrollBudget::class, 'to_department_budget_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
