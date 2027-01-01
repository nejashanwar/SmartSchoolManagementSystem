<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmLeaveType extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_leave_types';

    protected $fillable = ['code', 'name', 'description', 'is_paid', 'requires_document', 'exclude_weekends', 'exclude_holidays', 'annual_entitlement_days', 'accrual_days_per_month', 'carryover_limit_days', 'minimum_notice_days', 'maximum_consecutive_days', 'is_active'];

    protected function casts(): array
    {
        return ['is_paid' => 'boolean', 'requires_document' => 'boolean', 'exclude_weekends' => 'boolean', 'exclude_holidays' => 'boolean', 'is_active' => 'boolean', 'annual_entitlement_days' => 'decimal:2', 'accrual_days_per_month' => 'decimal:2', 'carryover_limit_days' => 'decimal:2'];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(HrmLeaveRequest::class, 'leave_type_id');
    }

    public function balances(): HasMany
    {
        return $this->hasMany(HrmLeaveBalance::class, 'leave_type_id');
    }
}
