<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\AccountingPeriod;
use App\Models\FiscalYear;
use App\Models\User;
use App\Services\AccountingPeriodService;
use App\Services\FiscalYearService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FiscalYearServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_can_create_an_independent_fiscal_year(): void
    {
        $actor = User::factory()->create();

        $year = app(FiscalYearService::class)->create($actor, [
            'name' => 'FY 2026/2027',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
            'notes' => 'First finance year',
        ]);

        $this->assertSame('FY 2026/2027', $year->name);
        $this->assertSame('2026-07-01', $year->starts_on->toDateString());
        $this->assertSame('2027-06-30', $year->ends_on->toDateString());
        $this->assertSame(FiscalYear::STATUS_OPEN, $year->status);
        $this->assertSame($actor->id, $year->created_by);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.fiscal_year.created',
            'module' => 'Finance Management',
            'subject_type' => FiscalYear::class,
            'subject_id' => $year->id,
            'causer_id' => $actor->id,
        ]);
    }

    public function test_overlapping_fiscal_year_dates_are_rejected(): void
    {
        $actor = User::factory()->create();
        $service = app(FiscalYearService::class);

        $service->create($actor, [
            'name' => 'FY 2026',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
        ]);

        try {
            $service->create($actor, [
                'name' => 'FY 2027 Overlap',
                'starts_on' => '2027-01-01',
                'ends_on' => '2027-12-31',
            ]);

            $this->fail('Overlapping fiscal years must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('starts_on', $exception->errors());
        }

        $this->assertDatabaseCount('fiscal_years', 1);
    }

    public function test_fiscal_year_end_date_cannot_be_before_start_date(): void
    {
        $actor = User::factory()->create();

        try {
            app(FiscalYearService::class)->create($actor, [
                'name' => 'Invalid FY',
                'starts_on' => '2027-06-30',
                'ends_on' => '2026-07-01',
            ]);

            $this->fail('An end date before the start date must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ends_on', $exception->errors());
        }

        $this->assertDatabaseCount('fiscal_years', 0);
    }

    public function test_admin_can_close_an_open_fiscal_year(): void
    {
        $actor = User::factory()->create();
        $year = $this->prepareCloseableFiscalYear($actor);

        $closed = app(FiscalYearService::class)->close($year, $actor);

        $this->assertSame(FiscalYear::STATUS_CLOSED, $closed->status);
        $this->assertSame($actor->id, $closed->closed_by);
        $this->assertNotNull($closed->closed_at);

        $this->assertDatabaseHas('accounting_periods', [
            'fiscal_year_id' => $year->id,
            'period_number' => 12,
            'status' => AccountingPeriod::STATUS_CLOSED,
            'closed_by' => $actor->id,
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.fiscal_year.closed',
            'module' => 'Finance Management',
            'subject_id' => $year->id,
        ]);
    }

    public function test_closed_fiscal_year_cannot_be_closed_again(): void
    {
        $actor = User::factory()->create();
        $year = $this->prepareCloseableFiscalYear($actor);
        $service = app(FiscalYearService::class);

        $closed = $service->close($year, $actor);

        try {
            $service->close($closed, $actor);
            $this->fail('A closed fiscal year cannot be closed again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseCount('fiscal_years', 2);
    }

    private function prepareCloseableFiscalYear(User $actor): FiscalYear
    {
        $service = app(FiscalYearService::class);

        $year = $service->create($actor, [
            'name' => 'FY To Close',
            'starts_on' => '2026-07-01',
            'ends_on' => '2027-06-30',
        ]);

        $nextYear = $service->create($actor, [
            'name' => 'Following FY',
            'starts_on' => '2027-07-01',
            'ends_on' => '2028-06-30',
        ]);

        $periodService = app(AccountingPeriodService::class);
        $periods = $periodService->generateForFiscalYear($year, $actor);
        $periodService->generateForFiscalYear($nextYear, $actor);

        // The final period remains open for the fiscal-year closing journal.
        foreach (array_slice($periods, 0, -1) as $period) {
            $periodService->close($period, $actor);
        }

        $this->assertCount(12, $periods);

        return $year->refresh();
    }
}
