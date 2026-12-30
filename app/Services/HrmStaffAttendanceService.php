<?php

namespace App\Services;

use App\Models\HrmEmployee;
use App\Models\HrmLeaveRequest;
use App\Models\HrmStaffAttendanceCorrection;
use App\Models\HrmStaffAttendanceRecord;
use App\Models\HrmStaffAttendanceSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmStaffAttendanceService
{
    private const STATUSES = ['present', 'absent', 'late', 'half_day', 'excused', 'on_leave'];

    public function createSession(array $data): HrmStaffAttendanceSession
    {
        Gate::authorize('create', HrmStaffAttendanceSession::class);
        if ($data['attendance_date'] > today()->toDateString()) {
            throw ValidationException::withMessages(['attendance_date' => __('Staff attendance cannot be recorded for a future date.')]);
        }
        $session = new HrmStaffAttendanceSession;
        $session->fill($data);
        $session->session_number = app(CodeGenerator::class)->generate($session, 'session_number', 'STA', 6);
        $session->status = 'open';
        $session->created_by = auth()->id();
        $session->save();
        app(HrmAuditService::class)->record('staff_attendance.session_created', $session, [], [
            'attendance_date' => $session->attendance_date->toDateString(), 'shift_code' => $session->shift_code,
            'name' => $session->name,
        ]);

        return $session;
    }

    public function record(HrmStaffAttendanceSession $session, array $data, ?HrmStaffAttendanceRecord $record = null): HrmStaffAttendanceRecord
    {
        Gate::authorize('record', $session);

        return DB::transaction(function () use ($session, $data, $record): HrmStaffAttendanceRecord {
            $session = HrmStaffAttendanceSession::query()->lockForUpdate()->findOrFail($session->getKey());
            if ($session->status !== 'open' || $session->attendance_date->isFuture()) {
                throw ValidationException::withMessages(['session' => __('Attendance can only be entered for an open session on or before today.')]);
            }
            $employee = HrmEmployee::query()->findOrFail($data['employee_id']);
            if (! in_array($employee->employment_status, ['active', 'on_leave'], true)) {
                throw ValidationException::withMessages(['employee_id' => __('Attendance can only be recorded for an active employee.')]);
            }
            $this->validateAttendanceValues($employee, $session, $data);
            $record = $record ?? HrmStaffAttendanceRecord::query()->firstOrNew([
                'session_id' => $session->getKey(), 'employee_id' => $employee->getKey(),
            ]);
            if ($record->exists && (int) $record->session_id !== (int) $session->getKey()) {
                throw ValidationException::withMessages(['record' => __('The attendance record belongs to another session.')]);
            }
            if ($record->exists && (int) $record->employee_id !== (int) $employee->getKey()) {
                throw ValidationException::withMessages(['employee_id' => __('An existing attendance record cannot be reassigned to another employee.')]);
            }
            $before = $record->exists ? $record->only(['status', 'check_in_at', 'check_out_at', 'notes']) : [];
            $record->fill([
                'session_id' => $session->getKey(), 'employee_id' => $employee->getKey(),
                'attendance_date' => $session->attendance_date->toDateString(),
                'status' => $data['status'], 'check_in_at' => $data['check_in_at'] ?? null,
                'check_out_at' => $data['check_out_at'] ?? null, 'notes' => $data['notes'] ?? null,
                'recorded_by' => auth()->id(),
            ])->save();
            app(HrmAuditService::class)->record($before === [] ? 'staff_attendance.recorded' : 'staff_attendance.record_updated', $record, $before, $record->only(['status', 'check_in_at', 'check_out_at', 'notes']));

            return $record;
        }, attempts: 3);
    }

    public function submitSession(HrmStaffAttendanceSession $session): HrmStaffAttendanceSession
    {
        Gate::authorize('submit', $session);

        return DB::transaction(function () use ($session): HrmStaffAttendanceSession {
            $session = HrmStaffAttendanceSession::query()->lockForUpdate()->withCount('records')->findOrFail($session->getKey());
            if ($session->status !== 'open' || $session->records_count === 0) {
                throw ValidationException::withMessages(['session' => __('An open session with attendance records is required for submission.')]);
            }
            $session->forceFill(['status' => 'submitted', 'submitted_by' => auth()->id(), 'submitted_at' => now()])->save();
            app(HrmAuditService::class)->record('staff_attendance.session_submitted', $session, ['status' => 'open'], ['status' => 'submitted', 'records_count' => $session->records_count]);

            return $session;
        });
    }

    public function approveSession(HrmStaffAttendanceSession $session): HrmStaffAttendanceSession
    {
        Gate::authorize('approve', $session);

        return DB::transaction(function () use ($session): HrmStaffAttendanceSession {
            $session = HrmStaffAttendanceSession::query()->lockForUpdate()->withCount('records')->findOrFail($session->getKey());
            if ($session->status !== 'submitted' || $session->records_count === 0) {
                throw ValidationException::withMessages(['session' => __('Only a submitted attendance session can be approved.')]);
            }
            $session->records()->update(['approved_by' => auth()->id(), 'approved_at' => now()]);
            $session->forceFill(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()])->save();
            app(HrmAuditService::class)->record('staff_attendance.session_approved', $session, ['status' => 'submitted'], ['status' => 'approved', 'records_count' => $session->records_count]);

            return $session;
        });
    }

    public function requestCorrection(HrmStaffAttendanceRecord $record, array $data): HrmStaffAttendanceCorrection
    {
        Gate::authorize('requestCorrection', $record);

        return DB::transaction(function () use ($record, $data): HrmStaffAttendanceCorrection {
            $record = HrmStaffAttendanceRecord::query()->with('session')->lockForUpdate()->findOrFail($record->getKey());
            if ($record->session->status !== 'approved') {
                throw ValidationException::withMessages(['record' => __('Only approved attendance records use the correction workflow.')]);
            }
            if ($record->corrections()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['record' => __('This attendance record already has a correction awaiting review.')]);
            }
            $employee = $record->employee;
            $this->validateAttendanceValues($employee, $record->session, $data);
            $correction = $record->corrections()->create([
                'original_values' => $record->only(['status', 'check_in_at', 'check_out_at', 'notes']),
                'proposed_values' => [
                    'status' => $data['status'], 'check_in_at' => $data['check_in_at'] ?? null,
                    'check_out_at' => $data['check_out_at'] ?? null, 'notes' => $data['notes'] ?? null,
                ],
                'reason' => trim($data['reason']), 'status' => 'pending', 'requested_by' => auth()->id(),
            ]);
            app(HrmAuditService::class)->record('staff_attendance.correction_requested', $correction, $correction->original_values, [
                ...$correction->proposed_values, 'reason' => $correction->reason,
            ]);

            return $correction;
        });
    }

    public function decideCorrection(HrmStaffAttendanceCorrection $correction, bool $approve, ?string $notes = null): HrmStaffAttendanceCorrection
    {
        Gate::authorize('decideCorrection', $correction);

        return DB::transaction(function () use ($correction, $approve, $notes): HrmStaffAttendanceCorrection {
            $correction = HrmStaffAttendanceCorrection::query()->with('attendanceRecord.session')->lockForUpdate()->findOrFail($correction->getKey());
            if ($correction->status !== 'pending') {
                throw ValidationException::withMessages(['correction' => __('Only pending attendance corrections can be decided.')]);
            }
            $before = ['status' => $correction->status];
            if ($approve) {
                $correction->attendanceRecord->forceFill($correction->proposed_values)->save();
                app(HrmAuditService::class)->record('staff_attendance.correction_applied', $correction->attendanceRecord, $correction->original_values, $correction->proposed_values, ['correction_id' => $correction->getKey()]);
            }
            $correction->forceFill([
                'status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => auth()->id(),
                'reviewed_at' => now(), 'decision_notes' => $notes,
            ])->save();
            app(HrmAuditService::class)->record($approve ? 'staff_attendance.correction_approved' : 'staff_attendance.correction_rejected', $correction, $before, [
                'status' => $correction->status, 'reviewed_by' => $correction->reviewed_by,
            ]);

            return $correction;
        });
    }

    private function validateAttendanceValues(HrmEmployee $employee, HrmStaffAttendanceSession $session, array $data): void
    {
        if (! in_array($data['status'] ?? null, self::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => __('Choose a valid staff attendance status.')]);
        }
        $onApprovedLeave = HrmLeaveRequest::query()->where('employee_id', $employee->getKey())
            ->whereIn('status', ['approved', 'completed'])->whereDate('starts_on', '<=', $session->attendance_date)
            ->whereDate('ends_on', '>=', $session->attendance_date)->exists();
        if ($onApprovedLeave && $data['status'] !== 'on_leave') {
            throw ValidationException::withMessages(['status' => __('Approved leave requires the attendance status On leave.')]);
        }
        if (! $onApprovedLeave && $data['status'] === 'on_leave') {
            throw ValidationException::withMessages(['status' => __('On leave status requires an approved leave request for this date.')]);
        }
        $checkIn = $data['check_in_at'] ?? null;
        $checkOut = $data['check_out_at'] ?? null;
        if (in_array($data['status'], ['present', 'late'], true) && blank($checkIn)) {
            throw ValidationException::withMessages(['check_in_at' => __('Check-in time is required for present or late attendance.')]);
        }
        if (filled($checkOut) && blank($checkIn)) {
            throw ValidationException::withMessages(['check_in_at' => __('A check-in time is required before check-out.')]);
        }
        if (in_array($data['status'], ['absent', 'excused', 'on_leave'], true) && (filled($checkIn) || filled($checkOut))) {
            throw ValidationException::withMessages(['check_in_at' => __('Check-in and check-out times are not allowed for this attendance status.')]);
        }
        if ($checkIn && substr((string) $checkIn, 0, 10) !== $session->attendance_date->toDateString()) {
            throw ValidationException::withMessages(['check_in_at' => __('Check-in must be on the attendance date.')]);
        }
        if ($checkOut && substr((string) $checkOut, 0, 10) !== $session->attendance_date->toDateString()) {
            throw ValidationException::withMessages(['check_out_at' => __('Check-out must be on the attendance date.')]);
        }
        if ($checkIn && $checkOut && CarbonImmutable::parse($checkOut)->lte(CarbonImmutable::parse($checkIn))) {
            throw ValidationException::withMessages(['check_out_at' => __('Check-out must be later than check-in.')]);
        }
    }
}
