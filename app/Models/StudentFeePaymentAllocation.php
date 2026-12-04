<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFeePaymentAllocation extends Model
{
    public const COMPONENT_REGISTRATION = 'registration';
    public const COMPONENT_MONTHLY = 'monthly';

    protected $fillable = [
        'fee_payment_id',
        'component',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class, 'fee_payment_id');
    }
}
