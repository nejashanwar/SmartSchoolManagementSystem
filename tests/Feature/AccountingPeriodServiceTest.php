<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\AuditEvent;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\AccountingPeriodService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AccountingPeriodServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function createFiscalYear(User $actor): FiscalYear
    {
        return FiscalYear::query()->create([
            'name' => 'FY 2026 Test ' . uniqid(),
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $actor->id,
        ]);
    }

    private function createPeriods(User $actor): array
    {
        $year = $this->createFiscalYear($actor);

        $periods = app(AccountingPeriodService::class)
            ->generateForFiscalYear($year, $actor);

        return [$year, $periods];
    }

    private function createJournal(
        FiscalYear $year,
        User $actor,
        string $status,
        string $date = '2026-06-15',
    ): JournalEntry {
        $id = DB::table('journal_entries')->insertGetId([
            'entry_number' => 'JE-TEST-' . uniqid(),
            'fiscal_year_id' => $year->id,
            'entry_date' => $date,
            'description' => 'Accounting period test journal',
            'status' => $status,
            'created_by' => $actor->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return JournalEntry::query()->findOrFail($id);
    }

    public function test_monthly_period_generation_covers_the_entire_fiscal_year(): void
    {
        $actor = User::factory()->create();
        [$year, $periods] = $this->createPeriods($actor);

        $this->assertCount(12, $periods);
        $this->assertSame('2026-01-01', $periods[0]->starts_on->toDateString());
        $this->assertSame('2026-12-31', $periods[11]->ends_on->toDateString());

        $this->assertDatabaseCount('accounting_periods', 12);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.accounting_periods.generated',
            'module' => 'Finance Management',
            'subject_type' => FiscalYear::class,
            'subject_id' => $year->id,
            'causer_id' => $actor->id,
        ]);
    }

    public function test_existing_periods_cannot_be_generated_again(): void
    {
        $actor = User::factory()->create();
        [$year] = $this->createPeriods($actor);

        try {
            app(AccountingPeriodService::class)
                ->generateForFiscalYear($year, $actor);

            $this->fail('Existing accounting periods must not be generated again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('fiscal_year', $exception->errors());
        }

        $this->assertDatabaseCount('accounting_periods', 12);
    }

    public function test_open_period_can_be_closed_and_audit_is_recorded(): void
    {
        $actor = User::factory()->create();
        [, $periods] = $this->createPeriods($actor);
        $period = $periods[5];

        $closed = app(AccountingPeriodService::class)->close($period, $actor);

        $this->assertSame(AccountingPeriod::STATUS_CLOSED, $closed->status);
        $this->assertSame($actor->id, $closed->closed_by);
        $this->assertNotNull($closed->closed_at);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.accounting_period.closed',
            'module' => 'Finance Management',
            'subject_type' => AccountingPeriod::class,
            'subject_id' => $period->id,
            'causer_id' => $actor->id,
        ]);
    }

    public function test_period_cannot_be_closed_while_unfinalized_journals_exist(): void
    {
        foreach ([
            JournalEntry::STATUS_DRAFT,
            JournalEntry::STATUS_SUBMITTED,
            JournalEntry::STATUS_APPROVED,
        ] as $status) {
            $actor = User::factory()->create();
            [$year, $periods] = $this->createPeriods($actor);
            $period = $periods[5];

            $this->createJournal($year, $actor, $status);

            try {
                app(AccountingPeriodService::class)->close($period, $actor);
                $this->fail("A period containing a {$status} journal must not close.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('period', $exception->errors());
            }

            $this->assertDatabaseHas('accounting_periods', [
                'id' => $period->id,
                'status' => AccountingPeriod::STATUS_OPEN,
            ]);
        }
    }

    public function test_period_can_be_closed_when_all_journals_are_posted(): void
    {
        $actor = User::factory()->create();
        [$year, $periods] = $this->createPeriods($actor);
        $period = $periods[5];

        $this->createJournal(
            $year,
            $actor,
            JournalEntry::STATUS_POSTED,
        );

        $closed = app(AccountingPeriodService::class)->close($period, $actor);

        $this->assertSame(AccountingPeriod::STATUS_CLOSED, $closed->status);
    }

    public function test_closed_period_can_be_locked_and_audit_is_recorded(): void
    {
        $actor = User::factory()->create();
        [, $periods] = $this->createPeriods($actor);
        $service = app(AccountingPeriodService::class);

        $closed = $service->close($periods[5], $actor);
        $locked = $service->lock($closed, $actor);

        $this->assertSame(AccountingPeriod::STATUS_LOCKED, $locked->status);
        $this->assertSame($actor->id, $locked->locked_by);
        $this->assertNotNull($locked->locked_at);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.accounting_period.locked',
            'module' => 'Finance Management',
            'subject_type' => AccountingPeriod::class,
            'subject_id' => $closed->id,
            'causer_id' => $actor->id,
        ]);
    }

    public function test_open_period_cannot_be_locked_directly(): void
    {
        $actor = User::factory()->create();
        [, $periods] = $this->createPeriods($actor);

        try {
            app(AccountingPeriodService::class)->lock($periods[5], $actor);
            $this->fail('An open period cannot be locked directly.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('period', $exception->errors());
        }

        $this->assertDatabaseHas('accounting_periods', [
            'id' => $periods[5]->id,
            'status' => AccountingPeriod::STATUS_OPEN,
        ]);
    }

    public function test_closed_period_cannot_be_closed_again(): void
    {
        $actor = User::factory()->create();
        [, $periods] = $this->createPeriods($actor);
        $service = app(AccountingPeriodService::class);

        $closed = $service->close($periods[5], $actor);

        try {
            $service->close($closed, $actor);
            $this->fail('A closed period cannot be closed again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('period', $exception->errors());
        }
    }

    public function test_locked_period_cannot_be_locked_again(): void
    {
        $actor = User::factory()->create();
        [, $periods] = $this->createPeriods($actor);
        $service = app(AccountingPeriodService::class);

        $closed = $service->close($periods[5], $actor);
        $locked = $service->lock($closed, $actor);

        try {
            $service->lock($locked, $actor);
            $this->fail('A locked period cannot be locked again.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('period', $exception->errors());
        }
    }
}
