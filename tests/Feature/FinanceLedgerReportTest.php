<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use App\Services\GeneralLedgerService;
use App\Services\TrialBalanceService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FinanceLedgerReportTest extends TestCase
{
    use LazilyRefreshDatabase;

    private User $actor;
    private FiscalYear $year;
    private int $number = 1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor = User::factory()->create();

        $this->year = FiscalYear::query()->create([
            'name' => 'Ledger FY 2026',
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $this->actor->id,
        ]);
    }

    private function account(
        string $code,
        string $name,
        string $type,
        array $extra = [],
    ): ChartOfAccount {
        return ChartOfAccount::query()->create(array_replace([
            'code' => $code,
            'name' => $name,
            'account_type' => $type,
            'is_group' => false,
            'is_active' => true,
        ], $extra));
    }

    private function journal(
        string $date,
        array $lines,
        string $status = JournalEntry::STATUS_POSTED,
    ): JournalEntry {
        $entry = JournalEntry::query()->create([
            'entry_number' => 'TEST-JE-' . $this->number++,
            'fiscal_year_id' => $this->year->id,
            'entry_date' => $date,
            'description' => 'Finance report test',
            'status' => $status,
            'created_by' => $this->actor->id,
        ]);

        foreach ($lines as $index => $line) {
            JournalEntryLine::query()->create([
                'journal_entry_id' => $entry->id,
                'line_number' => $index + 1,
                'chart_of_account_id' => $line[0]->id,
                'debit' => $line[1],
                'credit' => $line[2],
            ]);
        }

        return $entry;
    }

    public function test_general_ledger_calculates_opening_and_running_balances(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $capital = $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY);
        $payable = $this->account('2000', 'Payables', ChartOfAccount::TYPE_LIABILITY);

        // Opening balance: 1,000 debit.
        $this->journal('2026-01-10', [
            [$cash, '1000.00', '0.00'],
            [$capital, '0.00', '1000.00'],
        ]);

        // Period transactions: credit 100, then debit 200.
        $this->journal('2026-02-10', [
            [$payable, '100.00', '0.00'],
            [$cash, '0.00', '100.00'],
        ]);

        $this->journal('2026-03-10', [
            [$cash, '200.00', '0.00'],
            [$capital, '0.00', '200.00'],
        ]);

        // Draft must not affect the ledger.
        $this->journal('2026-03-15', [
            [$cash, '900.00', '0.00'],
            [$capital, '0.00', '900.00'],
        ], JournalEntry::STATUS_DRAFT);

        $report = app(GeneralLedgerService::class)->generate(
            $cash,
            '2026-02-01',
            '2026-03-31',
            $this->year->id,
        );

        $this->assertSame('1000.00', $report['opening_balance']);
        $this->assertSame('200.00', $report['period_debit']);
        $this->assertSame('100.00', $report['period_credit']);
        $this->assertSame('1100.00', $report['closing_balance']);
        $this->assertCount(2, $report['transactions']);
        $this->assertSame('900.00', $report['transactions'][0]['running_balance']);
        $this->assertSame('1100.00', $report['transactions'][1]['running_balance']);
    }

    public function test_general_ledger_uses_credit_normal_balance_for_liabilities(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $payable = $this->account('2000', 'Payables', ChartOfAccount::TYPE_LIABILITY);

        $this->journal('2026-04-01', [
            [$cash, '500.00', '0.00'],
            [$payable, '0.00', '500.00'],
        ]);

        $report = app(GeneralLedgerService::class)->generate(
            $payable,
            '2026-01-01',
            '2026-12-31',
            $this->year->id,
        );

        $this->assertSame('500.00', $report['closing_balance']);
        $this->assertSame('normal', $report['closing_balance_side']);
        $this->assertSame('500.00', $report['transactions'][0]['running_balance']);
    }

    public function test_trial_balance_includes_only_posted_active_postable_accounts(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $capital = $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY);
        $payable = $this->account('2000', 'Payables', ChartOfAccount::TYPE_LIABILITY);
        $revenue = $this->account('4000', 'Revenue', ChartOfAccount::TYPE_REVENUE);
        $expense = $this->account('5000', 'Expense', ChartOfAccount::TYPE_EXPENSE);

        $this->account('6000', 'Inactive', ChartOfAccount::TYPE_ASSET, [
            'is_active' => false,
        ]);
        $this->account('7000', 'Group', ChartOfAccount::TYPE_ASSET, [
            'is_group' => true,
        ]);

        $this->journal('2026-01-10', [
            [$cash, '1000.00', '0.00'],
            [$capital, '0.00', '1000.00'],
        ]);
        $this->journal('2026-02-10', [
            [$payable, '100.00', '0.00'],
            [$cash, '0.00', '100.00'],
        ]);
        $this->journal('2026-03-10', [
            [$cash, '200.00', '0.00'],
            [$revenue, '0.00', '200.00'],
        ]);
        $this->journal('2026-04-10', [
            [$expense, '50.00', '0.00'],
            [$cash, '0.00', '50.00'],
        ]);

        // Draft is excluded.
        $this->journal('2026-05-10', [
            [$cash, '900.00', '0.00'],
            [$capital, '0.00', '900.00'],
        ], JournalEntry::STATUS_DRAFT);

        $report = app(TrialBalanceService::class)->generate(
            '2026-12-31',
            $this->year->id,
        );

        $this->assertCount(5, $report['accounts']);
        $this->assertSame('1200.00', $report['total_debit']);
        $this->assertSame('1200.00', $report['total_credit']);
        $this->assertTrue($report['is_balanced']);
        $this->assertSame('0.00', $report['difference']);

        $cashRow = collect($report['accounts'])->firstWhere(
            'account_id',
            $cash->id,
        );
        $payableRow = collect($report['accounts'])->firstWhere(
            'account_id',
            $payable->id,
        );

        $this->assertSame('1050.00', $cashRow['debit_balance']);
        $this->assertSame('100.00', $payableRow['debit_balance']);
        $this->assertSame('0.00', $payableRow['credit_balance']);
    }

    public function test_trial_balance_excludes_entries_after_selected_date(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $capital = $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY);

        $this->journal('2026-02-01', [
            [$cash, '250.00', '0.00'],
            [$capital, '0.00', '250.00'],
        ]);

        $this->journal('2026-08-01', [
            [$cash, '750.00', '0.00'],
            [$capital, '0.00', '750.00'],
        ]);

        $report = app(TrialBalanceService::class)->generate(
            '2026-06-30',
            $this->year->id,
        );

        $this->assertSame('250.00', $report['total_debit']);
        $this->assertSame('250.00', $report['total_credit']);
        $this->assertTrue($report['is_balanced']);
    }
}
