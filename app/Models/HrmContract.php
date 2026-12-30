<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmContract extends Model
{
    protected $table = 'hr_contracts';

    protected $fillable = [
        'contract_number', 'employee_id', 'contract_type', 'starts_on', 'ends_on',
        'salary_terms', 'working_hours_per_week', 'benefits', 'probation_period_days',
        'attachment_path', 'status', 'notes', 'created_by', 'approved_by', 'approved_at',
        'previous_contract_id',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date', 'ends_on' => 'date', 'approved_at' => 'datetime',
            'salary_terms' => 'encrypted:array',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function previousContract(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_contract_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(HrmContractRenewal::class, 'contract_id');
    }
}
