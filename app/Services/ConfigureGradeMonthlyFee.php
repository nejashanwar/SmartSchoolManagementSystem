<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Grade;
use App\Models\GradeMonthlyFee;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ConfigureGradeMonthlyFee
{
    public function handle(
        Grade $grade,
        AcademicYear $academicYear,
        array $data,
    ): GradeMonthlyFee {
        $validated = Validator::make($data, [
            'monthly_amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:99999999.99',
            ],
            'effective_from' => [
                'required',
                'date_format:Y-m-d',
            ],
            'effective_until' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:effective_from',
            ],
        ])->validate();

        $effectiveFrom = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $validated['effective_from'],
        );

        $effectiveUntil = filled($validated['effective_until'] ?? null)
            ? CarbonImmutable::createFromFormat('!Y-m-d', $validated['effective_until'])
            : null;

        if ($effectiveFrom->day !== 1) {
            throw ValidationException::withMessages([
                'effective_from' => 'The fee must become effective on the first day of a month.',
            ]);
        }

        if ($effectiveUntil !== null && ! $effectiveUntil->isLastOfMonth()) {
            throw ValidationException::withMessages([
                'effective_until' => 'The fee must end on the last day of a month.',
            ]);
        }

        return DB::transaction(function () use (
            $grade,
            $academicYear,
            $validated,
            $effectiveFrom,
            $effectiveUntil,
        ): GradeMonthlyFee {
            // Lock the academic year to serialize fee configuration changes.
            $lockedYear = AcademicYear::query()
                ->lockForUpdate()
                ->findOrFail($academicYear->getKey());

            $lockedGrade = Grade::query()->findOrFail($grade->getKey());

            if (
                $lockedYear->starts_on !== null
                && $effectiveFrom->toDateString() < $lockedYear->starts_on->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'effective_from' => 'The fee effective date cannot be before the academic year starts.',
                ]);
            }

            if (
                $lockedYear->ends_on !== null
                && (
                    $effectiveFrom->toDateString() > $lockedYear->ends_on->toDateString()
                    || ($effectiveUntil !== null
                        && $effectiveUntil->toDateString() > $lockedYear->ends_on->toDateString())
                )
            ) {
                throw ValidationException::withMessages([
                    'effective_until' => 'The fee period must be within the academic year.',
                ]);
            }

            $overlap = GradeMonthlyFee::query()
                ->where('grade_id', $lockedGrade->getKey())
                ->where('academic_year_id', $lockedYear->getKey())
                ->whereDate(
                    'effective_from',
                    '<=',
                    $effectiveUntil?->toDateString() ?? '9999-12-31',
                )
                ->where(function ($query) use ($effectiveFrom): void {
                    $query
                        ->whereNull('effective_until')
                        ->orWhereDate(
                            'effective_until',
                            '>=',
                            $effectiveFrom->toDateString(),
                        );
                })
                ->exists();

            if ($overlap) {
                throw ValidationException::withMessages([
                    'effective_from' => 'This fee period overlaps an existing fee period for this grade and academic year.',
                ]);
            }

            $fee = GradeMonthlyFee::query()->create([
                'grade_id' => $lockedGrade->getKey(),
                'academic_year_id' => $lockedYear->getKey(),
                'monthly_amount' => $validated['monthly_amount'],
                'effective_from' => $effectiveFrom->toDateString(),
                'effective_until' => $effectiveUntil?->toDateString(),
                'created_by' => auth()->id(),
            ]);

            AuditEvent::record('grade_monthly_fee.configured', $fee, [
                'grade_id' => $lockedGrade->getKey(),
                'academic_year_id' => $lockedYear->getKey(),
                'monthly_amount' => $validated['monthly_amount'],
                'effective_from' => $effectiveFrom->toDateString(),
                'effective_until' => $effectiveUntil?->toDateString(),
            ]);

            return $fee;
        });
    }
}
