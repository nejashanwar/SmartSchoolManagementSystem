<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class IncomeStatementService
{
    public function generate(
        string $fromDate,
        string $toDate,
        ?int $fiscalYearId = null,
    ): array {
        $from = Carbon::parse($fromDate)->toDateString();
        $to = Carbon::parse($toDate)->toDateString();

        if ($from > $to) {
            throw new InvalidArgumentException(
                'The start date must not be after the end date.',
            );
        }

        $totals = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id',
            )
            ->where('journal_entries.status', JournalEntry::STATUS_POSTED)
            ->whereBetween('journal_entries.entry_date', [$from, $to])
            ->when(
                $fiscalYearId,
                fn ($query) => $query->where(
                    'journal_entries.fiscal_year_id',
                    $fiscalYearId,
                ),
            )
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
                ChartOfAccount::TYPE_REVENUE,
                ChartOfAccount::TYPE_EXPENSE,
            ])
            ->orderBy('code')
            ->get();

        $revenueRows = [];
        $expenseRows = [];
        $totalRevenue = 0;
        $totalExpenses = 0;

        foreach ($accounts as $account) {
            $accountTotals = $totals->get($account->id);

            $debit = $this->toCents($accountTotals->debit_total ?? 0);
            $credit = $this->toCents($accountTotals->credit_total ?? 0);

            if ($account->account_type === ChartOfAccount::TYPE_REVENUE) {
                $amount = $credit - $debit;
                $totalRevenue += $amount;

                $revenueRows[] = [
                    'account_id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'amount' => $this->money($amount),
                ];
            } else {
                $amount = $debit - $credit;
                $totalExpenses += $amount;

                $expenseRows[] = [
                    'account_id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'amount' => $this->money($amount),
                ];
            }
        }

        $netIncome = $totalRevenue - $totalExpenses;

        return [
            'from_date' => $from,
            'to_date' => $to,
            'fiscal_year_id' => $fiscalYearId,
            'revenue_accounts' => $revenueRows,
            'expense_accounts' => $expenseRows,
            'total_revenue' => $this->money($totalRevenue),
            'total_expenses' => $this->money($totalExpenses),
            'net_income' => $this->money($netIncome),
            'result' => $netIncome >= 0 ? 'profit' : 'loss',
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
