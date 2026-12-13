<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BalanceSheetService
{
    /**
     * Balances are cumulative across all fiscal years up to the date.
     * Revenue less expenses is included in equity as accumulated earnings.
     */
    public function generate(string $asOfDate): array
    {
        $date = Carbon::parse($asOfDate)->toDateString();

        $totals = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id',
            )
            ->where('journal_entries.status', JournalEntry::STATUS_POSTED)
            ->whereDate('journal_entries.entry_date', '<=', $date)
            ->selectRaw('
                journal_entry_lines.chart_of_account_id as account_id,
                COALESCE(SUM(journal_entry_lines.debit), 0) as debit_total,
                COALESCE(SUM(journal_entry_lines.credit), 0) as credit_total
            ')
            ->groupBy('journal_entry_lines.chart_of_account_id')
            ->get()
            ->keyBy('account_id');

        $accounts = ChartOfAccount::query()
            ->where('is_active', true)
            ->where('is_group', false)
            ->whereIn('account_type', [
                ChartOfAccount::TYPE_ASSET,
                ChartOfAccount::TYPE_LIABILITY,
                ChartOfAccount::TYPE_EQUITY,
                ChartOfAccount::TYPE_REVENUE,
                ChartOfAccount::TYPE_EXPENSE,
            ])
            ->orderBy('code')
            ->get();

        $sections = [
            'assets' => [],
            'liabilities' => [],
            'equity' => [],
        ];

        $totalsByType = [
            ChartOfAccount::TYPE_ASSET => 0,
            ChartOfAccount::TYPE_LIABILITY => 0,
            ChartOfAccount::TYPE_EQUITY => 0,
            ChartOfAccount::TYPE_REVENUE => 0,
            ChartOfAccount::TYPE_EXPENSE => 0,
        ];

        foreach ($accounts as $account) {
            $accountTotals = $totals->get($account->id);

            $debit = $this->toCents($accountTotals->debit_total ?? 0);
            $credit = $this->toCents($accountTotals->credit_total ?? 0);

            $debitNormal = in_array($account->account_type, [
                ChartOfAccount::TYPE_ASSET,
                ChartOfAccount::TYPE_EXPENSE,
            ], true);

            $balance = $debitNormal
                ? $debit - $credit
                : $credit - $debit;

            $totalsByType[$account->account_type] += $balance;

            $sectionKey = match ($account->account_type) {
                ChartOfAccount::TYPE_ASSET => 'assets',
                ChartOfAccount::TYPE_LIABILITY => 'liabilities',
                ChartOfAccount::TYPE_EQUITY => 'equity',
                default => null,
            };

            if ($sectionKey !== null) {
                $sections[$sectionKey][] = [
                    'account_id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'balance' => $this->money($balance),
                    'balance_side' => $balance < 0 ? 'opposite' : (
                        $balance > 0 ? 'normal' : 'zero'
                    ),
                ];
            }
        }

        $assets = $totalsByType[ChartOfAccount::TYPE_ASSET];
        $liabilities = $totalsByType[ChartOfAccount::TYPE_LIABILITY];
        $equity = $totalsByType[ChartOfAccount::TYPE_EQUITY];

        $revenue = $totalsByType[ChartOfAccount::TYPE_REVENUE];
        $expenses = $totalsByType[ChartOfAccount::TYPE_EXPENSE];

        $accumulatedNetIncome = $revenue - $expenses;
        $equityIncludingEarnings = $equity + $accumulatedNetIncome;
        $liabilitiesAndEquity = $liabilities + $equityIncludingEarnings;

        return [
            'as_of_date' => $date,
            'assets' => $sections['assets'],
            'liabilities' => $sections['liabilities'],
            'equity_accounts' => $sections['equity'],
            'total_assets' => $this->money($assets),
            'total_liabilities' => $this->money($liabilities),
            'total_equity_accounts' => $this->money($equity),
            'accumulated_net_income' => $this->money($accumulatedNetIncome),
            'total_equity' => $this->money($equityIncludingEarnings),
            'total_liabilities_and_equity' => $this->money($liabilitiesAndEquity),
            'is_balanced' => $assets === $liabilitiesAndEquity,
            'difference' => $this->money(abs($assets - $liabilitiesAndEquity)),
        ];
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
