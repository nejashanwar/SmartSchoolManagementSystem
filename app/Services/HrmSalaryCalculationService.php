<?php

namespace App\Services;

use App\Models\HrmEmployee;
use App\Models\HrmLeaveRequest;
use App\Models\HrmSalaryStructure;
use App\Models\HrmStaffAttendanceRecord;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class HrmSalaryCalculationService
{
    /** @return array{basic_salary:float, earnings:float, deductions:float, employer_cost:float, gross_salary:float, net_salary:float, components:array<int,array<string,mixed>>} */
    public function calculate(HrmSalaryStructure $structure, string $periodStart, string $periodEnd, string $prorationPolicy = 'none', ?float $fixedDivisor = null, ?HrmEmployee $employee = null): array
    {
        $start = CarbonImmutable::parse($periodStart)->startOfDay();
        $end = CarbonImmutable::parse($periodEnd)->startOfDay();
        if ($structure->status !== 'approved') {
            throw ValidationException::withMessages(['salary_structure' => __('An approved salary structure effective for the payroll period is required.')]);
        }
        $eligibleStart = $structure->effective_from->gt($start) ? $structure->effective_from : $start;
        $eligibleEnd = $structure->effective_to && $structure->effective_to->lt($end) ? $structure->effective_to : $end;
        if ($employee?->joined_on && $employee->joined_on->gt($eligibleStart)) {
            $eligibleStart = $employee->joined_on;
        }
        if ($employee?->separated_on && $employee->separated_on->lt($eligibleEnd)) {
            $eligibleEnd = $employee->separated_on;
        }
        if ($eligibleEnd->lt($eligibleStart)) {
            throw ValidationException::withMessages(['salary_structure' => __('Employee and salary structure are not active during this payroll period.')]);
        }
        $factor = $this->prorationFactor($start, $end, $eligibleStart, $eligibleEnd, $prorationPolicy, $fixedDivisor);

        $basic = round((float) $structure->basic_salary * $factor, 2);
        $earnings = 0.0;
        $deductions = 0.0;
        $employerCost = 0.0;
        $lines = [];
        $unpaidLeaveDays = $employee ? $this->unpaidLeaveDays($employee, $start, $end) : 0.0;
        $absenceDays = $employee ? (float) HrmStaffAttendanceRecord::query()->where('employee_id', $employee->getKey())
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])->where('status', 'absent')
            ->whereHas('session', fn ($query) => $query->where('status', 'approved'))->distinct()->count('attendance_date') : 0.0;

        foreach ($structure->components()->with('salaryComponent')->where('is_active', true)->get() as $assignment) {
            $component = $assignment->salaryComponent;
            if (! $component || ! $component->is_active) {
                continue;
            }
            if ($assignment->effective_from && $assignment->effective_from->gt($end)) {
                continue;
            }
            if ($assignment->effective_to && $assignment->effective_to->lt($start)) {
                continue;
            }
            if ($component->effective_from && $component->effective_from->gt($end)) {
                continue;
            }
            if ($component->effective_to && $component->effective_to->lt($start)) {
                continue;
            }
            if ($component->frequency === 'one_time' && (! $assignment->effective_from || $assignment->effective_from->lt($start) || $assignment->effective_from->gt($end))) {
                continue;
            }

            $calculationType = $component->calculation_type;
            $rate = $assignment->percentage_rate ?? $component->percentage_rate;
            $basis = $component->calculation_basis === 'gross_salary' ? $basic + $earnings : $basic;
            if ($calculationType === 'formula') {
                $config = $component->formula_config ?? [];
                $rate = $assignment->percentage_rate ?? $config['rate'] ?? $rate;
                $operation = $config['operation'] ?? null;
                $basis = match ($operation) {
                    'percent_of_basic' => $basic,
                    'percent_of_gross' => $basic + $earnings,
                    'unpaid_leave_daily' => $basic,
                    'absence_daily' => $basic,
                    default => throw ValidationException::withMessages(['salary_component' => __('This approved salary formula uses an unsupported operation.')]),
                };
                if (in_array($operation, ['unpaid_leave_daily', 'absence_daily'], true) && (float) ($config['daily_divisor'] ?? 0) <= 0) {
                    throw ValidationException::withMessages(['salary_component' => __('A daily divisor is required for an attendance or unpaid leave formula.')]);
                }
                $amount = in_array($operation, ['unpaid_leave_daily', 'absence_daily'], true)
                    ? round(($basis / (float) ($config['daily_divisor'] ?? 0)) * ($operation === 'unpaid_leave_daily' ? $unpaidLeaveDays : $absenceDays), 2)
                    : round(($basis * (float) $rate) / 100, 2);
            } else {
                $amount = match ($calculationType) {
                    'fixed' => round((float) ($assignment->amount ?: $component->default_amount) * ($component->frequency === 'one_time' ? 1 : $factor), 2),
                    'percentage' => round(($basis * (float) $rate) / 100, 2),
                    default => throw ValidationException::withMessages([
                        'salary_component' => __('This salary component calculation method is not supported.'),
                    ]),
                };
            }
            if ($amount < 0) {
                throw ValidationException::withMessages(['salary_component' => __('Salary component amounts cannot be negative.')]);
            }

            $type = $component->component_type;
            if (in_array($type, ['earning', 'allowance', 'overtime', 'bonus'], true)) {
                $earnings += $amount;
            } elseif (in_array($type, ['deduction', 'tax', 'pension', 'loan', 'unpaid_leave', 'absence'], true)) {
                $deductions += $amount;
            } elseif ($type === 'employer_contribution') {
                $employerCost += $amount;
            } else {
                throw ValidationException::withMessages(['salary_component' => __('The salary component type is not supported.')]);
            }

            $lines[] = [
                'salary_component_id' => $component->getKey(), 'component_code' => $component->code,
                'component_name' => $component->name, 'component_type' => $type,
                'calculation_type' => $calculationType, 'basis_amount' => round($basis, 2),
                'rate' => $rate, 'amount' => round($amount, 2),
                'formula_version' => $component->formula_version,
                'calculation_details' => ['frequency' => $component->frequency, 'basis' => $component->calculation_basis],
            ];
        }

        $gross = round($basic + $earnings, 2);
        $deductions = round($deductions, 2);
        $net = round($gross - $deductions, 2);
        if ($net < 0) {
            throw ValidationException::withMessages(['net_salary' => __('Total deductions cannot exceed gross salary.')]);
        }

        return ['basic_salary' => $basic, 'earnings' => round($earnings, 2), 'deductions' => $deductions,
            'employer_cost' => round($employerCost, 2), 'gross_salary' => $gross, 'net_salary' => $net, 'proration_factor' => $factor,
            'inputs' => ['unpaid_leave_days' => $unpaidLeaveDays, 'absence_days' => $absenceDays], 'components' => $lines];
    }

    private function unpaidLeaveDays(HrmEmployee $employee, CarbonImmutable $periodStart, CarbonImmutable $periodEnd): float
    {
        $total = 0.0;
        $requests = HrmLeaveRequest::query()->with('leaveType')->where('employee_id', $employee->getKey())
            ->whereHas('leaveType', fn ($query) => $query->where('is_paid', false))
            ->whereIn('status', ['approved', 'completed'])
            ->whereDate('starts_on', '<=', $periodEnd->toDateString())->whereDate('ends_on', '>=', $periodStart->toDateString())->get();
        foreach ($requests as $request) {
            $from = $request->starts_on->gt($periodStart) ? $request->starts_on : $periodStart;
            $to = $request->ends_on->lt($periodEnd) ? $request->ends_on : $periodEnd;
            $total += app(HrmLeaveService::class)->calculate($from->toDateString(), $to->toDateString(), $request->leaveType);
        }

        return $total;
    }

    private function prorationFactor(CarbonImmutable $periodStart, CarbonImmutable $periodEnd, CarbonImmutable $eligibleStart, CarbonImmutable $eligibleEnd, string $policy, ?float $fixedDivisor): float
    {
        $full = $eligibleStart->lte($periodStart) && $eligibleEnd->gte($periodEnd);
        if ($full) {
            return 1.0;
        }
        if ($policy === 'none') {
            throw ValidationException::withMessages(['proration_policy' => __('This payroll period requires an approved salary proration policy for a partial employment or salary term.')]);
        }
        if ($policy === 'fixed_divisor' && (! $fixedDivisor || $fixedDivisor <= 0)) {
            throw ValidationException::withMessages(['fixed_proration_divisor' => __('A positive fixed proration divisor is required.')]);
        }

        $daysInPeriod = 0;
        $eligibleDays = 0;
        for ($day = $periodStart; $day->lte($periodEnd); $day = $day->addDay()) {
            if ($policy === 'working_days' && $day->isWeekend()) {
                continue;
            }
            $daysInPeriod++;
            if ($day->gte($eligibleStart) && $day->lte($eligibleEnd)) {
                $eligibleDays++;
            }
        }
        if ($daysInPeriod === 0 || $eligibleDays === 0) {
            throw ValidationException::withMessages(['proration_policy' => __('The selected payroll proration policy produces no payable days.')]);
        }
        $factor = $policy === 'fixed_divisor' ? $eligibleDays / $fixedDivisor : $eligibleDays / $daysInPeriod;

        return round(min(1.0, max(0.0, $factor)), 8);
    }
}
