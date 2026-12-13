<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grant extends Model
{
    protected $fillable = [
        'grant_number', 'grantor_name', 'title', 'grant_type', 'conditions',
        'approved_amount', 'received_amount', 'recognized_amount',
        'agreement_date', 'start_date', 'end_date', 'cash_account_id',
        'income_account_id', 'deferred_account_id', 'cost_center_id',
        'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'approved_amount' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'recognized_amount' => 'decimal:2',
            'agreement_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(GrantTransaction::class);
    }

    public function cashAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'cash_account_id');
    }

    public function incomeAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'income_account_id');
    }

    public function deferredAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'deferred_account_id');
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
