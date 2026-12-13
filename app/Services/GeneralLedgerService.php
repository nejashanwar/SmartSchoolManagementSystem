<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GeneralLedgerService
{
    /**
     * Return a posted-entries ledger for one account.
     *
     * Running balance is shown using the account's normal balance:
     * debit-normal accounts: debit - credit
     * credit-normal accounts: credit - debit
     */
    public function generate(
        ChartOfAccount $account,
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

        $baseQuery = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id',
            )
            ->where('journal_entry_lines.chart_of_account_id', $account->id)
            ->where('journal_entries.status', JournalEntry::STATUS_POSTED)
            ->when(
                $fiscalYearId,
                fn ($query) => $query->where(
                    'journal_entries.fiscal_year_id',
                    $fiscalYearId,
                ),
            );

        $openingTotals = (clone $baseQuery)
            ->where('journal_entries.entry_date', '<', $from)
            ->selectRaw('
                COALESCE(SUM(journal_entry_lines.debit), 0) as debit_total,
                COALESCE(SUM(journal_entry_lines.credit), 0) as credit_total
            ')
            ->first();

        $openingDebit = $this->toCents($openingTotals->debit_total ?? 0);
        $openingCredit = $this->toCents($openingTotals->credit_total ?? 0);

        $openingBalance = $this->normalBalance(
            $account,
            $openingDebit,
            $openingCredit,
        );

        $lines = (clone $baseQuery)
            ->whereBetween('journal_entries.entry_date', [$from, $to])
            ->select([
                'journal_entry_lines.id',
                'journal_entry_lines.line_number',
                'journal_entry_lines.description as line_description',
                'journal_entry_lines.debit',
                'journal_entry_lines.credit',
                'journal_entries.id as journal_entry_id',
                'journal_entries.entry_number',
                'journal_entries.entry_date',
                'journal_entries.description as journal_description',
                'journal_entries.reference',
            ])
            ->orderBy('journal_entries.entry_date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_entry_lines.line_number')
            ->get();

        $runningBalance = $openingBalance;
        $transactions = [];

        foreach ($lines as $line) {
            $debit = $this->toCents($line->debit);
            $credit = $this->toCents($line->credit);

            $runningBalance += $this->isDebitNormal($account)
                ? $debit - $credit
                : $credit - $debit;

            $transactions[] = [
                'journal_entry_id' => (int) $line->journal_entry_id,
                'entry_number' => $line->entry_number,
                'entry_date' => $line->entry_date,
                'reference' => $line->reference,
                'description' => $line->line_description
                    ?: $line->journal_description,
                'debit' => $this->money($debit),
                'credit' => $this->money($credit),
                'running_balance' => $this->money($runningBalance),
                'balance_side' => $this->balanceSide($runningBalance),
            ];
        }

        $periodDebit = 0;
        $periodCredit = 0;

        foreach ($transactions as $transaction) {
            $periodDebit += $this->toCents($transaction['debit']);
            $periodCredit += $this->toCents($transaction['credit']);
        }

        return [
            'account' => [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'account_type' => $account->account_type,
            ],
            'from_date' => $from,
            'to_date' => $to,
            'fiscal_year_id' => $fiscalYearId,
            'opening_balance' => $this->money($openingBalance),
            'opening_balance_side' => $this->balanceSide($openingBalance),
            'period_debit' => $this->money($periodDebit),
            'period_credit' => $this->money($periodCredit),
            'closing_balance' => $this->money($runningBalance),
            'closing_balance_side' => $this->balanceSide($runningBalance),
            'transactions' => $transactions,
        ];
    }

    private function isDebitNormal(ChartOfAccount $account): bool
    {
        return in_array($account->account_type, [
            ChartOfAccount::TYPE_ASSET,
            ChartOfAccount::TYPE_EXPENSE,
        ], true);
    }

    private function normalBalance(
        ChartOfAccount $account,
        int $debit,
        int $credit,
    ): int {
        return $this->isDebitNormal($account)
            ? $debit - $credit
            : $credit - $debit;
    }

    private function balanceSide(int $balance): string
    {
        return match (true) {
            $balance > 0 => 'normal',
            $balance < 0 => 'opposite',
            default => 'zero',
        };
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
