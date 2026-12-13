<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TrialBalanceService
{
    /**
     * Generate a trial balance using posted journal entries up to a date.
     *
     * Only active, postable accounts with posted activity on or before
     * the selected date are listed. Accounts with activity but a zero net
     * balance remain visible.
     */
    public function generate(
        string $asOfDate,
        ?int $fiscalYearId = null,
    ): array {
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
            ->orderBy('code')
            ->get();

        $rows = [];
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($accounts as $account) {
            $accountTotals = $totals->get($account->id);

            // Exclude accounts with no posted journal activity. Do not exclude
            // accounts whose posted debit and credit activity nets to zero.
            if ($accountTotals === null) {
                continue;
            }

            $debit = $this->toCents($accountTotals->debit_total ?? 0);
            $credit = $this->toCents($accountTotals->credit_total ?? 0);

            // Debit-normal accounts: Asset and Expense.
            // Credit-normal accounts: Liability, Equity and Revenue.
            $debitNormal = in_array($account->account_type, [
                ChartOfAccount::TYPE_ASSET,
                ChartOfAccount::TYPE_EXPENSE,
            ], true);

            $net = $debitNormal
                ? $debit - $credit
                : $credit - $debit;

            if ($debitNormal) {
                $debitBalance = max($net, 0);
                $creditBalance = max(-$net, 0);
            } else {
                $debitBalance = max(-$net, 0);
                $creditBalance = max($net, 0);
            }

            $totalDebit += $debitBalance;
            $totalCredit += $creditBalance;

            $rows[] = [
                'account_id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'account_type' => $account->account_type,
                'total_debit' => $this->money($debit),
                'total_credit' => $this->money($credit),
                'debit_balance' => $this->money($debitBalance),
                'credit_balance' => $this->money($creditBalance),
            ];
        }

        return [
            'as_of_date' => $date,
            'fiscal_year_id' => $fiscalYearId,
            'accounts' => $rows,
            'total_debit' => $this->money($totalDebit),
            'total_credit' => $this->money($totalCredit),
            'is_balanced' => $totalDebit === $totalCredit,
            'difference' => $this->money(abs($totalDebit - $totalCredit)),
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
