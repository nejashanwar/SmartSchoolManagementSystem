<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedCode;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrmStaffAttendanceSession extends Model
{
    use HasGeneratedCode;

    protected $table = 'hr_staff_attendance_sessions';

    protected $fillable = ['session_number', 'name', 'shift_code', 'attendance_date', 'starts_at', 'ends_at', 'status', 'created_by', 'submitted_by', 'submitted_at', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['attendance_date' => 'date', 'submitted_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function records(): HasMany
    {
        return $this->hasMany(HrmStaffAttendanceRecord::class, 'session_id');
    }
}
