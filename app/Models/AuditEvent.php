<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditEvent extends Model
{
    protected $fillable = [
        'causer_id',
        'event',
        'module',
        'status',
        'ip_address',
        'user_agent',
        'subject_type',
        'subject_id',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public static function record(
        string $event,
        ?Model $subject = null,
        array $properties = [],
        string $status = 'success',
        ?Model $causer = null,
    ): self {
        $request = app()->runningInConsole() ? null : request();

        return static::query()->create([
            'causer_id' => $causer?->getKey() ?? Auth::id(),
            'event' => $event,
            'module' => static::resolveModule($event),
            'status' => $status,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties,
        ]);
    }

    public static function resolveModule(string $event): string
    {
        $event = strtolower($event);

        return match (true) {
            str_starts_with($event, 'hrm.') => 'Human Resource Management',
            str_starts_with($event, 'auth.') => 'Authentication',
            str_starts_with($event, 'admission.') => 'Admissions',
            str_starts_with($event, 'finance.') => 'Finance Management',
            str_starts_with($event, 'procurement.') => 'Procurement',
            str_starts_with($event, 'assets.'),
            str_starts_with($event, 'stock.'),
            str_starts_with($event, 'distribution.'),
            str_starts_with($event, 'stock_return.') => 'Resource Management',

            str_starts_with($event, 'resource.'),
            str_starts_with($event, 'student_fee_'),
            str_starts_with($event, 'fee_'),
            str_starts_with($event, 'payment.'),
            str_starts_with($event, 'invoice.'),
            str_starts_with($event, 'grade_monthly_fee.'),
            str_starts_with($event, 'grade_registration_fee.') => 'Fees',

            str_starts_with($event, 'student.') => 'Students',
            str_starts_with($event, 'parent.') => 'Parents',
            str_starts_with($event, 'teacher.') => 'Teachers',

            str_starts_with($event, 'exam.'),
            str_starts_with($event, 'exam_'),
            str_starts_with($event, 'exam_type.'),
            str_starts_with($event, 'result.'),
            str_starts_with($event, 'results.') => 'Examinations',

            str_starts_with($event, 'attendance.') => 'Attendance',
            str_starts_with($event, 'timetable.') => 'Timetable',
            str_starts_with($event, 'academic_year.') => 'Academic Years',

            str_starts_with($event, 'grade_scale.'),
            str_starts_with($event, 'grade.'),
            str_starts_with($event, 'section.'),
            str_starts_with($event, 'subject.'),
            str_starts_with($event, 'term.') => 'Academics',

            str_starts_with($event, 'user.'),
            str_starts_with($event, 'role.'),
            str_starts_with($event, 'permission.') => 'Users & Access',

            str_starts_with($event, 'school.'),
            str_starts_with($event, 'school_profile.') => 'School Settings',

            default => ucfirst(str_replace('_', ' ', explode('.', $event)[0])),
        };
    }

    public function causer()
    {
        return $this->belongsTo(User::class, 'causer_id');
    }
}
