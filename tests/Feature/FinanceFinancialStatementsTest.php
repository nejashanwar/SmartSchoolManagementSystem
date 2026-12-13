<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use App\Services\BalanceSheetService;
use App\Services\IncomeStatementService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FinanceFinancialStatementsTest extends TestCase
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
            'name' => 'Statements FY 2026',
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
            'entry_number' => 'TEST-ST-' . $this->number++,
            'fiscal_year_id' => $this->year->id,
            'entry_date' => $date,
            'description' => 'Financial statement test',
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

    public function test_income_statement_calculates_revenue_expenses_and_net_income(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $capital = $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY);
        $tuition = $this->account('4100', 'Tuition Revenue', ChartOfAccount::TYPE_REVENUE);
        $salary = $this->account('5100', 'Salary Expense', ChartOfAccount::TYPE_EXPENSE);
        $utilities = $this->account('5200', 'Utilities Expense', ChartOfAccount::TYPE_EXPENSE);

        $this->journal('2026-01-10', [
            [$cash, '5000.00', '0.00'],
            [$capital, '0.00', '5000.00'],
        ]);

        $this->journal('2026-02-10', [
            [$cash, '2000.00', '0.00'],
            [$tuition, '0.00', '2000.00'],
        ]);

        $this->journal('2026-03-10', [
            [$salary, '800.00', '0.00'],
            [$cash, '0.00', '800.00'],
        ]);

        $this->journal('2026-04-10', [
            [$utilities, '200.00', '0.00'],
            [$cash, '0.00', '200.00'],
        ]);

        // Draft revenue must not be included.
        $this->journal('2026-05-10', [
            [$cash, '900.00', '0.00'],
            [$tuition, '0.00', '900.00'],
        ], JournalEntry::STATUS_DRAFT);

        $report = app(IncomeStatementService::class)->generate(
            '2026-01-01',
            '2026-12-31',
            $this->year->id,
        );

        $this->assertSame('2000.00', $report['total_revenue']);
        $this->assertSame('1000.00', $report['total_expenses']);
        $this->assertSame('1000.00', $report['net_income']);
        $this->assertSame('profit', $report['result']);
        $this->assertCount(1, $report['revenue_accounts']);
        $this->assertCount(2, $report['expense_accounts']);
    }

    public function test_income_statement_excludes_transactions_outside_selected_period(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $revenue = $this->account('4100', 'Tuition Revenue', ChartOfAccount::TYPE_REVENUE);

        $this->journal('2026-02-01', [
            [$cash, '500.00', '0.00'],
            [$revenue, '0.00', '500.00'],
        ]);

        $this->journal('2026-08-01', [
            [$cash, '700.00', '0.00'],
            [$revenue, '0.00', '700.00'],
        ]);

        $report = app(IncomeStatementService::class)->generate(
            '2026-01-01',
            '2026-06-30',
            $this->year->id,
        );

        $this->assertSame('500.00', $report['total_revenue']);
        $this->assertSame('0.00', $report['total_expenses']);
        $this->assertSame('500.00', $report['net_income']);
    }

    public function test_balance_sheet_includes_accumulated_net_income_in_equity(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $capital = $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY);
        $payable = $this->account('2100', 'Accounts Payable', ChartOfAccount::TYPE_LIABILITY);
        $revenue = $this->account('4100', 'Tuition Revenue', ChartOfAccount::TYPE_REVENUE);
        $expense = $this->account('5100', 'Salary Expense', ChartOfAccount::TYPE_EXPENSE);

        // Capital contribution.
        $this->journal('2026-01-10', [
            [$cash, '5000.00', '0.00'],
            [$capital, '0.00', '5000.00'],
        ]);

        // Revenue earned.
        $this->journal('2026-02-10', [
            [$cash, '2000.00', '0.00'],
            [$revenue, '0.00', '2000.00'],
        ]);

        // Expense paid.
        $this->journal('2026-03-10', [
            [$expense, '500.00', '0.00'],
            [$cash, '0.00', '500.00'],
        ]);

        // Liability incurred.
        $this->journal('2026-04-10', [
            [$cash, '300.00', '0.00'],
            [$payable, '0.00', '300.00'],
        ]);

        $report = app(BalanceSheetService::class)->generate('2026-12-31');

        $this->assertTrue(
            collect($report['assets'])->contains(
                fn (array $account): bool => $account['name'] === 'Cash'
            ),
            'The Cash asset account must appear in the assets section.'
        );

        $this->assertTrue(
            collect($report['liabilities'])->contains(
                fn (array $account): bool => $account['name'] === 'Accounts Payable'
            ),
            'The Accounts Payable account must appear in the liabilities section.'
        );

        $this->assertTrue(
            collect($report['equity_accounts'])->contains(
                fn (array $account): bool => $account['name'] === 'Capital'
            ),
            'The Capital account must appear in the equity section.'
        );

        $this->assertSame('6800.00', $report['total_assets']);
        $this->assertSame('300.00', $report['total_liabilities']);
        $this->assertSame('5000.00', $report['total_equity_accounts']);
        $this->assertSame('1500.00', $report['accumulated_net_income']);
        $this->assertSame('6500.00', $report['total_equity']);
        $this->assertSame('6800.00', $report['total_liabilities_and_equity']);
        $this->assertTrue($report['is_balanced']);
        $this->assertSame('0.00', $report['difference']);
    }

    public function test_balance_sheet_is_cumulative_and_excludes_unposted_entries(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET);
        $capital = $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY);
        $revenue = $this->account('4100', 'Revenue', ChartOfAccount::TYPE_REVENUE);

        $this->journal('2025-06-01', [
            [$cash, '1000.00', '0.00'],
            [$capital, '0.00', '1000.00'],
        ]);

        $this->journal('2026-02-01', [
            [$cash, '500.00', '0.00'],
            [$revenue, '0.00', '500.00'],
        ]);

        $this->journal('2026-03-01', [
            [$cash, '900.00', '0.00'],
            [$revenue, '0.00', '900.00'],
        ], JournalEntry::STATUS_DRAFT);

        $report = app(BalanceSheetService::class)->generate('2026-06-30');

        $this->assertSame('1500.00', $report['total_assets']);
        $this->assertSame('1000.00', $report['total_equity_accounts']);
        $this->assertSame('500.00', $report['accumulated_net_income']);
        $this->assertSame('1500.00', $report['total_liabilities_and_equity']);
        $this->assertTrue($report['is_balanced']);
    }
}
