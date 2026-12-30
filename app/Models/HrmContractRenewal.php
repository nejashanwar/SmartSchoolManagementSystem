<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmContractRenewal extends Model
{
    protected $table = 'hr_contract_renewals';

    protected $fillable = [
        'renewal_number', 'contract_id', 'replacement_contract_id', 'proposed_starts_on',
        'proposed_ends_on', 'contract_type', 'salary_terms', 'working_hours_per_week',
        'benefits', 'probation_period_days', 'reason', 'status', 'created_by',
        'decided_by', 'decided_at', 'decision_notes',
    ];

    protected function casts(): array
    {
        return [
            'proposed_starts_on' => 'date', 'proposed_ends_on' => 'date', 'decided_at' => 'datetime',
            'salary_terms' => 'encrypted:array',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(HrmContract::class, 'contract_id');
    }

    public function replacementContract(): BelongsTo
    {
        return $this->belongsTo(HrmContract::class, 'replacement_contract_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
