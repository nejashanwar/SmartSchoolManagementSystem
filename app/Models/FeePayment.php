<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeePayment extends Model
{
    protected $fillable = [
        'student_fee_invoice_id',
        'receipt_number',
        'amount',
        'payment_method',
        'transaction_reference',
        'paid_at',
        'received_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(StudentFeeInvoice::class, 'student_fee_invoice_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudentFeePaymentAllocation::class, 'fee_payment_id');
    }

    public function generatedCredit(): \Illuminate\Database\Eloquent\Relations\HasOne
    {

        return $this->hasOne(StudentFeeCredit::class, 'source_payment_id');
        
    }
}
