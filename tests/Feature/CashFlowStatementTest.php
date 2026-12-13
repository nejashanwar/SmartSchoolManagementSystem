<?php

namespace Tests\Feature;

use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use App\Services\CashFlowStatementService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CashFlowStatementTest extends TestCase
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
            'name' => 'Cash Flow FY 2026',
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
            'entry_number' => 'TEST-CF-' . $this->number++,
            'fiscal_year_id' => $this->year->id,
            'entry_date' => $date,
            'description' => 'Cash flow test journal',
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

    public function test_cash_flow_classifies_operating_investing_and_financing_movements(): void
    {
        $cash = $this->account('1000', 'Cash in Hand', ChartOfAccount::TYPE_ASSET, [
            'is_cash_account' => true,
        ]);

        $tuition = $this->account('4100', 'Tuition Revenue', ChartOfAccount::TYPE_REVENUE, [
            'cash_flow_category' => 'operating',
        ]);

        $equipment = $this->account('1500', 'School Equipment', ChartOfAccount::TYPE_ASSET, [
            'cash_flow_category' => 'investing',
        ]);

        $loan = $this->account('2200', 'Bank Loan', ChartOfAccount::TYPE_LIABILITY, [
            'cash_flow_category' => 'financing',
        ]);

        // Operating cash inflow.
        $this->journal('2026-02-01', [
            [$cash, '2000.00', '0.00'],
            [$tuition, '0.00', '2000.00'],
        ]);

        // Investing cash outflow.
        $this->journal('2026-03-01', [
            [$equipment, '500.00', '0.00'],
            [$cash, '0.00', '500.00'],
        ]);

        // Financing cash inflow.
        $this->journal('2026-04-01', [
            [$cash, '1000.00', '0.00'],
            [$loan, '0.00', '1000.00'],
        ]);

        $report = app(CashFlowStatementService::class)->generate(
            '2026-01-01',
            '2026-12-31',
            $this->year->id,
        );

        $this->assertSame('2000.00', $report['categories']['operating']['inflows']);
        $this->assertSame('0.00', $report['categories']['operating']['outflows']);
        $this->assertSame('2000.00', $report['categories']['operating']['net']);

        $this->assertSame('0.00', $report['categories']['investing']['inflows']);
        $this->assertSame('500.00', $report['categories']['investing']['outflows']);
        $this->assertSame('-500.00', $report['categories']['investing']['net']);

        $this->assertSame('1000.00', $report['categories']['financing']['inflows']);
        $this->assertSame('0.00', $report['categories']['financing']['outflows']);

        $this->assertSame('3000.00', $report['total_inflows']);
        $this->assertSame('500.00', $report['total_outflows']);
        $this->assertSame('2500.00', $report['net_change_in_cash']);
        $this->assertSame('2500.00', $report['closing_cash_balance']);
    }

    public function test_cash_to_cash_transfer_is_excluded_from_cash_flows(): void
    {
        $cash = $this->account('1000', 'Cash in Hand', ChartOfAccount::TYPE_ASSET, [
            'is_cash_account' => true,
        ]);

        $bank = $this->account('1100', 'Bank Account', ChartOfAccount::TYPE_ASSET, [
            'is_cash_account' => true,
        ]);

        $this->journal('2026-02-01', [
            [$bank, '800.00', '0.00'],
            [$cash, '0.00', '800.00'],
        ]);

        $report = app(CashFlowStatementService::class)->generate(
            '2026-01-01',
            '2026-12-31',
        );

        $this->assertSame('0.00', $report['total_inflows']);
        $this->assertSame('0.00', $report['total_outflows']);
        $this->assertSame('0.00', $report['net_change_in_cash']);
        $this->assertSame('0.00', $report['closing_cash_balance']);
        $this->assertCount(0, $report['transactions']);
    }

    public function test_unclassified_counter_accounts_are_visible_in_separate_section(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET, [
            'is_cash_account' => true,
        ]);

        $other = $this->account('2300', 'Other Liability', ChartOfAccount::TYPE_LIABILITY);

        $this->journal('2026-02-01', [
            [$cash, '350.00', '0.00'],
            [$other, '0.00', '350.00'],
        ]);

        $report = app(CashFlowStatementService::class)->generate(
            '2026-01-01',
            '2026-12-31',
        );

        $this->assertSame('350.00', $report['categories']['unclassified']['inflows']);
        $this->assertSame('350.00', $report['categories']['unclassified']['net']);
        $this->assertCount(1, $report['categories']['unclassified']['accounts']);
    }

    public function test_opening_cash_is_cumulative_and_draft_entries_are_excluded(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET, [
            'is_cash_account' => true,
        ]);

        $capital = $this->account('3000', 'Capital', ChartOfAccount::TYPE_EQUITY, [
            'cash_flow_category' => 'financing',
        ]);

        $tuition = $this->account('4100', 'Tuition Revenue', ChartOfAccount::TYPE_REVENUE, [
            'cash_flow_category' => 'operating',
        ]);

        $this->journal('2025-12-01', [
            [$cash, '1000.00', '0.00'],
            [$capital, '0.00', '1000.00'],
        ]);

        $this->journal('2026-02-01', [
            [$cash, '500.00', '0.00'],
            [$tuition, '0.00', '500.00'],
        ]);

        // Draft must not affect the report.
        $this->journal('2026-03-01', [
            [$cash, '900.00', '0.00'],
            [$tuition, '0.00', '900.00'],
        ], JournalEntry::STATUS_DRAFT);

        $report = app(CashFlowStatementService::class)->generate(
            '2026-01-01',
            '2026-12-31',
            $this->year->id,
        );

        $this->assertSame('1000.00', $report['opening_cash_balance']);
        $this->assertSame('500.00', $report['net_change_in_cash']);
        $this->assertSame('1500.00', $report['closing_cash_balance']);
        $this->assertSame('500.00', $report['total_inflows']);
    }

    public function test_multiple_cash_accounts_and_counter_categories_reconcile(): void
    {
        $cash = $this->account('1000', 'Cash', ChartOfAccount::TYPE_ASSET, [
            'is_cash_account' => true,
        ]);

        $bank = $this->account('1100', 'Bank', ChartOfAccount::TYPE_ASSET, [
            'is_cash_account' => true,
        ]);

        $tuition = $this->account('4100', 'Tuition Revenue', ChartOfAccount::TYPE_REVENUE, [
            'cash_flow_category' => 'operating',
        ]);

        $equipment = $this->account('1500', 'Equipment', ChartOfAccount::TYPE_ASSET, [
            'cash_flow_category' => 'investing',
        ]);

        // Cash increases by 300: 600 tuition inflow less 300 equipment outflow.
        $this->journal('2026-05-01', [
            [$cash, '600.00', '0.00'],
            [$bank, '0.00', '300.00'],
            [$tuition, '0.00', '600.00'],
            [$equipment, '300.00', '0.00'],
        ]);

        $report = app(CashFlowStatementService::class)->generate(
            '2026-01-01',
            '2026-12-31',
        );

        $this->assertSame('600.00', $report['categories']['operating']['inflows']);
        $this->assertSame('300.00', $report['categories']['investing']['outflows']);
        $this->assertSame('300.00', $report['net_change_in_cash']);
        $this->assertSame('300.00', $report['closing_cash_balance']);
    }
}
