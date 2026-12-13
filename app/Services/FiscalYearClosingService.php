<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FiscalYearClosingService
{
    public function close(FiscalYear $fiscalYear, User $actor): FiscalYear
    {
        return DB::transaction(function () use ($fiscalYear, $actor): FiscalYear {
            $year = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($fiscalYear->id);

            if (! $year->isOpen()) {
                throw ValidationException::withMessages([
                    'status' => 'This fiscal year is already closed.',
                ]);
            }

            $nextYear = FiscalYear::query()
                ->whereDate('starts_on', '>', $year->ends_on)
                ->orderBy('starts_on')
                ->lockForUpdate()
                ->first();

            if (! $nextYear) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'A following fiscal year must exist before this fiscal year can be closed.',
                ]);
            }

            if ($nextYear->starts_on->toDateString()
                !== $year->ends_on->copy()->addDay()->toDateString()) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'The following fiscal year must begin on the day immediately after this fiscal year ends.',
                ]);
            }

            if (! $nextYear->isOpen()) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'The following fiscal year must be open to receive opening balances.',
                ]);
            }

            $periods = AccountingPeriod::query()
                ->where('fiscal_year_id', $year->id)
                ->orderBy('period_number')
                ->lockForUpdate()
                ->get();

            if ($periods->isEmpty()) {
                throw ValidationException::withMessages([
                    'periods' => 'Accounting periods must be generated before fiscal year closing.',
                ]);
            }

            $lastPeriod = $periods->last();

            if ($lastPeriod->ends_on->toDateString() !== $year->ends_on->toDateString()) {
                throw ValidationException::withMessages([
                    'periods' => 'The final accounting period must end on the fiscal year end date.',
                ]);
            }

            foreach ($periods->slice(0, -1) as $period) {
                if (! in_array($period->status, [
                    AccountingPeriod::STATUS_CLOSED,
                    AccountingPeriod::STATUS_LOCKED,
                ], true)) {
                    throw ValidationException::withMessages([
                        'periods' => 'All accounting periods except the final period must be closed or locked before fiscal year closing.',
                    ]);
                }
            }

            if ($lastPeriod->status !== AccountingPeriod::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'periods' => 'The final accounting period must remain open until the closing journal is posted.',
                ]);
            }

            $nextPeriods = AccountingPeriod::query()
                ->where('fiscal_year_id', $nextYear->id)
                ->orderBy('period_number')
                ->lockForUpdate()
                ->get();

            if ($nextPeriods->isEmpty()
                || $nextPeriods->first()->starts_on->toDateString()
                    !== $nextYear->starts_on->toDateString()
                || $nextPeriods->first()->status !== AccountingPeriod::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'periods' => 'The following fiscal year must have an open first accounting period for opening balances.',
                ]);
            }

            $unfinalized = JournalEntry::query()
                ->where('fiscal_year_id', $year->id)
                ->whereIn('status', [
                    JournalEntry::STATUS_DRAFT,
                    JournalEntry::STATUS_SUBMITTED,
                    JournalEntry::STATUS_APPROVED,
                ])
                ->exists();

            if ($unfinalized) {
                throw ValidationException::withMessages([
                    'journal_entries' => 'Draft, submitted, or approved journal entries must be finalized before fiscal year closing.',
                ]);
            }

            $retainedEarnings = ChartOfAccount::query()
                ->where('code', '3900')
                ->where('account_type', ChartOfAccount::TYPE_EQUITY)
                ->where('normal_balance', 'credit')
                ->where('is_active', true)
                ->where('is_group', false)
                ->lockForUpdate()
                ->first();

            if (! $retainedEarnings) {
                throw ValidationException::withMessages([
                    'retained_earnings' => 'Active postable equity account 3900 – Accumulated Fund Balance / Retained Earnings is required.',
                ]);
            }

            $closingLines = $this->buildClosingLines($year, $retainedEarnings);

            if ($closingLines !== []) {
                $this->createPostedSystemJournal(
                    $year,
                    $actor,
                    $year->ends_on->toDateString(),
                    'Fiscal year closing – '.$year->name,
                    'fiscal_year_closing',
                    $year->id,
                    $closingLines,
                );
            }

            // Carry forward all balance-sheet accounts, including historical balances.
            $openingLines = $this->buildOpeningBalanceLines($year);

            if ($openingLines !== []) {
                $this->assertBalanced($openingLines);

                $this->createPostedSystemJournal(
                    $nextYear,
                    $actor,
                    $nextYear->starts_on->toDateString(),
                    'Opening balances brought forward from '.$year->name,
                    'fiscal_year_opening',
                    $year->id,
                    $openingLines,
                );
            }

            $lastPeriod->update([
                'status' => AccountingPeriod::STATUS_CLOSED,
                'closed_by' => $actor->id,
                'closed_at' => now(),
            ]);

            $year->update([
                'status' => FiscalYear::STATUS_CLOSED,
                'closed_by' => $actor->id,
                'closed_at' => now(),
            ]);

            AuditEvent::record(
                'finance.fiscal_year.closed',
                $year,
                [
                    'name' => $year->name,
                    'next_fiscal_year_id' => $nextYear->id,
                    'closing_journal_created' => $closingLines !== [],
                    'opening_journal_created' => $openingLines !== [],
                    'closing_date' => $year->ends_on->toDateString(),
                ],
                causer: $actor,
            );

            return $year->refresh();
        }, attempts: 5);
    }

    private function buildClosingLines(
        FiscalYear $year,
        ChartOfAccount $retainedEarnings,
    ): array {
        $balances = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->join('chart_of_accounts as a', 'a.id', '=', 'l.chart_of_account_id')
            ->where('j.fiscal_year_id', $year->id)
            ->where('j.status', JournalEntry::STATUS_POSTED)
            ->whereBetween('j.entry_date', [
                $year->starts_on->toDateString(),
                $year->ends_on->toDateString(),
            ])
            ->whereIn('a.account_type', [
                ChartOfAccount::TYPE_REVENUE,
                ChartOfAccount::TYPE_EXPENSE,
            ])
            ->selectRaw('
                a.id,
                a.code,
                a.name,
                a.account_type,
                SUM(l.debit) as debit_total,
                SUM(l.credit) as credit_total
            ')
            ->groupBy('a.id', 'a.code', 'a.name', 'a.account_type')
            ->orderBy('a.code')
            ->get();

        $lines = [];
        $debitTotal = 0;
        $creditTotal = 0;

        foreach ($balances as $balance) {
            $debit = $this->cents($balance->debit_total);
            $credit = $this->cents($balance->credit_total);

            // Revenue normally has a credit balance; expenses normally have debit.
            $normalBalance = $balance->account_type === ChartOfAccount::TYPE_REVENUE
                ? 'credit'
                : 'debit';

            $normalAmount = $normalBalance === 'credit'
                ? $credit - $debit
                : $debit - $credit;

            if ($normalAmount === 0) {
                continue;
            }

            $lineDebit = 0;
            $lineCredit = 0;

            if ($normalBalance === 'credit') {
                $lineDebit = $normalAmount > 0 ? $normalAmount : 0;
                $lineCredit = $normalAmount < 0 ? abs($normalAmount) : 0;
            } else {
                $lineCredit = $normalAmount > 0 ? $normalAmount : 0;
                $lineDebit = $normalAmount < 0 ? abs($normalAmount) : 0;
            }

            $lines[] = [
                'chart_of_account_id' => $balance->id,
                'description' => 'Close '.$balance->code.' – '.$balance->name,
                'debit' => $lineDebit,
                'credit' => $lineCredit,
            ];

            $debitTotal += $lineDebit;
            $creditTotal += $lineCredit;
        }

        $difference = $debitTotal - $creditTotal;

        if ($difference > 0) {
            $lines[] = [
                'chart_of_account_id' => $retainedEarnings->id,
                'description' => 'Transfer of annual net income to accumulated fund balance',
                'debit' => 0,
                'credit' => $difference,
            ];
        } elseif ($difference < 0) {
            $lines[] = [
                'chart_of_account_id' => $retainedEarnings->id,
                'description' => 'Transfer of annual net loss to accumulated fund balance',
                'debit' => abs($difference),
                'credit' => 0,
            ];
        }

        return $lines;
    }

    private function buildOpeningBalanceLines(FiscalYear $year): array
    {
        $balances = DB::table('journal_entry_lines as l')
            ->join('journal_entries as j', 'j.id', '=', 'l.journal_entry_id')
            ->join('chart_of_accounts as a', 'a.id', '=', 'l.chart_of_account_id')
            ->where('j.status', JournalEntry::STATUS_POSTED)
            ->whereDate('j.entry_date', '<=', $year->ends_on->toDateString())
            ->whereIn('a.account_type', [
                ChartOfAccount::TYPE_ASSET,
                ChartOfAccount::TYPE_LIABILITY,
                ChartOfAccount::TYPE_EQUITY,
            ])
            ->selectRaw('
                a.id,
                a.code,
                a.name,
                a.normal_balance,
                SUM(l.debit) as debit_total,
                SUM(l.credit) as credit_total
            ')
            ->groupBy('a.id', 'a.code', 'a.name', 'a.normal_balance')
            ->orderBy('a.code')
            ->get();

        $lines = [];

        foreach ($balances as $balance) {
            $debit = $this->cents($balance->debit_total);
            $credit = $this->cents($balance->credit_total);

            $normalAmount = $balance->normal_balance === 'credit'
                ? $credit - $debit
                : $debit - $credit;

            if ($normalAmount === 0) {
                continue;
            }

            $lineDebit = 0;
            $lineCredit = 0;

            if ($balance->normal_balance === 'credit') {
                $lineCredit = $normalAmount > 0 ? $normalAmount : 0;
                $lineDebit = $normalAmount < 0 ? abs($normalAmount) : 0;
            } else {
                $lineDebit = $normalAmount > 0 ? $normalAmount : 0;
                $lineCredit = $normalAmount < 0 ? abs($normalAmount) : 0;
            }

            $lines[] = [
                'chart_of_account_id' => $balance->id,
                'description' => 'Opening balance – '.$balance->code.' '.$balance->name,
                'debit' => $lineDebit,
                'credit' => $lineCredit,
            ];
        }

        return $lines;
    }

    private function createPostedSystemJournal(
        FiscalYear $year,
        User $actor,
        string $date,
        string $description,
        string $sourceType,
        int $sourceId,
        array $lines,
    ): JournalEntry {
        $existing = JournalEntry::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'journal_entry' => 'A system journal for this fiscal year already exists: '.$sourceType.'.',
            ]);
        }

        $this->assertBalanced($lines);

        $entry = JournalEntry::query()->create([
            'fiscal_year_id' => $year->id,
            'entry_date' => $date,
            'description' => $description,
            'reference' => $sourceType.'-'.$sourceId,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'status' => JournalEntry::STATUS_POSTED,
            'created_by' => $actor->id,
            'approved_by' => $actor->id,
            'posted_by' => $actor->id,
            'approved_at' => now(),
            'posted_at' => now(),
        ]);

        foreach (array_values($lines) as $index => $line) {
            JournalEntryLine::query()->create([
                'journal_entry_id' => $entry->id,
                'line_number' => $index + 1,
                'chart_of_account_id' => $line['chart_of_account_id'],
                'description' => $line['description'],
                'debit' => $this->money($line['debit']),
                'credit' => $this->money($line['credit']),
            ]);
        }

        AuditEvent::record(
            'finance.fiscal_year.system_journal_posted',
            $entry,
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'fiscal_year_id' => $year->id,
                'line_count' => count($lines),
            ],
            causer: $actor,
        );

        return $entry;
    }

    private function assertBalanced(array $lines): void
    {
        $debit = array_sum(array_column($lines, 'debit'));
        $credit = array_sum(array_column($lines, 'credit'));

        if ($debit <= 0 || $debit !== $credit) {
            throw ValidationException::withMessages([
                'opening_balances' => 'The system-generated journal is not balanced. No fiscal year closing was completed.',
            ]);
        }

        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'journal_entry' => 'A system journal must contain at least two lines.',
            ]);
        }
    }

    private function cents(string|int|float|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
