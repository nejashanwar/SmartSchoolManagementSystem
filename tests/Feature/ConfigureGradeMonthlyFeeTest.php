<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Grade;
use App\Models\GradeMonthlyFee;
use App\Models\User;
use App\Services\ConfigureGradeMonthlyFee;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ConfigureGradeMonthlyFeeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createAcademicYear(): AcademicYear
    {
        return AcademicYear::query()->create([
            'name' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);
    }

    private function createGrade(): Grade
    {
        return Grade::query()->create([
            'name' => 'Grade 1',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'monthly_amount' => '500.00',
            'effective_from' => '2026-09-01',
            'effective_until' => '2026-12-31',
        ], $overrides);
    }

    public function test_admin_can_configure_a_grade_monthly_fee(): void
    {
        $year = $this->createAcademicYear();
        $grade = $this->createGrade();
        $admin = User::factory()->create();

        $this->actingAs($admin);

        $fee = app(ConfigureGradeMonthlyFee::class)->handle(
            $grade,
            $year,
            $this->validData(),
        );

        $this->assertDatabaseHas('grade_monthly_fees', [
            'id' => $fee->id,
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'created_by' => $admin->id,
        ]);

        $this->assertSame('500.00', $fee->fresh()->monthly_amount);
        $this->assertSame('2026-09-01', $fee->fresh()->effective_from->toDateString());
        $this->assertSame('2026-12-31', $fee->fresh()->effective_until->toDateString());

        $this->assertDatabaseHas('audit_events', [
            'event' => 'grade_monthly_fee.configured',
            'subject_type' => $fee->getMorphClass(),
            'subject_id' => $fee->id,
            'causer_id' => $admin->id,
        ]);
    }

    public function test_fee_amount_must_be_greater_than_zero(): void
    {
        $this->expectException(ValidationException::class);

        app(ConfigureGradeMonthlyFee::class)->handle(
            $this->createGrade(),
            $this->createAcademicYear(),
            $this->validData(['monthly_amount' => '0.00']),
        );
    }

    public function test_fee_start_date_must_be_first_day_of_month(): void
    {
        $this->expectException(ValidationException::class);

        app(ConfigureGradeMonthlyFee::class)->handle(
            $this->createGrade(),
            $this->createAcademicYear(),
            $this->validData(['effective_from' => '2026-09-15']),
        );
    }

    public function test_fee_end_date_must_be_last_day_of_month(): void
    {
        $this->expectException(ValidationException::class);

        app(ConfigureGradeMonthlyFee::class)->handle(
            $this->createGrade(),
            $this->createAcademicYear(),
            $this->validData(['effective_until' => '2026-12-15']),
        );
    }

    public function test_fee_period_cannot_overlap_an_existing_period(): void
    {
        $year = $this->createAcademicYear();
        $grade = $this->createGrade();

        app(ConfigureGradeMonthlyFee::class)->handle(
            $grade,
            $year,
            $this->validData(),
        );

        try {
            app(ConfigureGradeMonthlyFee::class)->handle(
                $grade,
                $year,
                $this->validData([
                    'monthly_amount' => '600.00',
                    'effective_from' => '2026-12-01',
                    'effective_until' => '2027-01-31',
                ]),
            );

            $this->fail('An overlapping fee period should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('effective_from', $exception->errors());
        }

        $this->assertDatabaseCount('grade_monthly_fees', 1);
    }

    public function test_adjacent_fee_periods_are_allowed_without_changing_old_fee(): void
    {
        $year = $this->createAcademicYear();
        $grade = $this->createGrade();

        $firstFee = app(ConfigureGradeMonthlyFee::class)->handle(
            $grade,
            $year,
            $this->validData(),
        );

        $secondFee = app(ConfigureGradeMonthlyFee::class)->handle(
            $grade,
            $year,
            $this->validData([
                'monthly_amount' => '600.00',
                'effective_from' => '2027-01-01',
                'effective_until' => '2027-06-30',
            ]),
        );

        $this->assertSame('500.00', $firstFee->fresh()->monthly_amount);
        $this->assertSame('2026-12-31', $firstFee->fresh()->effective_until->toDateString());
        $this->assertSame('600.00', $secondFee->monthly_amount);

        $this->assertDatabaseCount('grade_monthly_fees', 2);
        $this->assertDatabaseCount('audit_events', 2);
    }

    public function test_fee_period_must_be_inside_academic_year(): void
    {
        $this->expectException(ValidationException::class);

        app(ConfigureGradeMonthlyFee::class)->handle(
            $this->createGrade(),
            $this->createAcademicYear(),
            $this->validData([
                'effective_from' => '2026-08-01',
                'effective_until' => '2026-08-31',
            ]),
        );
    }

    public function test_open_ended_fee_period_blocks_later_overlapping_period(): void
    {
        $year = $this->createAcademicYear();
        $grade = $this->createGrade();

        app(ConfigureGradeMonthlyFee::class)->handle(
            $grade,
            $year,
            $this->validData(['effective_until' => null]),
        );

        try {
            app(ConfigureGradeMonthlyFee::class)->handle(
                $grade,
                $year,
                $this->validData([
                    'effective_from' => '2027-01-01',
                    'effective_until' => '2027-06-30',
                ]),
            );

            $this->fail('An open-ended fee period must block overlapping periods.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('effective_from', $exception->errors());
        }

        $this->assertDatabaseCount('grade_monthly_fees', 1);
    }
}
