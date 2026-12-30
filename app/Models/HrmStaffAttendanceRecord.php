<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmStaffAttendanceRecord extends Model
{
    protected $table = 'hr_staff_attendance_records';

    protected $fillable = ['session_id', 'employee_id', 'attendance_date', 'status', 'check_in_at', 'check_out_at', 'notes', 'recorded_by', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date', 'check_in_at' => 'datetime', 'check_out_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(HrmStaffAttendanceSession::class, 'session_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrmEmployee::class, 'employee_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(HrmStaffAttendanceCorrection::class, 'attendance_record_id');
    }
}
