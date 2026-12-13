<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    protected $fillable = [
        'loan_number', 'lender_name', 'agreement_reference',
        'principal_amount', 'interest_type', 'interest_rate',
        'interest_method', 'agreement_date', 'first_repayment_date',
        'maturity_date', 'liability_account_id', 'status', 'terms',
        'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'principal_amount' => 'decimal:2',
            'interest_rate' => 'decimal:4',
            'agreement_date' => 'date',
            'first_repayment_date' => 'date',
            'maturity_date' => 'date',
        ];
    }

    public function liabilityAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'liability_account_id');
    }

    public function disbursements(): HasMany
    {
        return $this->hasMany(LoanDisbursement::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(LoanRepayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTotalDisbursedAttribute(): string
    {
        return number_format(
            (float) $this->disbursements()
                ->where('status', 'confirmed')
                ->sum('amount'),
            2,
            '.',
            '',
        );
    }

    public function getOutstandingPrincipalAttribute(): string
    {
        $disbursed = (float) $this->disbursements()
            ->where('status', 'confirmed')
            ->sum('amount');

        $repaid = (float) $this->repayments()
            ->where('status', 'confirmed')
            ->sum('principal_amount');

        return number_format(max(0, $disbursed - $repaid), 2, '.', '');
    }
}
