<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmLeaveTransaction extends Model
{
    protected $table = 'hr_leave_transactions';

    protected $fillable = ['balance_id', 'employee_id', 'leave_type_id', 'leave_request_id', 'transaction_type', 'amount_days', 'reference_key', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['amount_days' => 'decimal:2'];
    }

    public function balance(): BelongsTo
    {
        return $this->belongsTo(HrmLeaveBalance::class, 'balance_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(HrmLeaveType::class, 'leave_type_id');
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(HrmLeaveRequest::class, 'leave_request_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
