<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmEmployee extends Model
{
    protected $table = 'hr_employees';

    protected $fillable = [
        'employee_number',
        'user_id',
        'teacher_profile_id',
        'department_id',
        'position_id',
        'supervisor_id',
        'first_name',
        'middle_name',
        'last_name',
        'gender',
        'date_of_birth',
        'phone',
        'email',
        'address',
        'employee_category',
        'employment_type',
        'employment_status',
        'joined_on',
        'separated_on',
        'work_location',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'joined_on' => 'date',
            'separated_on' => 'date',
        ];
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => collect([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])->filter()->implode(' '));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teacherProfile(): BelongsTo
    {
        return $this->belongsTo(TeacherProfile::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(HrmDepartment::class, 'department_id');
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(HrmPosition::class, 'position_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(self::class, 'supervisor_id');
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(HrmEmployeeEmergencyContact::class, 'employee_id');
    }

    public function qualifications(): HasMany
    {
        return $this->hasMany(HrmEmployeeQualification::class, 'employee_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(HrmEmployeeDocument::class, 'employee_id');
    }

    public function staffAttendanceRecords(): HasMany
    {
        return $this->hasMany(HrmStaffAttendanceRecord::class, 'employee_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(HrmLeaveRequest::class, 'employee_id');
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(HrmLeaveBalance::class, 'employee_id');
    }

    public function performanceReviews(): HasMany
    {
        return $this->hasMany(HrmPerformanceReview::class, 'employee_id');
    }

    public function trainingRecords(): HasMany
    {
        return $this->hasMany(HrmEmployeeTraining::class, 'employee_id');
    }

    public function developmentPlans(): HasMany
    {
        return $this->hasMany(HrmDevelopmentPlan::class, 'employee_id');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(HrmPromotion::class, 'employee_id');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(HrmTransfer::class, 'employee_id');
    }

    public function disciplinaryCases(): HasMany
    {
        return $this->hasMany(HrmDisciplinaryCase::class, 'employee_id');
    }

    public function separations(): HasMany
    {
        return $this->hasMany(HrmSeparation::class, 'employee_id');
    }
}
