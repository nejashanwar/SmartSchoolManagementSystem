<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFeeCredit extends Model
{
    protected $fillable = [
        'student_id',
        'source_payment_id',
        'amount',
        'remaining_amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function sourcePayment(): BelongsTo
    {
        return $this->belongsTo(FeePayment::class, 'source_payment_id');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(StudentFeeCreditUsage::class);
    }
}
