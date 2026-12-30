<?php

namespace App\Services;

use App\Models\HrmEmployee;
use App\Models\HrmLeaveBalance;
use App\Models\HrmLeaveTransaction;
use App\Models\HrmLeaveType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HrmLeaveBalanceService
{
    public function ensureBalance(HrmEmployee $employee, HrmLeaveType $leaveType, int $year): HrmLeaveBalance
    {
        return DB::transaction(function () use ($employee, $leaveType, $year): HrmLeaveBalance {
            $existing = HrmLeaveBalance::query()->where('employee_id', $employee->getKey())
                ->where('leave_type_id', $leaveType->getKey())->where('period_year', $year)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            $openingBalance = 0.0;
            if ((float) $leaveType->carryover_limit_days > 0) {
                $previous = HrmLeaveBalance::query()->where('employee_id', $employee->getKey())
                    ->where('leave_type_id', $leaveType->getKey())->where('period_year', $year - 1)->first();
                if ($previous) {
                    $openingBalance = min((float) $previous->remaining_days, (float) $leaveType->carryover_limit_days);
                    $openingBalance = max(0, $openingBalance);
                }
            }

            $balance = HrmLeaveBalance::query()->create([
                'employee_id' => $employee->getKey(), 'leave_type_id' => $leaveType->getKey(),
                'period_year' => $year, 'opening_balance' => $openingBalance,
            ]);
            if ($openingBalance > 0) {
                $this->transaction($balance, 'carryover', $openingBalance,
                    "leave-carryover:{$employee->getKey()}:{$leaveType->getKey()}:{$year}", __('Balance carried over from previous year.'));
            }

            return $balance;
        }, attempts: 3);
    }

    public function adjustOpening(HrmEmployee $employee, HrmLeaveType $leaveType, int $year, float $target, string $reason): HrmLeaveBalance
    {
        Gate::authorize('manage', HrmLeaveBalance::class);
        if ($target < 0) {
            throw ValidationException::withMessages(['opening_balance' => __('Opening balance cannot be negative.')]);
        }

        return DB::transaction(function () use ($employee, $leaveType, $year, $target, $reason): HrmLeaveBalance {
            $balance = $this->ensureBalance($employee, $leaveType, $year);
            $balance = HrmLeaveBalance::query()->whereKey($balance->getKey())->lockForUpdate()->firstOrFail();
            $difference = $target - (float) $balance->opening_balance;
            if ($difference < 0 && (float) $balance->remaining_days + $difference < 0) {
                throw ValidationException::withMessages(['opening_balance' => __('This change would make the remaining leave balance negative.')]);
            }
            $balance->opening_balance = $target;
            $balance->save();
            $this->transaction($balance, 'opening_adjustment', $difference,
                'opening-adjustment:'.$balance->getKey().':'.Str::uuid(), trim($reason));
            app(HrmAuditService::class)->record('leave_balance.opening_adjusted', $balance, [], [
                'opening_balance' => $target, 'adjustment_days' => $difference,
                'employee_id' => $employee->getKey(), 'leave_type_id' => $leaveType->getKey(), 'period_year' => $year,
            ]);

            return $balance;
        }, attempts: 3);
    }

    public function accrueMonth(int $year, int $month): int
    {
        Gate::authorize('accrue', HrmLeaveBalance::class);
        if ($month < 1 || $month > 12 || sprintf('%04d-%02d', $year, $month) > now()->format('Y-m')) {
            throw ValidationException::withMessages(['month' => __('Leave accrual can only run for a valid month through the current month.')]);
        }
        $added = 0;
        $types = HrmLeaveType::query()->where('is_active', true)->where('is_paid', true)->where('accrual_days_per_month', '>', 0)->get();
        $employees = HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->orderBy('id')->get();
        foreach ($types as $leaveType) {
            foreach ($employees as $employee) {
                $reference = "leave-accrual:{$employee->getKey()}:{$leaveType->getKey()}:{$year}-".str_pad((string) $month, 2, '0', STR_PAD_LEFT);
                if (HrmLeaveTransaction::query()->where('reference_key', $reference)->exists()) {
                    continue;
                }
                DB::transaction(function () use ($employee, $leaveType, $year, $reference, &$added): void {
                    $balance = $this->ensureBalance($employee, $leaveType, $year);
                    $balance = HrmLeaveBalance::query()->whereKey($balance->getKey())->lockForUpdate()->firstOrFail();
                    $amount = (float) $leaveType->accrual_days_per_month;
                    if ($leaveType->annual_entitlement_days !== null) {
                        $amount = min($amount, max(0, (float) $leaveType->annual_entitlement_days - (float) $balance->earned_days));
                    }
                    if ($amount <= 0) {
                        return;
                    }
                    if (HrmLeaveTransaction::query()->where('reference_key', $reference)->exists()) {
                        return;
                    }
                    $balance->earned_days = (float) $balance->earned_days + $amount;
                    $balance->save();
                    $this->transaction($balance, 'accrual', $amount, $reference, __('Monthly leave accrual.'));
                    $added++;
                }, attempts: 3);
            }
        }

        return $added;
    }

    public function reserveForRequest(HrmLeaveBalance $balance, int $requestId, int $year, float $days): void
    {
        $balance = HrmLeaveBalance::query()->whereKey($balance->getKey())->lockForUpdate()->firstOrFail();
        if ((float) $balance->remaining_days < $days) {
            throw ValidationException::withMessages(['leave_type_id' => __('Available leave balance is not enough for this request.')]);
        }
        $balance->pending_days = (float) $balance->pending_days + $days;
        $balance->save();
        $this->transaction($balance, 'pending_reserved', $days, "leave-request:{$requestId}:{$year}:pending", __('Leave days reserved while request is reviewed.'), $requestId);
    }

    public function approveRequest(HrmLeaveBalance $balance, int $requestId, int $year, float $days): void
    {
        $balance = HrmLeaveBalance::query()->whereKey($balance->getKey())->lockForUpdate()->firstOrFail();
        if ((float) $balance->pending_days < $days) {
            throw ValidationException::withMessages(['leave_request' => __('The pending leave balance does not match this request.')]);
        }
        $balance->pending_days = (float) $balance->pending_days - $days;
        $balance->used_days = (float) $balance->used_days + $days;
        $balance->save();
        $this->transaction($balance, 'pending_released', -$days, "leave-request:{$requestId}:{$year}:approved-pending", __('Pending leave released on approval.'), $requestId);
        $this->transaction($balance, 'leave_used', $days, "leave-request:{$requestId}:{$year}:approved-used", __('Approved leave days used.'), $requestId);
    }

    public function rejectRequest(HrmLeaveBalance $balance, int $requestId, int $year, float $days): void
    {
        $balance = HrmLeaveBalance::query()->whereKey($balance->getKey())->lockForUpdate()->firstOrFail();
        if ((float) $balance->pending_days < $days) {
            throw ValidationException::withMessages(['leave_request' => __('The pending leave balance does not match this request.')]);
        }
        $balance->pending_days = (float) $balance->pending_days - $days;
        $balance->save();
        $this->transaction($balance, 'pending_released', -$days, "leave-request:{$requestId}:{$year}:rejected-pending", __('Pending leave released after rejection.'), $requestId);
    }

    private function transaction(HrmLeaveBalance $balance, string $type, float $amount, string $reference, string $notes, ?int $requestId = null): void
    {
        HrmLeaveTransaction::query()->firstOrCreate(['reference_key' => $reference], [
            'balance_id' => $balance->getKey(), 'employee_id' => $balance->employee_id,
            'leave_type_id' => $balance->leave_type_id, 'leave_request_id' => $requestId,
            'transaction_type' => $type, 'amount_days' => $amount, 'notes' => $notes, 'created_by' => auth()->id(),
        ]);
    }
}
