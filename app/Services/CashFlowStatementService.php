<?php

namespace App\Services;

use App\Models\JournalEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class CashFlowStatementService
{
    private const CATEGORIES = [
        'operating',
        'investing',
        'financing',
        'unclassified',
    ];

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

        // Opening cash is cumulative across all fiscal years.
        // This ensures the opening balance is not lost when a new
        // fiscal year starts.
        $openingTotals = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id',
            )
            ->join(
                'chart_of_accounts',
                'chart_of_accounts.id',
                '=',
                'journal_entry_lines.chart_of_account_id',
            )
            ->where('journal_entries.status', JournalEntry::STATUS_POSTED)
            ->where('journal_entries.entry_date', '<', $from)
            ->where('chart_of_accounts.is_cash_account', true)
            ->selectRaw('
                COALESCE(SUM(journal_entry_lines.debit), 0) as debit_total,
                COALESCE(SUM(journal_entry_lines.credit), 0) as credit_total
            ')
            ->first();

        $openingCash = $this->toCents($openingTotals->debit_total ?? 0)
            - $this->toCents($openingTotals->credit_total ?? 0);

        $lines = DB::table('journal_entry_lines')
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id',
            )
            ->join(
                'chart_of_accounts',
                'chart_of_accounts.id',
                '=',
                'journal_entry_lines.chart_of_account_id',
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
            ->select([
                'journal_entries.id as journal_entry_id',
                'journal_entries.entry_number',
                'journal_entries.entry_date',
                'journal_entries.description as journal_description',
                'journal_entries.reference',
                'journal_entry_lines.id as line_id',
                'journal_entry_lines.line_number',
                'journal_entry_lines.description as line_description',
                'journal_entry_lines.debit',
                'journal_entry_lines.credit',
                'chart_of_accounts.id as account_id',
                'chart_of_accounts.code as account_code',
                'chart_of_accounts.name as account_name',
                'chart_of_accounts.is_cash_account',
                'chart_of_accounts.cash_flow_category',
            ])
            ->orderBy('journal_entries.entry_date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_entry_lines.line_number')
            ->get()
            ->groupBy('journal_entry_id');

        $categories = [];

        foreach (self::CATEGORIES as $category) {
            $categories[$category] = [
                'inflows' => 0,
                'outflows' => 0,
                'net' => 0,
                'accounts' => [],
            ];
        }

        $periodCashChange = 0;
        $transactions = [];

        foreach ($lines as $entryLines) {
            $cashLines = $entryLines->filter(
                fn ($line) => (bool) $line->is_cash_account,
            );

            // Ignore journals that do not affect cash or bank accounts.
            if ($cashLines->isEmpty()) {
                continue;
            }

            $cashMovement = 0;

            foreach ($cashLines as $line) {
                $cashMovement += $this->toCents($line->debit)
                    - $this->toCents($line->credit);
            }

            $counterMovement = 0;

            foreach ($entryLines->reject(
                fn ($line) => (bool) $line->is_cash_account,
            ) as $line) {
                $debit = $this->toCents($line->debit);
                $credit = $this->toCents($line->credit);

                // Counter-account credits explain cash inflows.
                // Counter-account debits explain cash outflows.
                $counterMovement += $credit - $debit;

                $category = in_array(
                    $line->cash_flow_category,
                    ['operating', 'investing', 'financing'],
                    true,
                )
                    ? $line->cash_flow_category
                    : 'unclassified';

                $key = (string) $line->account_id;

                if (! isset($categories[$category]['accounts'][$key])) {
                    $categories[$category]['accounts'][$key] = [
                        'account_id' => (int) $line->account_id,
                        'code' => $line->account_code,
                        'name' => $line->account_name,
                        'inflows' => 0,
                        'outflows' => 0,
                        'net' => 0,
                    ];
                }

                $categories[$category]['accounts'][$key]['inflows'] += $credit;
                $categories[$category]['accounts'][$key]['outflows'] += $debit;
                $categories[$category]['accounts'][$key]['net'] += $credit - $debit;

                $categories[$category]['inflows'] += $credit;
                $categories[$category]['outflows'] += $debit;
                $categories[$category]['net'] += $credit - $debit;

                if ($debit !== 0 || $credit !== 0) {
                    $transactions[] = [
                        'journal_entry_id' => (int) $line->journal_entry_id,
                        'entry_number' => $line->entry_number,
                        'entry_date' => $line->entry_date,
                        'reference' => $line->reference,
                        'description' => $line->line_description
                            ?: $line->journal_description,
                        'account_id' => (int) $line->account_id,
                        'account_code' => $line->account_code,
                        'account_name' => $line->account_name,
                        'category' => $category,
                        'inflow' => $this->money($credit),
                        'outflow' => $this->money($debit),
                        'net' => $this->money($credit - $debit),
                    ];
                }
            }

            // A posted balanced journal must reconcile cash movement
            // with the movement explained by its non-cash accounts.
            if ($counterMovement !== $cashMovement) {
                throw new LogicException(
                    'Cash flow reconciliation failed for journal '
                    . $entryLines->first()->entry_number . '.',
                );
            }

            $periodCashChange += $cashMovement;
        }

        $totalInflows = 0;
        $totalOutflows = 0;

        foreach ($categories as $category => &$values) {
            $values['inflows'] = $this->money($values['inflows']);
            $values['outflows'] = $this->money($values['outflows']);
            $values['net'] = $this->money($values['net']);

            foreach ($values['accounts'] as &$account) {
                $account['inflows'] = $this->money($account['inflows']);
                $account['outflows'] = $this->money($account['outflows']);
                $account['net'] = $this->money($account['net']);
            }
            unset($account);

            $values['accounts'] = array_values($values['accounts']);

            $totalInflows += $this->toCents($values['inflows']);
            $totalOutflows += $this->toCents($values['outflows']);
        }
        unset($values);

        $netChange = $periodCashChange;
        $closingCash = $openingCash + $netChange;

        if ($totalInflows - $totalOutflows !== $netChange) {
            throw new LogicException(
                'The cash flow statement does not reconcile with posted cash movements.',
            );
        }

        return [
            'from_date' => $from,
            'to_date' => $to,
            'fiscal_year_id' => $fiscalYearId,
            'opening_cash_balance' => $this->money($openingCash),
            'categories' => $categories,
            'total_inflows' => $this->money($totalInflows),
            'total_outflows' => $this->money($totalOutflows),
            'net_change_in_cash' => $this->money($netChange),
            'closing_cash_balance' => $this->money($closingCash),
            'transactions' => $transactions,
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
