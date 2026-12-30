<?php

namespace App\Services;

use App\Models\HrmHoliday;
use App\Models\HrmLeaveBalance;
use App\Models\HrmLeaveRequest;
use App\Models\HrmLeaveType;
use App\Models\HrmStaffAttendanceRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmLeaveService
{
    public function saveType(array $data, ?HrmLeaveType $leaveType = null): HrmLeaveType
    {
        $leaveType ? Gate::authorize('update', $leaveType) : Gate::authorize('create', HrmLeaveType::class);

        return DB::transaction(function () use ($data, $leaveType): HrmLeaveType {
            $record = $leaveType ?? new HrmLeaveType;
            $before = $record->exists ? $record->only(['code', 'name', 'is_paid', 'is_active', 'annual_entitlement_days', 'accrual_days_per_month']) : [];
            $record->fill($data)->save();
            app(HrmAuditService::class)->record($leaveType ? 'leave_type.updated' : 'leave_type.created', $record, $before, $record->only([
                'code', 'name', 'is_paid', 'is_active', 'annual_entitlement_days', 'accrual_days_per_month',
            ]));

            return $record;
        });
    }

    public function saveHoliday(array $data, ?HrmHoliday $holiday = null): HrmHoliday
    {
        $holiday ? Gate::authorize('update', $holiday) : Gate::authorize('create', HrmHoliday::class);

        return DB::transaction(function () use ($data, $holiday): HrmHoliday {
            $record = $holiday ?? new HrmHoliday;
            $before = $record->exists ? $record->only(['name', 'holiday_date', 'is_active']) : [];
            $record->fill($data);
            if (! $record->exists) {
                $record->created_by = auth()->id();
            }
            $record->save();
            app(HrmAuditService::class)->record($holiday ? 'holiday.updated' : 'holiday.created', $record, $before, $record->only(['name', 'holiday_date', 'is_active']));

            return $record;
        });
    }

    public function saveDraft(array $data, ?HrmLeaveRequest $request = null): HrmLeaveRequest
    {
        $request ? Gate::authorize('update', $request) : Gate::authorize('create', HrmLeaveRequest::class);

        return DB::transaction(function () use ($data, $request): HrmLeaveRequest {
            if ($request && $request->status !== 'draft') {
                throw ValidationException::withMessages(['request' => __('Only draft leave requests can be edited.')]);
            }
            $record = $request ?? new HrmLeaveRequest;
            $before = $record->exists ? $record->only(['employee_id', 'leave_type_id', 'starts_on', 'ends_on', 'number_of_days', 'reason']) : [];
            $record->fill($data);

            // Calculate draft leave days using the selected leave type policy.
            $leaveType = HrmLeaveType::query()->findOrFail($record->leave_type_id);
            $record->number_of_days = $this->calculateDays(
                CarbonImmutable::parse($record->starts_on)->toDateString(),
                CarbonImmutable::parse($record->ends_on)->toDateString(),
                $leaveType,
            );

            if (! $record->exists) {
                $record->request_number = app(CodeGenerator::class)->generate($record, 'request_number', 'LEV', 6);
                $record->status = 'draft';
                $record->created_by = auth()->id();
                $record->requested_on = today();
            }
            $record->save();
            app(HrmAuditService::class)->record($request ? 'leave_request.updated' : 'leave_request.created', $record, $before, [
                'employee_id' => $record->employee_id, 'leave_type_id' => $record->leave_type_id,
                'starts_on' => $record->starts_on?->toDateString(),
                'ends_on' => $record->ends_on?->toDateString(),
                'number_of_days' => $record->number_of_days,
            ]);

            return $record;
        }, attempts: 3);
    }

    public function submitRequest(HrmLeaveRequest $request): HrmLeaveRequest
    {
        Gate::authorize('submit', $request);

        return DB::transaction(function () use ($request): HrmLeaveRequest {
            $request = HrmLeaveRequest::query()->with(['employee', 'leaveType'])->lockForUpdate()->findOrFail($request->getKey());
            if ($request->status !== 'draft') {
                throw ValidationException::withMessages(['request' => __('Only draft leave requests can be submitted.')]);
            }
            if (! $request->leaveType->is_active || ! in_array($request->employee->employment_status, ['active', 'on_leave'], true)) {
                throw ValidationException::withMessages(['request' => __('Leave requests require an active leave type and employee.')]);
            }
            $start = CarbonImmutable::parse($request->starts_on);
            $end = CarbonImmutable::parse($request->ends_on);
            if ($start->lt(today()) || today()->diffInDays($start) < $request->leaveType->minimum_notice_days) {
                throw ValidationException::withMessages(['starts_on' => __('The leave request does not meet the minimum notice period.')]);
            }
            if ($request->leaveType->maximum_consecutive_days && $start->diffInDays($end) + 1 > $request->leaveType->maximum_consecutive_days) {
                throw ValidationException::withMessages(['ends_on' => __('The requested leave exceeds the maximum consecutive days.')]);
            }
            $overlap = HrmLeaveRequest::query()->where('employee_id', $request->employee_id)
                ->whereKeyNot($request->getKey())->whereIn('status', ['submitted', 'under_review', 'approved', 'completed'])
                ->whereDate('starts_on', '<=', $request->ends_on)->whereDate('ends_on', '>=', $request->starts_on)->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['starts_on' => __('This employee already has another leave request during these dates.')]);
            }
            $daysByYear = $this->calculateDaysByYear($request->starts_on, $request->ends_on, $request->leaveType);
            $days = array_sum($daysByYear);
            if ($days <= 0) {
                throw ValidationException::withMessages(['starts_on' => __('The selected date range contains no leave days under this leave type policy.')]);
            }
            if ($request->leaveType->requires_document && blank($request->supporting_document_path)) {
                throw ValidationException::withMessages(['supporting_document_path' => __('This leave type requires a supporting document.')]);
            }
            if (HrmStaffAttendanceRecord::query()->where('employee_id', $request->employee_id)
                ->whereBetween('attendance_date', [$request->starts_on, $request->ends_on])
                ->where('status', '!=', 'on_leave')->exists()) {
                throw ValidationException::withMessages(['starts_on' => __('Attendance already exists for this employee during the requested leave dates.')]);
            }
            if ($request->leaveType->is_paid) {
                foreach ($daysByYear as $year => $daysInYear) {
                    if ($daysInYear <= 0) {
                        continue;
                    }
                    $balance = app(HrmLeaveBalanceService::class)->ensureBalance($request->employee, $request->leaveType, $year);
                    app(HrmLeaveBalanceService::class)->reserveForRequest($balance, $request->getKey(), $year, $daysInYear);
                }
            }
            $before = ['status' => $request->status, 'number_of_days' => $request->number_of_days];
            $request->forceFill(['status' => 'submitted', 'number_of_days' => $days])->save();
            app(HrmAuditService::class)->record('leave_request.submitted', $request, $before, [
                'status' => 'submitted', 'number_of_days' => $days, 'is_paid' => $request->leaveType->is_paid,
            ]);

            return $request;
        }, attempts: 3);
    }

    public function reviewRequest(HrmLeaveRequest $request): HrmLeaveRequest
    {
        Gate::authorize('review', $request);
        if ($request->status !== 'submitted') {
            throw ValidationException::withMessages(['request' => __('Only submitted leave requests can move to review.')]);
        }
        $request->forceFill(['status' => 'under_review', 'reviewed_by' => auth()->id(), 'reviewed_at' => now()])->save();
        app(HrmAuditService::class)->record('leave_request.under_review', $request, ['status' => 'submitted'], ['status' => 'under_review', 'reviewed_by' => auth()->id()]);

        return $request;
    }

    public function decideRequest(HrmLeaveRequest $request, bool $approve, ?string $notes = null): HrmLeaveRequest
    {
        Gate::authorize('decide', $request);

        return DB::transaction(function () use ($request, $approve, $notes): HrmLeaveRequest {
            $request = HrmLeaveRequest::query()->with('leaveType')->lockForUpdate()->findOrFail($request->getKey());
            if ($request->status !== 'under_review') {
                throw ValidationException::withMessages(['request' => __('Only leave requests under review can be approved or rejected.')]);
            }
            if ($approve && HrmStaffAttendanceRecord::query()->where('employee_id', $request->employee_id)
                ->whereBetween('attendance_date', [$request->starts_on, $request->ends_on])
                ->where('status', '!=', 'on_leave')->exists()) {
                throw ValidationException::withMessages(['request' => __('The leave request overlaps recorded attendance and cannot be approved.')]);
            }
            if ($request->leaveType->is_paid) {
                $daysByYear = $this->calculateDaysByYear($request->starts_on, $request->ends_on, $request->leaveType);
                foreach ($daysByYear as $year => $daysInYear) {
                    if ($daysInYear <= 0) {
                        continue;
                    }
                    $balance = HrmLeaveBalance::query()->where('employee_id', $request->employee_id)
                        ->where('leave_type_id', $request->leave_type_id)->where('period_year', $year)->firstOrFail();
                    if ($approve) {
                        app(HrmLeaveBalanceService::class)->approveRequest($balance, $request->getKey(), $year, $daysInYear);
                    } else {
                        app(HrmLeaveBalanceService::class)->rejectRequest($balance, $request->getKey(), $year, $daysInYear);
                    }
                }
            }
            $before = ['status' => $request->status];
            $request->forceFill([
                'status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => auth()->id(),
                'reviewed_at' => now(), 'decision_notes' => $notes,
            ])->save();
            app(HrmAuditService::class)->record($approve ? 'leave_request.approved' : 'leave_request.rejected', $request, $before, [
                'status' => $request->status, 'reviewed_by' => $request->reviewed_by,
                'number_of_days' => $request->number_of_days, 'leave_type_id' => $request->leave_type_id,
            ]);

            return $request;
        }, attempts: 3);
    }

    public function syncCompletedRequests(): void
    {
        HrmLeaveRequest::query()->where('status', 'approved')->whereDate('ends_on', '<', today())->orderBy('id')->each(function (HrmLeaveRequest $request): void {
            $request->forceFill(['status' => 'completed'])->save();
            app(HrmAuditService::class)->record('leave_request.completed', $request, ['status' => 'approved'], ['status' => 'completed']);
        });
    }

    public function calculateDays(string $start, string $end, HrmLeaveType $leaveType): float
    {
        $startDate = CarbonImmutable::parse($start)->startOfDay();
        $endDate = CarbonImmutable::parse($end)->startOfDay();
        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages(['ends_on' => __('Leave end date cannot be before start date.')]);
        }
        $holidays = $leaveType->exclude_holidays
            ? HrmHoliday::query()->where('is_active', true)->whereBetween('holiday_date', [$startDate->toDateString(), $endDate->toDateString()])->pluck('holiday_date')->map(fn ($date) => CarbonImmutable::parse($date)->toDateString())->flip()
            : collect();
        $days = 0;
        foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
            if ($leaveType->exclude_weekends && $date->isWeekend()) {
                continue;
            }
            if ($leaveType->exclude_holidays && $holidays->has($date->toDateString())) {
                continue;
            }
            $days++;
        }

        return (float) $days;
    }

    /** @return array<int, float> */
    private function calculateDaysByYear(string $start, string $end, HrmLeaveType $leaveType): array
    {
        $startDate = CarbonImmutable::parse($start)->startOfDay();
        $endDate = CarbonImmutable::parse($end)->startOfDay();
        $result = [];
        for ($year = $startDate->year; $year <= $endDate->year; $year++) {
            $yearStart = $year === $startDate->year ? $startDate : CarbonImmutable::create($year, 1, 1)->startOfDay();
            $yearEnd = $year === $endDate->year ? $endDate : CarbonImmutable::create($year, 12, 31)->startOfDay();
            $result[$year] = $this->calculateDays($yearStart->toDateString(), $yearEnd->toDateString(), $leaveType);
        }

        return $result;
    }
}
