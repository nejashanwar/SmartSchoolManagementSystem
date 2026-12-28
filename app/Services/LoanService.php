<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\Loan;
use App\Models\LoanDisbursement;
use App\Models\LoanRepayment;
use App\Models\JournalEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LoanService
{
    public function createDraft(User $actor, array $data): Loan
    {
        $validated = Validator::make($data, [
            'lender_name' => ['required', 'string', 'max:180'],
            'agreement_reference' => ['nullable', 'string', 'max:100'],
            'principal_amount' => [
                'required', 'numeric', 'gt:0', 'decimal:0,2',
                'max:999999999999.99',
            ],
            'interest_type' => ['required', 'in:none,fixed,variable'],
            'interest_rate' => [
                'required', 'numeric', 'min:0', 'max:9999.9999',
                'decimal:0,4',
            ],
            'interest_method' => [
                'nullable', 'in:simple,flat,reducing_balance',
            ],
            'agreement_date' => ['required', 'date'],
            'first_repayment_date' => [
                'nullable', 'date', 'after_or_equal:agreement_date',
            ],
            'maturity_date' => [
                'nullable', 'date', 'after_or_equal:agreement_date',
            ],
            'terms' => ['nullable', 'string', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ])->validate();

        if ($validated['interest_type'] === 'none') {
            if ((float) $validated['interest_rate'] !== 0.0) {
                throw ValidationException::withMessages([
                    'interest_rate' => 'A loan without interest must have a zero interest rate.',
                ]);
            }

            $validated['interest_method'] = null;
        } elseif (empty($validated['interest_method'])) {
            throw ValidationException::withMessages([
                'interest_method' => 'Select the agreed interest calculation method.',
            ]);
        }

        return DB::transaction(function () use ($actor, $validated): Loan {
            $liability = $this->loanLiabilityAccount($actor);

            $loan = Loan::query()->create([
                'loan_number' => app(CodeGenerator::class)->generate(
                    new Loan(),
                    'loan_number',
                    'LOAN-' . now()->format('Y'),
                    padding: 5,
                ),
                'lender_name' => trim($validated['lender_name']),
                'agreement_reference' => $validated['agreement_reference'] ?? null,
                'principal_amount' => $validated['principal_amount'],
                'interest_type' => $validated['interest_type'],
                'interest_rate' => $validated['interest_rate'],
                'interest_method' => $validated['interest_method'] ?? null,
                'agreement_date' => $validated['agreement_date'],
                'first_repayment_date' => $validated['first_repayment_date'] ?? null,
                'maturity_date' => $validated['maturity_date'] ?? null,
                'liability_account_id' => $liability->id,
                'status' => 'draft',
                'terms' => $validated['terms'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            AuditEvent::record(
                'finance.loan.created',
                $loan,
                [
                    'loan_number' => $loan->loan_number,
                    'lender_name' => $loan->lender_name,
                    'principal_amount' => $loan->principal_amount,
                    'interest_type' => $loan->interest_type,
                    'interest_rate' => $loan->interest_rate,
                ],
                causer: $actor,
            );

            return $loan->fresh(['liabilityAccount', 'creator']);
        }, attempts: 5);
    }

    public function activate(Loan $loan, User $actor): Loan
    {
        return DB::transaction(function () use ($loan, $actor): Loan {
            $record = Loan::query()
                ->lockForUpdate()
                ->findOrFail($loan->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft loans can be activated.',
                ]);
            }

            $this->loanLiabilityAccount($actor);

            $record->update(['status' => 'active']);

            AuditEvent::record(
                'finance.loan.activated',
                $record,
                ['loan_number' => $record->loan_number],
                causer: $actor,
            );

            return $record->fresh(['liabilityAccount', 'creator']);
        }, attempts: 5);
    }

    public function createDisbursementDraft(
        User $actor,
        array $data,
    ): LoanDisbursement {
        $validated = Validator::make($data, [
            'loan_id' => ['required', 'integer', 'exists:loans,id'],
            'disbursement_date' => ['required', 'date'],
            'amount' => [
                'required', 'numeric', 'gt:0', 'decimal:0,2',
                'max:999999999999.99',
            ],
            'cash_account_id' => [
                'required', 'integer', 'exists:chart_of_accounts,id',
            ],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $validated): LoanDisbursement {
            $loan = Loan::query()
                ->lockForUpdate()
                ->findOrFail($validated['loan_id']);

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages([
                    'loan_id' => 'Only active loans can be disbursed.',
                ]);
            }

            $cash = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($validated['cash_account_id']);

            $this->assertCashAccount($cash);
            $this->assertFiscalDate($validated['disbursement_date']);

            $alreadyDisbursed = $this->toCents(
                $loan->disbursements()
                    ->where('status', 'confirmed')
                    ->sum('amount'),
            );

            $newAmount = $this->toCents($validated['amount']);
            $approvedAmount = $this->toCents($loan->principal_amount);

            $pending = $this->toCents(
                $loan->disbursements()
                    ->whereIn('status', ['draft', 'pending_accounting'])
                    ->sum('amount'),
            );

            if ($alreadyDisbursed + $pending + $newAmount > $approvedAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'Total disbursements cannot exceed the agreed loan principal.',
                ]);
            }

            $disbursement = LoanDisbursement::query()->create([
                'disbursement_number' => app(CodeGenerator::class)->generate(
                    new LoanDisbursement(),
                    'disbursement_number',
                    'LDS-' . now()->format('Y'),
                    padding: 5,
                ),
                'loan_id' => $loan->id,
                'disbursement_date' => $validated['disbursement_date'],
                'amount' => $validated['amount'],
                'cash_account_id' => $cash->id,
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            AuditEvent::record(
                'finance.loan.disbursement_created',
                $disbursement,
                [
                    'loan_number' => $loan->loan_number,
                    'disbursement_number' => $disbursement->disbursement_number,
                    'amount' => $disbursement->amount,
                ],
                causer: $actor,
            );

            return $disbursement->fresh(['loan', 'cashAccount', 'creator']);
        }, attempts: 5);
    }

    public function confirmDisbursement(
        LoanDisbursement $disbursement,
        User $actor,
    ): LoanDisbursement {
        return DB::transaction(function () use (
            $disbursement,
            $actor,
        ): LoanDisbursement {
            $record = LoanDisbursement::query()
                ->lockForUpdate()
                ->findOrFail($disbursement->id);

            if ($record->status !== 'draft' || $record->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Only unconfirmed draft disbursements can be confirmed.',
                ]);
            }

            $loan = Loan::query()
                ->lockForUpdate()
                ->findOrFail($record->loan_id);

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages([
                    'loan_id' => 'The loan must be active before disbursement.',
                ]);
            }

            $cash = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($record->cash_account_id);

            $liability = $this->loanLiabilityAccount($actor);
            $this->assertCashAccount($cash);
            $this->assertFiscalDate($record->disbursement_date->toDateString());

            $confirmed = $this->toCents(
                $loan->disbursements()
                    ->where('status', 'confirmed')
                    ->sum('amount'),
            );

            $otherReservations = $this->toCents(
                $loan->disbursements()
                    ->whereIn('status', ['draft', 'pending_accounting'])
                    ->whereKeyNot($record->id)
                    ->sum('amount'),
            );

            if (
                $confirmed + $otherReservations + $this->toCents($record->amount)
                > $this->toCents($loan->principal_amount)
            ) {
                throw ValidationException::withMessages([
                    'amount' => 'This disbursement plus other reserved disbursements exceeds the agreed loan principal.',
                ]);
            }

            $fiscalYear = $this->fiscalYearFor(
                $record->disbursement_date->toDateString(),
            );

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $record->disbursement_date->toDateString(),
                'description' => 'Loan disbursement: ' . $loan->loan_number,
                'reference' => $record->disbursement_number,
                'source_type' => LoanDisbursement::class,
                'source_id' => $record->id,
                'lines' => [
                    [
                        'chart_of_account_id' => $cash->id,
                        'description' => 'Loan funds received',
                        'debit' => $record->amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $liability->id,
                        'description' => 'Loan payable: ' . $loan->lender_name,
                        'debit' => '0.00',
                        'credit' => $record->amount,
                    ],
                ],
            ]);

            $record->update([
                'journal_entry_id' => $journal->id,
                'status' => 'pending_accounting',
                'confirmed_by' => null,
                'confirmed_at' => null,
            ]);

            AuditEvent::record(
                'finance.loan.disbursement_submitted_for_accounting',
                $record,
                [
                    'loan_number' => $loan->loan_number,
                    'journal_entry_id' => $journal->id,
                    'amount' => $record->amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'loan', 'cashAccount', 'journalEntry', 'creator', 'confirmer',
            ]);
        }, attempts: 5);
    }

    public function createRepaymentDraft(
        User $actor,
        array $data,
    ): LoanRepayment {
        $validated = Validator::make($data, [
            'loan_id' => ['required', 'integer', 'exists:loans,id'],
            'repayment_date' => ['required', 'date'],
            'principal_amount' => [
                'required', 'numeric', 'min:0', 'decimal:0,2',
                'max:999999999999.99',
            ],
            'interest_amount' => [
                'required', 'numeric', 'min:0', 'decimal:0,2',
                'max:999999999999.99',
            ],
            'other_charges' => [
                'nullable', 'numeric', 'min:0', 'decimal:0,2',
            ],
            'cash_account_id' => [
                'required', 'integer', 'exists:chart_of_accounts,id',
            ],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ])->validate();

        $otherCharges = $validated['other_charges'] ?? '0.00';

        if ((float) $otherCharges > 0) {
            throw ValidationException::withMessages([
                'other_charges' => 'Other charges are not enabled until a designated expense account is configured.',
            ]);
        }

        $principal = $this->toCents($validated['principal_amount']);
        $interest = $this->toCents($validated['interest_amount']);

        if ($principal + $interest <= 0) {
            throw ValidationException::withMessages([
                'principal_amount' => 'A repayment must include principal or interest.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $validated,
            $principal,
            $interest,
        ): LoanRepayment {
            $loan = Loan::query()
                ->lockForUpdate()
                ->findOrFail($validated['loan_id']);

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages([
                    'loan_id' => 'Only active loans can receive repayments.',
                ]);
            }

            if (
                $loan->interest_type === 'none'
                && $interest > 0
            ) {
                throw ValidationException::withMessages([
                    'interest_amount' => 'This loan agreement does not charge interest.',
                ]);
            }

            $cash = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($validated['cash_account_id']);

            $this->assertCashAccount($cash);
            $this->assertFiscalDate($validated['repayment_date']);

            $outstanding = $this->toCents(
                $loan->disbursements()
                    ->where('status', 'confirmed')
                    ->sum('amount'),
            ) - $this->toCents(
                $loan->repayments()
                    ->where('status', 'confirmed')
                    ->sum('principal_amount'),
            );

            $pendingPrincipal = $this->toCents(
                $loan->repayments()
                    ->whereIn('status', ['draft', 'pending_accounting'])
                    ->sum('principal_amount'),
            );

            if ($principal > $outstanding - $pendingPrincipal) {
                throw ValidationException::withMessages([
                    'principal_amount' => 'Principal repayment exceeds the available outstanding principal.',
                ]);
            }

            $total = $principal + $interest;

            $repayment = LoanRepayment::query()->create([
                'repayment_number' => app(CodeGenerator::class)->generate(
                    new LoanRepayment(),
                    'repayment_number',
                    'LRP-' . now()->format('Y'),
                    padding: 5,
                ),
                'loan_id' => $loan->id,
                'repayment_date' => $validated['repayment_date'],
                'principal_amount' => $this->money($principal),
                'interest_amount' => $this->money($interest),
                'other_charges' => '0.00',
                'total_amount' => $this->money($total),
                'cash_account_id' => $cash->id,
                'interest_account_id' => $interest > 0
                    ? $this->interestExpenseAccount($actor)->id
                    : null,
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            AuditEvent::record(
                'finance.loan.repayment_created',
                $repayment,
                [
                    'loan_number' => $loan->loan_number,
                    'repayment_number' => $repayment->repayment_number,
                    'principal_amount' => $repayment->principal_amount,
                    'interest_amount' => $repayment->interest_amount,
                    'total_amount' => $repayment->total_amount,
                ],
                causer: $actor,
            );

            return $repayment->fresh([
                'loan', 'cashAccount', 'interestAccount', 'creator',
            ]);
        }, attempts: 5);
    }

    public function confirmRepayment(
        LoanRepayment $repayment,
        User $actor,
    ): LoanRepayment {
        return DB::transaction(function () use ($repayment, $actor): LoanRepayment {
            $record = LoanRepayment::query()
                ->lockForUpdate()
                ->findOrFail($repayment->id);

            if ($record->status !== 'draft' || $record->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'status' => 'Only unconfirmed draft repayments can be confirmed.',
                ]);
            }

            $loan = Loan::query()
                ->lockForUpdate()
                ->findOrFail($record->loan_id);

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages([
                    'loan_id' => 'The loan must be active before repayment.',
                ]);
            }

            $cash = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($record->cash_account_id);

            $liability = $this->loanLiabilityAccount($actor);
            $this->assertCashAccount($cash);
            $this->assertFiscalDate($record->repayment_date->toDateString());

            $principal = $this->toCents($record->principal_amount);
            $interest = $this->toCents($record->interest_amount);

            $outstanding = $this->toCents(
                $loan->disbursements()
                    ->where('status', 'confirmed')
                    ->sum('amount'),
            ) - $this->toCents(
                $loan->repayments()
                    ->where('status', 'confirmed')
                    ->sum('principal_amount'),
            );

            $otherReservations = $this->toCents(
                $loan->repayments()
                    ->whereIn('status', ['draft', 'pending_accounting'])
                    ->whereKeyNot($record->id)
                    ->sum('principal_amount'),
            );

            if ($principal > $outstanding - $otherReservations) {
                throw ValidationException::withMessages([
                    'principal_amount' => 'Principal repayment exceeds the outstanding balance after other repayment reservations.',
                ]);
            }

            $lines = [];

            if ($principal > 0) {
                $lines[] = [
                    'chart_of_account_id' => $liability->id,
                    'description' => 'Loan principal repayment: ' . $loan->loan_number,
                    'debit' => $record->principal_amount,
                    'credit' => '0.00',
                ];
            }

            if ($interest > 0) {
                if ($loan->interest_type === 'none') {
                    throw ValidationException::withMessages([
                        'interest_amount' => 'This loan agreement does not charge interest.',
                    ]);
                }

                $interestAccount = $this->interestExpenseAccount($actor);

                $lines[] = [
                    'chart_of_account_id' => $interestAccount->id,
                    'description' => 'Loan interest expense: ' . $loan->loan_number,
                    'debit' => $record->interest_amount,
                    'credit' => '0.00',
                ];
            }

            $lines[] = [
                'chart_of_account_id' => $cash->id,
                'description' => 'Loan repayment paid',
                'debit' => '0.00',
                'credit' => $record->total_amount,
            ];

            $fiscalYear = $this->fiscalYearFor(
                $record->repayment_date->toDateString(),
            );

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $record->repayment_date->toDateString(),
                'description' => 'Loan repayment: ' . $loan->loan_number,
                'reference' => $record->repayment_number,
                'source_type' => LoanRepayment::class,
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
                'finance.loan.repayment_submitted_for_accounting',
                $record,
                [
                    'loan_number' => $loan->loan_number,
                    'journal_entry_id' => $journal->id,
                    'principal_amount' => $record->principal_amount,
                    'interest_amount' => $record->interest_amount,
                    'total_amount' => $record->total_amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'loan', 'cashAccount', 'interestAccount',
                'journalEntry', 'creator', 'confirmer',
            ]);
        }, attempts: 5);
    }

    public function finalizePostedDisbursement(
        JournalEntry $journal,
        User $actor,
    ): LoanDisbursement {
        return DB::transaction(function () use ($journal, $actor): LoanDisbursement {
            if (
                $journal->source_type !== LoanDisbursement::class
                || $journal->source_id === null
                || $journal->reversal_of_id !== null
                || $journal->status !== JournalEntry::STATUS_POSTED
            ) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A posted original loan disbursement journal is required.',
                ]);
            }

            $record = LoanDisbursement::query()
                ->lockForUpdate()
                ->findOrFail($journal->source_id);

            if ((int) $record->journal_entry_id !== (int) $journal->id) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'The posted journal does not match this loan disbursement.',
                ]);
            }

            if ($record->status === 'confirmed') {
                return $record->fresh([
                    'loan', 'cashAccount', 'journalEntry', 'creator', 'confirmer',
                ]);
            }

            if ($record->status !== 'pending_accounting') {
                throw ValidationException::withMessages([
                    'status' => 'Only disbursements awaiting accounting posting can be finalized.',
                ]);
            }

            $loan = Loan::query()->lockForUpdate()->findOrFail($record->loan_id);

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages([
                    'loan_id' => 'The loan must remain active when the disbursement is posted.',
                ]);
            }

            $confirmed = $this->toCents(
                $loan->disbursements()
                    ->where('status', 'confirmed')
                    ->sum('amount'),
            );

            $otherReservations = $this->toCents(
                $loan->disbursements()
                    ->whereIn('status', ['draft', 'pending_accounting'])
                    ->whereKeyNot($record->id)
                    ->sum('amount'),
            );

            if (
                $confirmed + $otherReservations + $this->toCents($record->amount)
                > $this->toCents($loan->principal_amount)
            ) {
                throw ValidationException::withMessages([
                    'amount' => 'Posting this disbursement would exceed the agreed loan principal.',
                ]);
            }

            $record->update([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'finance.loan.disbursement_confirmed',
                $record,
                [
                    'loan_number' => $loan->loan_number,
                    'journal_entry_id' => $journal->id,
                    'amount' => $record->amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'loan', 'cashAccount', 'journalEntry', 'creator', 'confirmer',
            ]);
        }, attempts: 5);
    }

    public function finalizePostedRepayment(
        JournalEntry $journal,
        User $actor,
    ): LoanRepayment {
        return DB::transaction(function () use ($journal, $actor): LoanRepayment {
            if (
                $journal->source_type !== LoanRepayment::class
                || $journal->source_id === null
                || $journal->reversal_of_id !== null
                || $journal->status !== JournalEntry::STATUS_POSTED
            ) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A posted original loan repayment journal is required.',
                ]);
            }

            $record = LoanRepayment::query()
                ->lockForUpdate()
                ->findOrFail($journal->source_id);

            if ((int) $record->journal_entry_id !== (int) $journal->id) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'The posted journal does not match this loan repayment.',
                ]);
            }

            if ($record->status === 'confirmed') {
                return $record->fresh([
                    'loan', 'cashAccount', 'interestAccount',
                    'journalEntry', 'creator', 'confirmer',
                ]);
            }

            if ($record->status !== 'pending_accounting') {
                throw ValidationException::withMessages([
                    'status' => 'Only repayments awaiting accounting posting can be finalized.',
                ]);
            }

            $loan = Loan::query()->lockForUpdate()->findOrFail($record->loan_id);

            if ($loan->status !== 'active') {
                throw ValidationException::withMessages([
                    'loan_id' => 'The loan must remain active when the repayment is posted.',
                ]);
            }

            $principalCents = $this->toCents($record->principal_amount);
            $interestCents = $this->toCents($record->interest_amount);
            $otherChargesCents = $this->toCents($record->other_charges);
            $totalCents = $this->toCents($record->total_amount);

            if (
                $otherChargesCents !== 0
                || $principalCents + $interestCents !== $totalCents
                || $totalCents <= 0
            ) {
                throw ValidationException::withMessages([
                    'total_amount' => 'The repayment total must equal principal plus interest, and unsupported other charges must be zero.',
                ]);
            }

            if (
                $loan->interest_type === 'none'
                && $this->toCents($record->interest_amount) > 0
            ) {
                throw ValidationException::withMessages([
                    'interest_amount' => 'This loan agreement does not charge interest.',
                ]);
            }

            $outstanding = $this->toCents(
                $loan->disbursements()
                    ->where('status', 'confirmed')
                    ->sum('amount'),
            ) - $this->toCents(
                $loan->repayments()
                    ->where('status', 'confirmed')
                    ->sum('principal_amount'),
            );

            $otherReservations = $this->toCents(
                $loan->repayments()
                    ->whereIn('status', ['draft', 'pending_accounting'])
                    ->whereKeyNot($record->id)
                    ->sum('principal_amount'),
            );

            if (
                $this->toCents($record->principal_amount)
                > $outstanding - $otherReservations
            ) {
                throw ValidationException::withMessages([
                    'principal_amount' => 'Posting this repayment would exceed the outstanding loan principal.',
                ]);
            }

            $record->update([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'finance.loan.repayment_confirmed',
                $record,
                [
                    'loan_number' => $loan->loan_number,
                    'journal_entry_id' => $journal->id,
                    'principal_amount' => $record->principal_amount,
                    'interest_amount' => $record->interest_amount,
                    'total_amount' => $record->total_amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'loan', 'cashAccount', 'interestAccount',
                'journalEntry', 'creator', 'confirmer',
            ]);
        }, attempts: 5);
    }

    private function loanLiabilityAccount(User $actor): ChartOfAccount
    {
        return $this->resolveLoanAccount(
            $actor,
            ChartOfAccount::TYPE_LIABILITY,
            'loan_payable',
            'Loan Payable',
        );
    }

    private function interestExpenseAccount(User $actor): ChartOfAccount
    {
        return $this->resolveLoanAccount(
            $actor,
            ChartOfAccount::TYPE_EXPENSE,
            'interest_expense',
            'Interest Expense',
        );
    }

    private function resolveLoanAccount(
        User $actor,
        string $type,
        string $subtype,
        string $name,
    ): ChartOfAccount {
        $accounts = ChartOfAccount::query()
            ->where('account_type', $type)
            ->where('account_subtype', $subtype)
            ->lockForUpdate()
            ->get();

        if ($accounts->count() > 1) {
            throw ValidationException::withMessages([
                'account' => "Multiple accounts use the {$subtype} classification. Please review Chart of Accounts.",
            ]);
        }

        $account = $accounts->first();

        if (! $account) {
            $account = app(ChartOfAccountService::class)->create($actor, [
                'name' => $name,
                'account_type' => $type,
                'account_subtype' => $subtype,
                'parent_id' => null,
                'is_group' => false,
                'is_active' => true,
            ]);
        }

        if (
            ! $account->isPostable()
            || $account->account_type !== $type
            || $account->account_subtype !== $subtype
        ) {
            throw ValidationException::withMessages([
                'account' => "The {$name} account exists but is not active and postable. Please review Chart of Accounts.",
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

    private function assertFiscalDate(string $date): void
    {
        $this->fiscalYearFor($date);
    }

    private function fiscalYearFor(string $date): FiscalYear
    {
        $fiscalYear = FiscalYear::query()
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->first();

        if (! $fiscalYear || ! $fiscalYear->isOpen()) {
            throw ValidationException::withMessages([
                'date' => 'The transaction date must belong to an open fiscal year.',
            ]);
        }

        return $fiscalYear;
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
