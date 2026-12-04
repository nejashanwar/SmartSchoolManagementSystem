<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAcademicEnrollment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_AWAITING_PAYMENT = 'awaiting_payment';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    public const OUTCOME_PASSED = 'passed';
    public const OUTCOME_FAILED = 'failed';

    protected $fillable = [
        'student_id',
        'academic_year_id',
        'grade_id',
        'section_id',
        'status',
        'requested_at',
        'reviewed_at',
        'completed_at',
        'reviewed_by',
        'notes',
        'annual_result_id',
        'annual_result_percentage',
        'annual_result_status',
        'next_grade_id',
        'outcome_processed_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'annual_result_percentage' => 'decimal:2',
            'outcome_processed_at' => 'datetime',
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

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function annualResult(): BelongsTo
    {
        return $this->belongsTo(Result::class, 'annual_result_id');
    }

    public function nextGrade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'next_grade_id');
    }
}
