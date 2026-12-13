<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceReceipt extends Model
{
    protected $fillable = [
        'receipt_number', 'finance_payment_id', 'receipt_date',
        'received_from', 'notes', 'issued_by',
    ];

    protected function casts(): array
    {
        return ['receipt_date' => 'date'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(FinancePayment::class, 'finance_payment_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
