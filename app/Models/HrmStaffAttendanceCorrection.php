<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HrmStaffAttendanceCorrection extends Model
{
    protected $table = 'hr_staff_attendance_corrections';

    protected $fillable = ['attendance_record_id', 'original_values', 'proposed_values', 'reason', 'status', 'requested_by', 'reviewed_by', 'reviewed_at', 'decision_notes'];

    protected function casts(): array
    {
        return ['original_values' => 'array', 'proposed_values' => 'array', 'reviewed_at' => 'datetime'];
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(HrmStaffAttendanceRecord::class, 'attendance_record_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
