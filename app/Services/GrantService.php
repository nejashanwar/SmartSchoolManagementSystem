<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;
use App\Models\FiscalYear;
use App\Models\Grant;
use App\Models\GrantTransaction;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class GrantService
{
    public const TYPE_UNRESTRICTED = 'unrestricted';
    public const TYPE_RESTRICTED = 'restricted';

    public const TRANSACTION_RECEIPT = 'receipt';
    public const TRANSACTION_RECOGNITION = 'recognition';

    public function createDraft(User $actor, array $data): Grant
    {
        $validated = Validator::make($data, [
            'grantor_name' => ['required', 'string', 'max:180'],
            'title' => ['required', 'string', 'max:200'],
            'grant_type' => ['required', 'in:unrestricted,restricted'],
            'conditions' => ['nullable', 'string', 'max:10000'],
            'approved_amount' => [
                'required', 'numeric', 'gt:0', 'decimal:0,2',
                'max:999999999999.99',
            ],
            'agreement_date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'cost_center_id' => ['nullable', 'integer', 'exists:cost_centers,id'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ])->validate();

        if (
            $validated['grant_type'] === self::TYPE_RESTRICTED
            && blank($validated['conditions'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'conditions' => 'Restricted grants must specify their conditions.',
            ]);
        }

        return DB::transaction(function () use ($actor, $validated): Grant {
            $costCenter = null;

            if (! empty($validated['cost_center_id'])) {
                $costCenter = CostCenter::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['cost_center_id']);

                if (! $costCenter->is_active) {
                    throw ValidationException::withMessages([
                        'cost_center_id' => 'The selected cost center is inactive.',
                    ]);
                }
            }

            $grant = Grant::query()->create([
                'grant_number' => app(CodeGenerator::class)->generate(
                    new Grant(),
                    'grant_number',
                    'GR-' . now()->format('Y'),
                    padding: 5,
                ),
                'grantor_name' => trim($validated['grantor_name']),
                'title' => trim($validated['title']),
                'grant_type' => $validated['grant_type'],
                'conditions' => $validated['conditions'] ?? null,
                'approved_amount' => $validated['approved_amount'],
                'received_amount' => '0.00',
                'recognized_amount' => '0.00',
                'agreement_date' => $validated['agreement_date'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'income_account_id' => $this->incomeAccount()->id,
                'deferred_account_id' => $this->deferredAccount()->id,
                'cost_center_id' => $costCenter?->id,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            AuditEvent::record(
                'finance.grant.created',
                $grant,
                [
                    'grant_number' => $grant->grant_number,
                    'grant_type' => $grant->grant_type,
                    'approved_amount' => $grant->approved_amount,
                ],
                causer: $actor,
            );

            return $grant->fresh(['costCenter', 'creator']);
        }, attempts: 5);
    }

    public function activate(Grant $grant, User $actor): Grant
    {
        return DB::transaction(function () use ($grant, $actor): Grant {
            $record = Grant::query()
                ->lockForUpdate()
                ->findOrFail($grant->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft grants can be activated.',
                ]);
            }

            $record->update(['status' => 'active']);

            AuditEvent::record(
                'finance.grant.activated',
                $record,
                ['grant_number' => $record->grant_number],
                causer: $actor,
            );

            return $record->fresh(['costCenter', 'creator']);
        }, attempts: 5);
    }

    public function createReceiptDraft(User $actor, array $data): GrantTransaction
    {
        $validated = Validator::make($data, [
            'grant_id' => ['required', 'integer', 'exists:grants,id'],
            'transaction_date' => ['required', 'date'],
            'amount' => [
                'required', 'numeric', 'gt:0', 'decimal:0,2',
                'max:999999999999.99',
            ],
            'cash_account_id' => [
                'required', 'integer', 'exists:chart_of_accounts,id',
            ],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $validated): GrantTransaction {
            $grant = Grant::query()
                ->lockForUpdate()
                ->findOrFail($validated['grant_id']);

            if ($grant->status !== 'active') {
                throw ValidationException::withMessages([
                    'grant_id' => 'Only active grants can receive funds.',
                ]);
            }

            $cash = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($validated['cash_account_id']);

            $this->assertCashAccount($cash);

            $this->assertGrantDate($grant, $validated['transaction_date']);

            $transaction = $this->newTransaction(
                $actor,
                $grant,
                self::TRANSACTION_RECEIPT,
                $validated,
                $cash,
            );

            AuditEvent::record(
                'finance.grant.receipt_created',
                $transaction,
                [
                    'grant_number' => $grant->grant_number,
                    'transaction_number' => $transaction->transaction_number,
                    'amount' => $transaction->amount,
                ],
                causer: $actor,
            );

            return $transaction->fresh(['grant', 'cashAccount', 'creator']);
        }, attempts: 5);
    }

    public function createRecognitionDraft(
        Grant $grant,
        User $actor,
        array $data,
    ): GrantTransaction {
        $validated = Validator::make($data, [
            'transaction_date' => ['required', 'date'],
            'amount' => [
                'required', 'numeric', 'gt:0', 'decimal:0,2',
                'max:999999999999.99',
            ],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
        ])->validate();

        return DB::transaction(function () use (
            $grant,
            $actor,
            $validated,
        ): GrantTransaction {
            $record = Grant::query()
                ->lockForUpdate()
                ->findOrFail($grant->id);

            if ($record->status !== 'active') {
                throw ValidationException::withMessages([
                    'grant_id' => 'Only active grants can be recognized.',
                ]);
            }

            if ($record->grant_type !== self::TYPE_RESTRICTED) {
                throw ValidationException::withMessages([
                    'grant_type' => 'Only restricted grants require separate recognition.',
                ]);
            }

            $this->assertGrantDate($record, $validated['transaction_date']);

            $reservedRecognitions = $this->toCents(
                GrantTransaction::query()
                    ->where('grant_id', $record->id)
                    ->where('transaction_type', self::TRANSACTION_RECOGNITION)
                    ->whereIn('status', ['draft', 'pending_accounting'])
                    ->sum('amount'),
            );

            $available = $this->toCents($record->received_amount)
                - $this->toCents($record->recognized_amount)
                - $reservedRecognitions;

            if ($this->toCents($validated['amount']) > $available) {
                throw ValidationException::withMessages([
                    'amount' => 'Recognition cannot exceed the unrecognized grant balance.',
                ]);
            }

            $transaction = $this->newTransaction(
                $actor,
                $record,
                self::TRANSACTION_RECOGNITION,
                $validated,
            );

            AuditEvent::record(
                'finance.grant.recognition_created',
                $transaction,
                [
                    'grant_number' => $record->grant_number,
                    'transaction_number' => $transaction->transaction_number,
                    'amount' => $transaction->amount,
                ],
                causer: $actor,
            );

            return $transaction->fresh(['grant', 'incomeAccount', 'deferredAccount']);
        }, attempts: 5);
    }

    public function confirmTransaction(
        GrantTransaction $transaction,
        User $actor,
    ): GrantTransaction {
        return DB::transaction(function () use ($transaction, $actor): GrantTransaction {
            $record = GrantTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($record->status !== 'draft' || $record->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Only grant transactions without a journal entry can be submitted.',
                ]);
            }

            $grant = Grant::query()
                ->lockForUpdate()
                ->findOrFail($record->grant_id);

            if ($grant->status !== 'active') {
                throw ValidationException::withMessages([
                    'grant_id' => 'The grant must be active before accounting submission.',
                ]);
            }

            $this->assertGrantDate($grant, $record->transaction_date->toDateString());

            $amount = $this->toCents($record->amount);
            $lines = [];

            if ($record->transaction_type === self::TRANSACTION_RECEIPT) {
                $cash = ChartOfAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($record->cash_account_id);

                $this->assertCashAccount($cash);

                $received = $this->toCents($grant->received_amount);
                $approved = $this->toCents($grant->approved_amount);

                $reservedReceipts = $this->toCents(
                    GrantTransaction::query()
                        ->where('grant_id', $grant->id)
                        ->where('transaction_type', self::TRANSACTION_RECEIPT)
                        ->whereIn('status', ['draft', 'pending_accounting'])
                        ->whereKeyNot($record->id)
                        ->sum('amount'),
                );

                if ($received + $reservedReceipts + $amount > $approved) {
                    throw ValidationException::withMessages([
                        'amount' => 'This receipt plus other reserved receipts exceeds the approved grant amount.',
                    ]);
                }

                $creditAccount = $grant->grant_type === self::TYPE_RESTRICTED
                    ? $this->deferredAccount()
                    : $this->incomeAccount();

                $lines = [
                    [
                        'chart_of_account_id' => $cash->id,
                        'cost_center_id' => $grant->cost_center_id,
                        'description' => 'Grant funds received: ' . $grant->grant_number,
                        'debit' => $record->amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $creditAccount->id,
                        'cost_center_id' => $grant->cost_center_id,
                        'description' => 'Grant receipt: ' . $grant->grant_number,
                        'debit' => '0.00',
                        'credit' => $record->amount,
                    ],
                ];
            } elseif ($record->transaction_type === self::TRANSACTION_RECOGNITION) {
                if ($grant->grant_type !== self::TYPE_RESTRICTED) {
                    throw ValidationException::withMessages([
                        'transaction_type' => 'Separate recognition applies only to restricted grants.',
                    ]);
                }

                $received = $this->toCents($grant->received_amount);
                $recognized = $this->toCents($grant->recognized_amount);

                $reservedRecognitions = $this->toCents(
                    GrantTransaction::query()
                        ->where('grant_id', $grant->id)
                        ->where('transaction_type', self::TRANSACTION_RECOGNITION)
                        ->whereIn('status', ['draft', 'pending_accounting'])
                        ->whereKeyNot($record->id)
                        ->sum('amount'),
                );

                if ($amount > $received - $recognized - $reservedRecognitions) {
                    throw ValidationException::withMessages([
                        'amount' => 'Recognition exceeds the available unrecognized grant balance after reservations.',
                    ]);
                }

                $deferred = $this->deferredAccount();
                $income = $this->incomeAccount();

                $lines = [
                    [
                        'chart_of_account_id' => $deferred->id,
                        'cost_center_id' => $grant->cost_center_id,
                        'description' => 'Release of restricted grant: ' . $grant->grant_number,
                        'debit' => $record->amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $income->id,
                        'cost_center_id' => $grant->cost_center_id,
                        'description' => 'Recognized grant income: ' . $grant->grant_number,
                        'debit' => '0.00',
                        'credit' => $record->amount,
                    ],
                ];
            } else {
                throw ValidationException::withMessages([
                    'transaction_type' => 'Unsupported grant transaction type.',
                ]);
            }

            $fiscalYear = FiscalYear::query()
                ->whereDate('starts_on', '<=', $record->transaction_date)
                ->whereDate('ends_on', '>=', $record->transaction_date)
                ->first();

            if (! $fiscalYear || ! $fiscalYear->isOpen()) {
                throw ValidationException::withMessages([
                    'transaction_date' => 'The transaction date must belong to an open fiscal year.',
                ]);
            }

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $record->transaction_date->toDateString(),
                'description' => $record->transaction_type === self::TRANSACTION_RECEIPT
                    ? 'Grant receipt: ' . $grant->grant_number
                    : 'Grant recognition: ' . $grant->grant_number,
                'reference' => $record->transaction_number,
                'source_type' => GrantTransaction::class,
                'source_id' => $record->id,
                'lines' => $lines,
            ]);

            $record->update([
                'journal_entry_id' => $journal->id,
                'status' => 'pending_accounting',
                'confirmed_by' => null,
                'confirmed_at' => null,
            ]);

            AuditEvent::record(
                'finance.grant.transaction_submitted_for_accounting',
                $record,
                [
                    'grant_number' => $grant->grant_number,
                    'transaction_number' => $record->transaction_number,
                    'transaction_type' => $record->transaction_type,
                    'journal_entry_id' => $journal->id,
                    'amount' => $record->amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'grant', 'cashAccount', 'incomeAccount', 'deferredAccount',
                'journalEntry', 'creator', 'confirmer',
            ]);
        }, attempts: 5);
    }

    public function finalizePostedTransaction(
        JournalEntry $journal,
        User $actor,
    ): GrantTransaction {
        return DB::transaction(function () use ($journal, $actor): GrantTransaction {
            if (
                $journal->source_type !== GrantTransaction::class
                || $journal->source_id === null
                || $journal->reversal_of_id !== null
                || $journal->status !== JournalEntry::STATUS_POSTED
            ) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A posted original grant transaction journal is required.',
                ]);
            }

            $record = GrantTransaction::query()
                ->lockForUpdate()
                ->findOrFail($journal->source_id);

            if ((int) $record->journal_entry_id !== (int) $journal->id) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'The posted journal does not match this grant transaction.',
                ]);
            }

            if ($record->status === 'confirmed') {
                return $record->fresh([
                    'grant', 'cashAccount', 'incomeAccount', 'deferredAccount',
                    'journalEntry', 'creator', 'confirmer',
                ]);
            }

            if ($record->status !== 'pending_accounting') {
                throw ValidationException::withMessages([
                    'status' => 'Only grant transactions awaiting accounting posting can be finalized.',
                ]);
            }

            $grant = Grant::query()
                ->lockForUpdate()
                ->findOrFail($record->grant_id);

            if ($grant->status !== 'active') {
                throw ValidationException::withMessages([
                    'grant_id' => 'The grant must remain active when its journal is posted.',
                ]);
            }

            $amount = $this->toCents($record->amount);

            if ($record->transaction_type === self::TRANSACTION_RECEIPT) {
                $received = $this->toCents($grant->received_amount);
                $approved = $this->toCents($grant->approved_amount);

                $otherReservations = $this->toCents(
                    GrantTransaction::query()
                        ->where('grant_id', $grant->id)
                        ->where('transaction_type', self::TRANSACTION_RECEIPT)
                        ->whereIn('status', ['draft', 'pending_accounting'])
                        ->whereKeyNot($record->id)
                        ->sum('amount'),
                );

                if ($received + $amount + $otherReservations > $approved) {
                    throw ValidationException::withMessages([
                        'amount' => 'Posting this receipt would exceed the approved grant amount.',
                    ]);
                }

                $grant->received_amount = $this->money($received + $amount);

                if ($grant->grant_type === self::TYPE_UNRESTRICTED) {
                    $grant->recognized_amount = $this->money(
                        $this->toCents($grant->recognized_amount) + $amount,
                    );
                }
            } elseif ($record->transaction_type === self::TRANSACTION_RECOGNITION) {
                if ($grant->grant_type !== self::TYPE_RESTRICTED) {
                    throw ValidationException::withMessages([
                        'transaction_type' => 'Only restricted grants can have separate recognition.',
                    ]);
                }

                $received = $this->toCents($grant->received_amount);
                $recognized = $this->toCents($grant->recognized_amount);

                $otherReservations = $this->toCents(
                    GrantTransaction::query()
                        ->where('grant_id', $grant->id)
                        ->where('transaction_type', self::TRANSACTION_RECOGNITION)
                        ->whereIn('status', ['draft', 'pending_accounting'])
                        ->whereKeyNot($record->id)
                        ->sum('amount'),
                );

                if ($amount > $received - $recognized - $otherReservations) {
                    throw ValidationException::withMessages([
                        'amount' => 'Posting this recognition would exceed the unrecognized grant balance.',
                    ]);
                }

                $grant->recognized_amount = $this->money($recognized + $amount);
            } else {
                throw ValidationException::withMessages([
                    'transaction_type' => 'Unsupported grant transaction type.',
                ]);
            }

            $grant->save();

            $record->update([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'finance.grant.transaction_confirmed',
                $record,
                [
                    'grant_number' => $grant->grant_number,
                    'transaction_number' => $record->transaction_number,
                    'transaction_type' => $record->transaction_type,
                    'journal_entry_id' => $journal->id,
                    'amount' => $record->amount,
                    'received_amount' => $grant->received_amount,
                    'recognized_amount' => $grant->recognized_amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'grant', 'cashAccount', 'incomeAccount', 'deferredAccount',
                'journalEntry', 'creator', 'confirmer',
            ]);
        }, attempts: 5);
    }

    private function newTransaction(
        User $actor,
        Grant $grant,
        string $type,
        array $data,
        ?ChartOfAccount $cash = null,
    ): GrantTransaction {
        return GrantTransaction::query()->create([
            'transaction_number' => app(CodeGenerator::class)->generate(
                new GrantTransaction(),
                'transaction_number',
                'GRT-' . now()->format('Y'),
                padding: 5,
            ),
            'grant_id' => $grant->id,
            'transaction_type' => $type,
            'transaction_date' => $data['transaction_date'],
            'amount' => $data['amount'],
            'cash_account_id' => $cash?->id,
            'income_account_id' => $type === self::TRANSACTION_RECEIPT
                && $grant->grant_type === self::TYPE_UNRESTRICTED
                    ? $this->incomeAccount()->id
                    : null,
            'deferred_account_id' => $type === self::TRANSACTION_RECEIPT
                && $grant->grant_type === self::TYPE_RESTRICTED
                    ? $this->deferredAccount()->id
                    : null,
            'reference_number' => $data['reference_number'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => 'draft',
            'created_by' => $actor->id,
        ]);
    }

    private function incomeAccount(): ChartOfAccount
    {
        return $this->requiredAccount('4002', ChartOfAccount::TYPE_REVENUE);
    }

    private function deferredAccount(): ChartOfAccount
    {
        return $this->requiredAccount('2002', ChartOfAccount::TYPE_LIABILITY);
    }

    private function requiredAccount(string $code, string $type): ChartOfAccount
    {
        $account = ChartOfAccount::query()
            ->where('code', $code)
            ->firstOrFail();

        if (
            ! $account->isPostable()
            || $account->account_type !== $type
        ) {
            throw ValidationException::withMessages([
                'account' => "Required grant account {$code} is not active and postable.",
            ]);
        }

        return $account;
    }

    private function assertCashAccount(ChartOfAccount $account): void
    {
        if (
            ! $account->isPostable()
            || $account->account_type !== ChartOfAccount::TYPE_ASSET
            || ! $account->is_cash_account
        ) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'Select an active, postable cash or bank account.',
            ]);
        }
    }

    private function assertGrantDate(Grant $grant, string $date): void
    {
        if ($grant->start_date && $date < $grant->start_date->toDateString()) {
            throw ValidationException::withMessages([
                'transaction_date' => 'The transaction date is before the grant start date.',
            ]);
        }

        if ($grant->end_date && $date > $grant->end_date->toDateString()) {
            throw ValidationException::withMessages([
                'transaction_date' => 'The transaction date is after the grant end date.',
            ]);
        }
    }

    private function toCents(string|int|float $amount): int
    {
        $formatted = number_format((float) $amount, 2, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $formatted, 2), 2, '00');

        return ((int) $whole * 100)
            + (int) str_pad($fraction, 2, '0');
    }

    private function money(int $cents): string
    {
        return intdiv($cents, 100) . '.'
            . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
