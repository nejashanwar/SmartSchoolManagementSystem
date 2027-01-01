<?php

namespace App\Services;

use App\Models\HrmEmployee;
use App\Models\HrmEmployeeSalaryStructure;
use App\Models\HrmLeaveRequest;
use App\Models\HrmStaffAttendanceRecord;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class HrmSalaryCalculationService
{
    public function calculate(
        HrmEmployeeSalaryStructure $assignment,
        string $periodStart,
        string $periodEnd,
        string $prorationPolicy = 'none',
        ?float $fixedDivisor = null,
        ?HrmEmployee $employee = null,
        array $periodConfig = [],
    ): array {
        $start = CarbonImmutable::parse($periodStart)->startOfDay();
        $end = CarbonImmutable::parse($periodEnd)->startOfDay();

        if ($end->lt($start)) {
            $this->fail('payroll_period', 'Payroll period dates are invalid.');
        }

        $assignment->loadMissing([
            'employee',
            'salaryStructure',
            'salaryStructureVersion.components.salaryComponent',
        ]);

        $employee ??= $assignment->employee;
        $version = $assignment->salaryStructureVersion;
        $structure = $assignment->salaryStructure;

        if (! $employee || ! $version || ! $structure) {
            $this->fail('salary_structure', 'Employee salary assignment is incomplete.');
        }

        if (! in_array($assignment->status, ['approved', 'active'], true)) {
            $this->fail('salary_structure', 'Employee salary assignment is not approved or active.');
        }

        if (! in_array($version->status, ['approved', 'active'], true)) {
            $this->fail('salary_structure_version', 'Salary structure version is not approved or active.');
        }

        if ($structure->status !== 'active') {
            $this->fail('salary_structure', 'Salary structure template is not active.');
        }

        if ((int) $assignment->employee_id !== (int) $employee->id) {
            $this->fail('employee_id', 'Salary assignment does not belong to this employee.');
        }

        $eligibleStart = $start;
        $eligibleEnd = $end;

        foreach ([
            [$assignment->effective_from, $assignment->effective_until],
            [$version->effective_from, $version->effective_until],
            [$employee->joined_on, $employee->separated_on],
        ] as [$from, $until]) {
            if ($from && CarbonImmutable::parse($from)->gt($eligibleStart)) {
                $eligibleStart = CarbonImmutable::parse($from);
            }

            if ($until && CarbonImmutable::parse($until)->lt($eligibleEnd)) {
                $eligibleEnd = CarbonImmutable::parse($until);
            }
        }

        if ($eligibleEnd->lt($eligibleStart)) {
            $this->fail('salary_structure', 'Salary assignment is not effective during this payroll period.');
        }

        $factor = $this->prorationFactor(
            $start,
            $end,
            $eligibleStart,
            $eligibleEnd,
            $prorationPolicy,
            $fixedDivisor,
            $periodConfig,
        );

        $basic = round((float) $version->basic_salary * $factor, 2);
        $earnings = 0.0;
        $deductions = 0.0;
        $employerContributions = 0.0;
        $lines = [];

        $unpaidLeaveDays = $this->unpaidLeaveDays($employee, $start, $end);

        $absenceDays = (float) HrmStaffAttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->where('status', 'absent')
            ->whereHas('session', fn ($q) => $q->where('status', 'approved'))
            ->distinct()
            ->count('attendance_date');

        foreach ($version->components->sortBy(
            fn ($row) => $row->salaryComponent?->code ?? ''
        ) as $row) {
            $component = $row->salaryComponent;

            if (! $component || $component->status !== 'active') {
                if ($row->is_mandatory) {
                    $this->fail('salary_component', 'A mandatory salary component is missing or inactive.');
                }
                continue;
            }

            if ($component->effective_from && $component->effective_from->gt($end)) {
                continue;
            }

            if ($component->effective_until && $component->effective_until->lt($start)) {
                continue;
            }

            $config = array_merge(
                $component->formula_config ?? [],
                $row->calculation_config ?? [],
            );

            $type = $component->component_type;
            $calculationType = $component->calculation_type;
            $frequency = $component->frequency;

            $componentStart = $component->effective_from;
            if ($frequency === 'one_time' && (
                ! $componentStart ||
                $componentStart->lt($start) ||
                $componentStart->gt($end)
            )) {
                continue;
            }

            $rate = $row->percentage_rate ?? $component->percentage_rate;
            $amountValue = (float) ($row->amount ?: $component->default_amount);

            $basisName = $row->calculation_basis
                ?: $component->calculation_basis
                ?: 'basic_salary';

            $basis = $this->resolveBasis($basisName, $basic, $earnings);

            $details = [
                'frequency' => $frequency,
                'calculation_basis' => $basisName,
                'proration_factor' => $factor,
                'component_configuration' => $config,
            ];

            if ($calculationType === 'formula') {
                $operation = $config['operation'] ?? null;
                $rate = $config['rate'] ?? $rate;

                if ($operation === 'percent_of_basic') {
                    $basis = $basic;
                    $amount = round($basis * (float) $rate / 100, 2);
                } elseif ($operation === 'percent_of_gross') {
                    $basis = $basic + $earnings;
                    $amount = round($basis * (float) $rate / 100, 2);
                } elseif (in_array($operation, ['unpaid_leave_daily', 'absence_daily'], true)) {
                    $divisor = (float) ($config['daily_divisor'] ?? 0);

                    if ($divisor <= 0) {
                        $this->fail('salary_component', 'A positive daily divisor is required.');
                    }

                    $days = $operation === 'unpaid_leave_daily'
                        ? $unpaidLeaveDays
                        : $absenceDays;

                    $basis = $basic;
                    $amount = round(($basis / $divisor) * $days, 2);
                    $details['days'] = $days;
                    $details['daily_divisor'] = $divisor;
                } else {
                    $this->fail('salary_component', 'Unsupported salary formula operation.');
                }
            } else {
                $amount = match ($calculationType) {
                    'fixed' => round(
                        $amountValue * ($frequency === 'one_time' ? 1 : $factor),
                        2
                    ),
                    'one_time' => round($amountValue, 2),
                    'percentage' => round($basis * (float) $rate / 100, 2),
                    default => $this->unsupportedCalculation(),
                };
            }

            if ($amount < 0) {
                $this->fail('salary_component', 'Salary component amount cannot be negative.');
            }

            if ($type === 'earning') {
                $earnings += $amount;
            } elseif ($type === 'deduction') {
                $deductions += $amount;
            } elseif ($type === 'employer_contribution') {
                $employerContributions += $amount;
            } else {
                $this->fail('salary_component', 'Invalid salary component type.');
            }

            $lines[] = [
                'salary_component_id' => $component->id,
                'component_code' => $component->code,
                'component_name' => $component->name,
                'component_type' => $type,
                'calculation_type' => $calculationType,
                'quantity' => 1,
                'basis_amount' => round($basis, 2),
                'rate' => $rate,
                'amount' => round($amount, 2),
                'formula_version' => $component->formula_version,
                'calculation_details' => $details,
            ];
        }

        $gross = round($basic + $earnings, 2);
        $deductions = round($deductions, 2);
        $net = round($gross - $deductions, 2);

        if ($net < 0) {
            $this->fail('net_salary', 'Total deductions cannot exceed gross salary.');
        }

        $employerContributions = round($employerContributions, 2);

        return [
            'employee_id' => $employee->id,
            'employee_salary_structure_id' => $assignment->id,
            'basic_salary' => $basic,
            'earnings' => round($earnings, 2),
            'deductions' => $deductions,
            'employer_contributions' => $employerContributions,
            'gross_salary' => $gross,
            'net_salary' => $net,
            'total_employer_cost' => round($gross + $employerContributions, 2),
            'proration_factor' => $factor,
            'unpaid_leave_days' => $unpaidLeaveDays,
            'absence_days' => $absenceDays,
            'components' => $lines,
            'inputs' => [
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'eligible_start' => $eligibleStart->toDateString(),
                'eligible_end' => $eligibleEnd->toDateString(),
                'proration_policy' => $prorationPolicy,
            ],
        ];
    }

    private function prorationFactor(
        CarbonImmutable $periodStart,
        CarbonImmutable $periodEnd,
        CarbonImmutable $eligibleStart,
        CarbonImmutable $eligibleEnd,
        string $policy,
        ?float $fixedDivisor,
        array $config,
    ): float {
        if ($policy === 'none') {
            return 1.0;
        }

        $periodDays = $periodStart->diffInDays($periodEnd) + 1;
        $eligibleDays = $eligibleStart->diffInDays($eligibleEnd) + 1;

        if ($policy === 'calendar_days') {
            return min(1, $eligibleDays / max(1, $periodDays));
        }

        if ($policy === 'working_days') {
            $total = $this->workingDays($periodStart, $periodEnd);
            $eligible = $this->workingDays($eligibleStart, $eligibleEnd);
            return min(1, $eligible / max(1, $total));
        }

        if ($policy === 'fixed_divisor') {
            $divisor = $fixedDivisor ?: (float) ($config['fixed_divisor'] ?? 0);

            if ($divisor <= 0) {
                $this->fail('proration_policy', 'Fixed proration divisor must be greater than zero.');
            }

            return min(1, $eligibleDays / $divisor);
        }

        if ($policy === 'school_policy') {
            $method = $config['method'] ?? 'calendar_days';

            if ($method === 'working_days') {
                $total = $this->workingDays($periodStart, $periodEnd);
                $eligible = $this->workingDays($eligibleStart, $eligibleEnd);
                return min(1, $eligible / max(1, $total));
            }

            if ($method === 'fixed_divisor') {
                $divisor = (float) ($config['fixed_divisor'] ?? 0);
                if ($divisor <= 0) {
                    $this->fail('proration_policy', 'School fixed divisor must be greater than zero.');
                }
                return min(1, $eligibleDays / $divisor);
            }

            return min(1, $eligibleDays / max(1, $periodDays));
        }

        $this->fail('proration_policy', 'Unsupported payroll proration policy.');
    }

    private function workingDays(CarbonImmutable $start, CarbonImmutable $end): int
    {
        $days = 0;

        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            if (! $date->isWeekend()) {
                $days++;
            }
        }

        return $days;
    }

    private function unpaidLeaveDays(
        HrmEmployee $employee,
        CarbonImmutable $start,
        CarbonImmutable $end,
    ): float {
        $requests = HrmLeaveRequest::query()
            ->with('leaveType')
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'completed'])
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $start->toDateString())
            ->get();

        $days = 0.0;

        foreach ($requests as $request) {
            $leaveType = $request->leaveType;

            if (! $leaveType || $leaveType->is_paid) {
                continue;
            }

            $leaveStart = CarbonImmutable::parse($request->starts_on)->max($start);
            $leaveEnd = CarbonImmutable::parse($request->ends_on)->min($end);

            if ($leaveEnd->lt($leaveStart)) {
                continue;
            }

            $days += app(HrmLeaveService::class)->calculateDays(
                $leaveStart->toDateString(),
                $leaveEnd->toDateString(),
                $leaveType,
            );
        }

        return $days;
    }

    private function resolveBasis(string $basis, float $basic, float $earnings): float
    {
        return match ($basis) {
            'basic_salary' => $basic,
            'gross_salary', 'gross_to_date' => $basic + $earnings,
            'earnings_to_date' => $earnings,
            default => $this->invalidBasis($basis),
        };
    }

    private function unsupportedCalculation(): never
    {
        $this->fail('salary_component', 'Unsupported salary component calculation type.');
    }

    private function invalidBasis(string $basis): never
    {
        $this->fail('salary_component', "Unsupported salary calculation basis: {$basis}");
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => __($message),
        ]);
    }
}
