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
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class JournalEntryService
{
    public function createDraft(User $actor, array $data): JournalEntry
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): JournalEntry {
            $fiscalYear = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($validated['fiscal_year_id']);

            $this->ensureFiscalYearAcceptsEntry(
                $fiscalYear,
                $validated['entry_date'],
            );
            $this->ensureAccountingPeriodAcceptsEntry(
                $fiscalYear,
                $validated['entry_date'],
            );

            $entry = JournalEntry::query()->create([
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'],
                'reference' => $validated['reference'] ?? null,
                'source_type' => $validated['source_type'] ?? null,
                'source_id' => $validated['source_id'] ?? null,
                'status' => JournalEntry::STATUS_DRAFT,
                'created_by' => $actor->id,
            ]);

            $this->replaceLines($entry, $validated['lines']);

            AuditEvent::record(
                'finance.journal_entry.created',
                $entry,
                [
                    'entry_number' => $entry->entry_number,
                    'fiscal_year_id' => $entry->fiscal_year_id,
                    'lines_count' => count($validated['lines']),
                ],
                causer: $actor,
            );

            return $entry->fresh(['fiscalYear', 'creator', 'lines.account']);
        }, attempts: 5);
    }

    public function createTransferDraft(User $actor, array $data): JournalEntry
    {
        $validated = Validator::make($data, [
            'fiscal_year_id' => ['required', 'integer', 'exists:fiscal_years,id'],
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:500'],
            'from_account_id' => [
                'required',
                'integer',
                'different:to_account_id',
                \Illuminate\Validation\Rule::exists('chart_of_accounts', 'id')
                    ->where(fn ($query) => $query
                        ->where('is_cash_account', true)
                        ->where('is_active', true)
                        ->where('is_group', false)
                        ->where('account_type', ChartOfAccount::TYPE_ASSET)),
            ],
            'to_account_id' => [
                'required',
                'integer',
                'different:from_account_id',
                \Illuminate\Validation\Rule::exists('chart_of_accounts', 'id')
                    ->where(fn ($query) => $query
                        ->where('is_cash_account', true)
                        ->where('is_active', true)
                        ->where('is_group', false)
                        ->where('account_type', ChartOfAccount::TYPE_ASSET)),
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
        ])->validate();

        return DB::transaction(function () use ($actor, $validated): JournalEntry {
            $year = (int) \Illuminate\Support\Carbon::parse(
                $validated['entry_date']
            )->format('Y');

            $reference = app(CodeGenerator::class)->generate(
                new JournalEntry(),
                'reference',
                'TR-' . $year,
            );

            return $this->createDraft($actor, [
                'fiscal_year_id' => $validated['fiscal_year_id'],
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'],
                'reference' => $reference,
                'lines' => [
                    [
                        'chart_of_account_id' => $validated['to_account_id'],
                        'description' => 'Transfer received',
                        'debit' => $validated['amount'],
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $validated['from_account_id'],
                        'description' => 'Transfer sent',
                        'debit' => '0.00',
                        'credit' => $validated['amount'],
                    ],
                ],
            ]);
        }, attempts: 5);
    }

    public function updateDraft(
        JournalEntry $journalEntry,
        User $actor,
        array $data,
    ): JournalEntry {
        $validated = $this->validateData($data);

        return DB::transaction(function () use (
            $journalEntry,
            $actor,
            $validated,
        ): JournalEntry {
            $entry = JournalEntry::query()
                ->lockForUpdate()
                ->findOrFail($journalEntry->id);

            $this->ensureCreator($entry, $actor);

            if ($entry->status !== JournalEntry::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft journal entries can be edited.',
                ]);
            }

            if ($entry->reversal_of_id !== null) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A reversal draft cannot be edited.',
                ]);
            }

            $fiscalYear = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($validated['fiscal_year_id']);

            $this->ensureFiscalYearAcceptsEntry(
                $fiscalYear,
                $validated['entry_date'],
            );
            $this->ensureAccountingPeriodAcceptsEntry(
                $fiscalYear,
                $validated['entry_date'],
            );

            $entry->update([
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'],
                'reference' => $validated['reference'] ?? null,
            ]);

            $this->replaceLines($entry, $validated['lines']);

            AuditEvent::record(
                'finance.journal_entry.updated',
                $entry,
                [
                    'entry_number' => $entry->entry_number,
                    'lines_count' => count($validated['lines']),
                ],
                causer: $actor,
            );

            return $entry->fresh(['fiscalYear', 'creator', 'lines.account']);
        }, attempts: 5);
    }

    public function submit(JournalEntry $journalEntry, User $actor): JournalEntry
    {
        return DB::transaction(function () use ($journalEntry, $actor): JournalEntry {
            $entry = JournalEntry::query()
                ->lockForUpdate()
                ->findOrFail($journalEntry->id);

            $this->ensureCreator($entry, $actor);

            if ($entry->status !== JournalEntry::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft journal entries can be submitted.',
                ]);
            }

            $fiscalYear = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($entry->fiscal_year_id);

            $entryDate = $entry->entry_date->toDateString();

            $this->ensureFiscalYearAcceptsEntry($fiscalYear, $entryDate);
            $this->ensureAccountingPeriodAcceptsEntry($fiscalYear, $entryDate);
            $this->ensureEntryIsBalanced($entry);

            $entry->update([
                'status' => JournalEntry::STATUS_SUBMITTED,
                'submitted_by' => $actor->id,
                'submitted_at' => now(),
            ]);

            AuditEvent::record(
                'finance.journal_entry.submitted',
                $entry,
                ['entry_number' => $entry->entry_number],
                causer: $actor,
            );

            return $entry->fresh(['fiscalYear', 'creator', 'submitter', 'lines.account']);
        });
    }

    public function approve(JournalEntry $journalEntry, User $actor): JournalEntry
    {
        return DB::transaction(function () use ($journalEntry, $actor): JournalEntry {
            $entry = JournalEntry::query()
                ->lockForUpdate()
                ->findOrFail($journalEntry->id);

            if ($entry->status !== JournalEntry::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => 'Only submitted journal entries can be approved.',
                ]);
            }

            if ((int) $entry->created_by === (int) $actor->id) {
                throw ValidationException::withMessages([
                    'approval' => 'You cannot approve a journal entry that you created.',
                ]);
            }

            $fiscalYear = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($entry->fiscal_year_id);

            $entryDate = $entry->entry_date->toDateString();

            $this->ensureFiscalYearAcceptsEntry($fiscalYear, $entryDate);
            $this->ensureAccountingPeriodAcceptsEntry($fiscalYear, $entryDate);
            $this->ensureEntryIsBalanced($entry);

            $entry->update([
                'status' => JournalEntry::STATUS_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            AuditEvent::record(
                'finance.journal_entry.approved',
                $entry,
                [
                    'entry_number' => $entry->entry_number,
                    'created_by' => $entry->created_by,
                ],
                causer: $actor,
            );

            return $entry->fresh([
                'fiscalYear',
                'creator',
                'submitter',
                'approver',
                'lines.account',
            ]);
        });
    }

    public function post(JournalEntry $journalEntry, User $actor): JournalEntry
    {
        return DB::transaction(function () use ($journalEntry, $actor): JournalEntry {
            $entry = JournalEntry::query()
                ->lockForUpdate()
                ->findOrFail($journalEntry->id);

            if ($entry->status !== JournalEntry::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved journal entries can be posted.',
                ]);
            }

            $fiscalYear = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($entry->fiscal_year_id);

            $entryDate = $entry->entry_date->toDateString();

            $this->ensureFiscalYearAcceptsEntry($fiscalYear, $entryDate);
            $this->ensureAccountingPeriodAcceptsEntry($fiscalYear, $entryDate);

            $this->ensureEntryIsBalanced($entry);

            $entry->update([
                'status' => JournalEntry::STATUS_POSTED,
                'posted_by' => $actor->id,
                'posted_at' => now(),
            ]);

            if (
                $entry->source_id !== null
                && $entry->reversal_of_id === null
            ) {
                match ($entry->source_type) {
                    \App\Models\FinancePayment::class =>
                        app(FinancePaymentService::class)
                            ->finalizePostedPayment($entry, $actor),

                    \App\Models\FinanceInvoice::class =>
                        app(FinanceInvoiceService::class)
                            ->finalizePostedInvoice($entry, $actor),

                    \App\Models\FinanceRevenue::class =>
                        app(FinanceRevenueService::class)
                            ->finalizePostedRevenue($entry, $actor),

                    \App\Models\GrantTransaction::class =>
                        app(GrantService::class)
                            ->finalizePostedTransaction($entry, $actor),

                    \App\Models\LoanDisbursement::class =>
                        app(LoanService::class)
                            ->finalizePostedDisbursement($entry, $actor),

                    \App\Models\LoanRepayment::class =>
                        app(LoanService::class)
                            ->finalizePostedRepayment($entry, $actor),

                    default => null,
                };
            }

            AuditEvent::record(
                'finance.journal_entry.posted',
                $entry,
                [
                    'entry_number' => $entry->entry_number,
                    'fiscal_year_id' => $entry->fiscal_year_id,
                    'entry_date' => $entry->entry_date->toDateString(),
                    'total_debit' => $this->formatCents(
                        $this->totalCents($entry, 'debit'),
                    ),
                    'total_credit' => $this->formatCents(
                        $this->totalCents($entry, 'credit'),
                    ),
                ],
                causer: $actor,
            );

            return $entry->fresh([
                'fiscalYear',
                'creator',
                'submitter',
                'approver',
                'poster',
                'lines.account',
            ]);
        }, attempts: 5);
    }

    /**
     * Create a reversal as a new draft.
     * The original posted journal entry is never modified.
     */
    public function reverse(
        JournalEntry $journalEntry,
        User $actor,
        array $data,
    ): JournalEntry {
        $validated = Validator::make($data, [
            'entry_date' => ['required', 'date'],
            'reversal_reason' => ['required', 'string', 'max:5000'],
        ])->validate();

        return DB::transaction(function () use (
            $journalEntry,
            $actor,
            $validated,
        ): JournalEntry {
            $original = JournalEntry::query()
                ->lockForUpdate()
                ->findOrFail($journalEntry->id);

            if ($original->status !== JournalEntry::STATUS_POSTED) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'Only posted journal entries can be reversed.',
                ]);
            }

            if ($original->reversal_of_id !== null) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A reversal entry cannot itself be reversed.',
                ]);
            }

            if ($original->reversalEntry()->exists()) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'This journal entry has already been reversed.',
                ]);
            }

            // Never create a reversal from an invalid or unbalanced posted entry.
            $this->ensureEntryIsBalanced($original);

            $fiscalYear = FiscalYear::query()
                ->where('starts_on', '<=', $validated['entry_date'])
                ->where('ends_on', '>=', $validated['entry_date'])
                ->lockForUpdate()
                ->first();

            if (! $fiscalYear || ! $fiscalYear->isOpen()) {
                throw ValidationException::withMessages([
                    'entry_date' => 'The reversal date must fall within an open fiscal year.',
                ]);
            }

            $this->ensureAccountingPeriodAcceptsEntry(
                $fiscalYear,
                $validated['entry_date'],
            );

            $originalLines = $original->lines()
                ->orderBy('line_number')
                ->get();

            if ($originalLines->count() < 2) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'The original journal entry has invalid lines and cannot be reversed.',
                ]);
            }

            $reversal = JournalEntry::query()->create([
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $validated['entry_date'],
                'description' => 'Reversal of ' . $original->entry_number,
                'reference' => $original->entry_number,
                'source_type' => 'journal_reversal',
                'source_id' => $original->id,
                'status' => JournalEntry::STATUS_DRAFT,
                'created_by' => $actor->id,
                'reversal_of_id' => $original->id,
                'reversal_reason' => trim($validated['reversal_reason']),
            ]);

            $reversalLines = [];

            foreach ($originalLines as $line) {
                $reversalLines[] = [
                    'chart_of_account_id' => $line->chart_of_account_id,
                    'description' => 'Reversal: ' . ($line->description ?: $original->description),
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ];
            }

            $this->replaceLines($reversal, $reversalLines);

            AuditEvent::record(
                'finance.journal_entry.reversal_created',
                $reversal,
                [
                    'entry_number' => $reversal->entry_number,
                    'original_entry_id' => $original->id,
                    'original_entry_number' => $original->entry_number,
                    'reason' => $reversal->reversal_reason,
                ],
                causer: $actor,
            );

            return $reversal->fresh([
                'fiscalYear',
                'creator',
                'reversalOf',
                'lines.account',
            ]);
        }, attempts: 5);
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'fiscal_year_id' => [
                'required',
                'integer',
                'exists:fiscal_years,id',
            ],
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:500'],
            'reference' => ['nullable', 'string', 'max:100'],
            'source_type' => [
                'nullable',
                'required_with:source_id',
                'string',
                'max:100',
            ],
            'source_id' => [
                'nullable',
                'required_with:source_type',
                'integer',
                'min:1',
            ],

            'lines' => ['required', 'array', 'min:2', 'max:200'],
            'lines.*.chart_of_account_id' => [
                'required',
                'integer',
                'exists:chart_of_accounts,id',
            ],
            'lines.*.cost_center_id' => [
                'nullable',
                'integer',
                'exists:cost_centers,id',
            ],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
            'lines.*.debit' => [
                'required',
                'numeric',
                'gte:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'lines.*.credit' => [
                'required',
                'numeric',
                'gte:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
        ])->validate();
    }

    private function replaceLines(JournalEntry $entry, array $lines): void
    {
        $accountIds = collect($lines)
            ->pluck('chart_of_account_id')
            ->unique()
            ->values();

        $accounts = ChartOfAccount::query()
            ->whereIn('id', $accountIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $accountSides = [];

        foreach ($lines as $index => $line) {
            $accountId = (int) $line['chart_of_account_id'];
            $account = $accounts->get($accountId);

            if (! $account || ! $account->isPostable()) {
                throw ValidationException::withMessages([
                    "lines.{$index}.chart_of_account_id" =>
                        'Select an active, postable account. Group or inactive accounts cannot receive journal entries.',
                ]);
            }

            if (! empty($line['cost_center_id'])) {
                $costCenterIsActive = \App\Models\CostCenter::query()
                    ->whereKey($line['cost_center_id'])
                    ->where('is_active', true)
                    ->exists();

                if (! $costCenterIsActive) {
                    throw ValidationException::withMessages([
                        "lines.{$index}.cost_center_id" =>
                            'Select an active cost center.',
                    ]);
                }
            }

            $debit = $this->toCents($line['debit']);
            $credit = $this->toCents($line['credit']);

            if (($debit > 0 && $credit > 0) || ($debit === 0 && $credit === 0)) {
                throw ValidationException::withMessages([
                    "lines.{$index}.debit" =>
                        'Each journal line must contain either a positive debit or a positive credit, not both.',
                ]);
            }

            $side = $debit > 0 ? 'debit' : 'credit';
            $oppositeSide = $side === 'debit' ? 'credit' : 'debit';

            if (isset($accountSides[$accountId][$oppositeSide])) {
                throw ValidationException::withMessages([
                    "lines.{$index}.chart_of_account_id" =>
                        'The same account cannot be used on both the debit and credit sides of one journal entry.',
                ]);
            }

            $accountSides[$accountId][$side] = true;
        }

        $entry->lines()->delete();

        foreach (array_values($lines) as $index => $line) {
            $entry->lines()->create([
                'line_number' => $index + 1,
                'chart_of_account_id' => $line['chart_of_account_id'],
                'cost_center_id' => $line['cost_center_id'] ?? null,
                'description' => $line['description'] ?? null,
                'debit' => $this->formatCents($this->toCents($line['debit'])),
                'credit' => $this->formatCents($this->toCents($line['credit'])),
            ]);
        }
    }

    private function ensureEntryIsBalanced(JournalEntry $entry): void
    {
        $lines = $entry->lines()->get();

        if ($lines->count() < 2) {
            throw ValidationException::withMessages([
                'lines' => 'A journal entry must contain at least two lines.',
            ]);
        }

        $debitTotal = 0;
        $creditTotal = 0;

        foreach ($lines as $line) {
            $debit = $this->toCents($line->debit);
            $credit = $this->toCents($line->credit);

            if (($debit > 0 && $credit > 0) || ($debit === 0 && $credit === 0)) {
                throw ValidationException::withMessages([
                    'lines' => 'Each journal line must have either a debit or a credit amount.',
                ]);
            }

            $account = ChartOfAccount::query()
                ->whereKey($line->chart_of_account_id)
                ->lockForUpdate()
                ->first();

            if (! $account || ! $account->isPostable()) {
                throw ValidationException::withMessages([
                    'lines' => 'Every journal line must use an active, postable account.',
                ]);
            }

            $debitTotal += $debit;
            $creditTotal += $credit;
        }

        if ($debitTotal <= 0 || $debitTotal !== $creditTotal) {
            throw ValidationException::withMessages([
                'lines' => 'The journal entry is not balanced. Total debit must equal total credit and be greater than zero.',
            ]);
        }
    }

    private function ensureFiscalYearAcceptsEntry(
        FiscalYear $fiscalYear,
        string $entryDate,
    ): void {
        if (! $fiscalYear->isOpen()) {
            throw ValidationException::withMessages([
                'fiscal_year_id' => 'Journal entries cannot be created or posted in a closed fiscal year.',
            ]);
        }

        if (! $fiscalYear->containsDate($entryDate)) {
            throw ValidationException::withMessages([
                'entry_date' => 'The journal entry date must fall within the selected fiscal year.',
            ]);
        }
    }

    private function ensureAccountingPeriodAcceptsEntry(
        FiscalYear $fiscalYear,
        string $entryDate,
    ): AccountingPeriod {
        $period = AccountingPeriod::query()
            ->where('fiscal_year_id', $fiscalYear->id)
            ->whereDate('starts_on', '<=', $entryDate)
            ->whereDate('ends_on', '>=', $entryDate)
            ->lockForUpdate()
            ->first();

        if (! $period) {
            throw ValidationException::withMessages([
                'entry_date' => 'No accounting period exists for this journal entry date.',
            ]);
        }

        if ($period->status !== AccountingPeriod::STATUS_OPEN) {
            throw ValidationException::withMessages([
                'entry_date' => 'Journal entries cannot be created, submitted, approved, posted, or reversed in a closed or locked accounting period.',
            ]);
        }

        return $period;
    }

    private function ensureCreator(JournalEntry $entry, User $actor): void
    {
        if ((int) $entry->created_by !== (int) $actor->id) {
            throw ValidationException::withMessages([
                'journal_entry' => 'Only the user who created this draft can perform this action.',
            ]);
        }
    }

    private function totalCents(JournalEntry $entry, string $column): int
    {
        return (int) $entry->lines()
            ->get()
            ->sum(fn (JournalEntryLine $line): int => $this->toCents($line->{$column}));
    }

    private function toCents(string|int|float $amount): int
    {
        $formatted = number_format((float) $amount, 2, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $formatted, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatCents(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad(
            (string) ($amount % 100),
            2,
            '0',
            STR_PAD_LEFT,
        );
    }
}
