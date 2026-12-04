<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFeeInvoice extends Model
{
    protected $fillable = [
        'student_id',
        'academic_year_id',
        'grade_id',
        'grade_monthly_fee_id',
        'registration_fee_amount',
        'billing_month',
        'fee_amount',
        'credit_applied',
        'payable_amount',
        'status',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'billing_month' => 'date',
            'due_date' => 'date',
            'registration_fee_amount' => 'decimal:2',
            'fee_amount' => 'decimal:2',
            'credit_applied' => 'decimal:2',
            'payable_amount' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function gradeMonthlyFee(): BelongsTo
    {
        return $this->belongsTo(GradeMonthlyFee::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function creditUsages(): HasMany
    {
        return $this->hasMany(StudentFeeCreditUsage::class);
    }
}
