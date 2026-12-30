<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmLeaveBalance extends Model
{
    protected $table = 'hr_leave_balances';

    protected $fillable = ['employee_id', 'leave_type_id', 'period_year', 'opening_balance', 'earned_days', 'used_days', 'pending_days'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'earned_days' => 'decimal:2', 'used_days' => 'decimal:2', 'pending_days' => 'decimal:2'];
    }

    protected function remainingDays(): Attribute
    {
        return Attribute::get(fn (): string => number_format((float) $this->opening_balance + (float) $this->earned_days - (float) $this->used_days - (float) $this->pending_days, 2, '.', ''));
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(HrmLeaveType::class, 'leave_type_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(HrmLeaveTransaction::class, 'balance_id');
    }
}
