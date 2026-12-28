<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\FinancePaymentAllocation;
use App\Models\FinanceReceipt;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FinancePaymentService
{
    private const RECEIVABLE_CODE = '1002';

    public function createDraft(User $actor, array $data): FinancePayment
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): FinancePayment {
            $cashAccount = $this->cashAccount(
                (int) $validated['cash_account_id'],
                $validated['payment_method'],
            );

            $paymentDate = Carbon::parse($validated['payment_date'])->toDateString();
            $paymentCents = $this->toCents($validated['amount']);

            $allocations = collect($validated['allocations'])
                ->sortBy('finance_invoice_id')
                ->values();

            $allocationTotal = 0;
            $lockedInvoices = [];

            foreach ($allocations as $index => $allocation) {
                $invoiceId = (int) $allocation['finance_invoice_id'];

                if (isset($lockedInvoices[$invoiceId])) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}.finance_invoice_id" =>
                            'An invoice can appear only once in a payment allocation.',
                    ]);
                }

                $invoice = FinanceInvoice::query()
                    ->lockForUpdate()
                    ->findOrFail($invoiceId);

                if (! in_array($invoice->status, ['issued', 'partially_paid'], true)) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}.finance_invoice_id" =>
                            'Only issued or partially paid invoices can receive payments.',
                    ]);
                }

                $this->assertInvoiceJournalPosted(
                    $invoice,
                    "allocations.{$index}.finance_invoice_id",
                );

                if ($paymentDate < $invoice->invoice_date->toDateString()) {
                    throw ValidationException::withMessages([
                        'payment_date' =>
                            'Payment date cannot be earlier than the invoice date.',
                    ]);
                }

                $amountCents = $this->toCents($allocation['amount']);

                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}.amount" =>
                            'Allocation amount must be greater than zero.',
                    ]);
                }

                $pendingReservedCents = $this->pendingReservations(
                    $invoice->id,
                );

                $availableCents = $this->toCents($invoice->balance_due)
                    - $pendingReservedCents;

                if ($amountCents > $availableCents) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}.amount" =>
                            'Allocation exceeds the invoice balance available after other pending payment reservations.',
                    ]);
                }

                $lockedInvoices[$invoiceId] = $invoice;
                $allocationTotal += $amountCents;
            }

            if ($allocationTotal !== $paymentCents) {
                throw ValidationException::withMessages([
                    'allocations' =>
                        'The sum of invoice allocations must exactly equal the payment amount.',
                ]);
            }

            $payment = FinancePayment::query()->create([
                'payment_number' => app(CodeGenerator::class)->generate(
                    new FinancePayment(),
                    'payment_number',
                    'PAY-' . Carbon::parse($paymentDate)->format('Y'),
                    padding: 5,
                ),
                'payment_date' => $paymentDate,
                'amount' => $this->money($paymentCents),
                'payment_method' => $validated['payment_method'],
                'cash_account_id' => $cashAccount->id,
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($allocations as $allocation) {
                FinancePaymentAllocation::query()->create([
                    'finance_payment_id' => $payment->id,
                    'finance_invoice_id' => $allocation['finance_invoice_id'],
                    'amount' => $this->money(
                        $this->toCents($allocation['amount']),
                    ),
                    'allocated_at' => $paymentDate,
                ]);
            }

            AuditEvent::record(
                'finance.payment.created',
                $payment,
                [
                    'payment_number' => $payment->payment_number,
                    'amount' => $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'allocation_count' => $allocations->count(),
                ],
                causer: $actor,
            );

            return $payment->fresh([
                'cashAccount',
                'allocations.invoice',
                'creator',
            ]);
        }, attempts: 5);
    }

    public function confirm(
        FinancePayment $payment,
        User $actor,
    ): FinancePayment {
        return DB::transaction(function () use ($payment, $actor): FinancePayment {
            $record = FinancePayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft payments can be confirmed.',
                ]);
            }

            if ($record->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'journal_entry_id' =>
                        'This payment already has a journal entry.',
                ]);
            }

            $allocations = $record->allocations()
                ->orderBy('finance_invoice_id')
                ->lockForUpdate()
                ->get();

            if ($allocations->isEmpty()) {
                throw ValidationException::withMessages([
                    'allocations' =>
                        'A payment must be allocated to at least one invoice.',
                ]);
            }

            $cash = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($record->cash_account_id);

            $this->assertCashAccount($cash, $record->payment_method);

            $receivable = ChartOfAccount::query()
                ->where('code', self::RECEIVABLE_CODE)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $receivable->isPostable()
                || $receivable->account_type !== ChartOfAccount::TYPE_ASSET) {
                throw ValidationException::withMessages([
                    'receivable_account_id' =>
                        'Accounts Receivable must be active and postable.',
                ]);
            }

            $paymentDate = $record->payment_date->toDateString();
            $totalAllocatedCents = 0;

            foreach ($allocations as $index => $allocation) {
                $invoice = FinanceInvoice::query()
                    ->lockForUpdate()
                    ->findOrFail($allocation->finance_invoice_id);

                if (! in_array($invoice->status, ['issued', 'partially_paid'], true)) {
                    throw ValidationException::withMessages([
                        'allocations' =>
                            'An allocated invoice is no longer available for payment.',
                    ]);
                }

                $this->assertInvoiceJournalPosted(
                    $invoice,
                    'allocations',
                );

                if ($paymentDate < $invoice->invoice_date->toDateString()) {
                    throw ValidationException::withMessages([
                        'payment_date' =>
                            'Payment date cannot be earlier than an allocated invoice date.',
                    ]);
                }

                $amountCents = $this->toCents($allocation->amount);
                $pendingOtherCents = $this->pendingReservations(
                    $invoice->id,
                    excludingPaymentId: $record->id,
                );

                $availableCents = $this->toCents($invoice->balance_due)
                    - $pendingOtherCents;

                if ($amountCents <= 0 || $amountCents > $availableCents) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}.amount" =>
                            'The allocation exceeds the remaining invoice balance.',
                    ]);
                }

                $newPaidCents = $this->toCents($invoice->paid_amount)
                    + $amountCents;

                $newBalanceCents = $this->toCents($invoice->total_amount)
                    - $newPaidCents;

                if ($newBalanceCents < 0) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}.amount" =>
                            'An invoice cannot be overpaid through Finance Payment Collection.',
                    ]);
                }

                // Keep invoice balances unchanged until the payment journal is posted.
                $totalAllocatedCents += $amountCents;
            }

            if ($totalAllocatedCents !== $this->toCents($record->amount)) {
                throw ValidationException::withMessages([
                    'allocations' =>
                        'Payment allocations must exactly equal the payment amount.',
                ]);
            }

            $fiscalYear = FiscalYear::query()
                ->whereDate('starts_on', '<=', $paymentDate)
                ->whereDate('ends_on', '>=', $paymentDate)
                ->first();

            if (! $fiscalYear || ! $fiscalYear->isOpen()) {
                throw ValidationException::withMessages([
                    'payment_date' =>
                        'The payment date must belong to an open fiscal year.',
                ]);
            }

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $paymentDate,
                'description' => 'Invoice payment received: ' . $record->payment_number,
                'reference' => $record->payment_number,
                'source_type' => FinancePayment::class,
                'source_id' => $record->id,
                'lines' => [
                    [
                        'chart_of_account_id' => $cash->id,
                        'description' => 'Cash received - ' . $record->payment_number,
                        'debit' => $record->amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $receivable->id,
                        'description' => 'Accounts receivable settled - ' . $record->payment_number,
                        'debit' => '0.00',
                        'credit' => $record->amount,
                    ],
                ],
            ]);

            $record->update([
                'journal_entry_id' => $journal->id,
                'status' => 'pending_accounting',
            ]);

            AuditEvent::record(
                'finance.payment.submitted_for_accounting',
                $record,
                [
                    'payment_number' => $record->payment_number,
                    'journal_entry_id' => $journal->id,
                    'journal_entry_number' => $journal->entry_number,
                    'amount' => $record->amount,
                    'allocation_count' => $allocations->count(),
                ],
                causer: $actor,
            );

            return $record->fresh([
                'cashAccount',
                'allocations.invoice',
                'journalEntry',
                'creator',
            ]);
        }, attempts: 5);
    }

    public function finalizePostedPayment(
        \App\Models\JournalEntry $journal,
        User $actor,
    ): FinancePayment {
        if ($journal->source_type !== FinancePayment::class
            || ! $journal->source_id
            || $journal->reversal_of_id !== null
            || $journal->status !== \App\Models\JournalEntry::STATUS_POSTED) {
            throw ValidationException::withMessages([
                'journal_entry' => 'This journal is not an original Finance Payment journal.',
            ]);
        }

        return DB::transaction(function () use ($journal, $actor): FinancePayment {
            $record = FinancePayment::query()
                ->lockForUpdate()
                ->findOrFail($journal->source_id);

            if ((int) $record->journal_entry_id !== (int) $journal->id) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'The journal entry does not match the linked finance payment.',
                ]);
            }

            if ($record->status === 'confirmed') {
                if (! $record->receipt()->exists()) {
                    throw ValidationException::withMessages([
                        'receipt' => 'A confirmed payment is missing its receipt. Reconciliation is required.',
                    ]);
                }

                return $record->fresh([
                    'cashAccount',
                    'allocations.invoice',
                    'receipt',
                    'journalEntry',
                    'confirmer',
                ]);
            }

            if ($record->status !== 'pending_accounting') {
                throw ValidationException::withMessages([
                    'status' => 'Only payments awaiting accounting posting can be finalized.',
                ]);
            }

            $allocations = $record->allocations()
                ->orderBy('finance_invoice_id')
                ->lockForUpdate()
                ->get();

            if ($allocations->isEmpty()) {
                throw ValidationException::withMessages([
                    'allocations' => 'The payment has no invoice allocations.',
                ]);
            }

            $paymentDate = $record->payment_date->toDateString();
            $totalAllocatedCents = 0;
            $customerNames = [];

            foreach ($allocations as $index => $allocation) {
                $invoice = FinanceInvoice::query()
                    ->lockForUpdate()
                    ->findOrFail($allocation->finance_invoice_id);

                if (! in_array($invoice->status, ['issued', 'partially_paid'], true)) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}" => 'An allocated invoice is no longer available for settlement.',
                    ]);
                }

                if ($paymentDate < $invoice->invoice_date->toDateString()) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}" => 'Payment date cannot be earlier than an allocated invoice date.',
                    ]);
                }

                $this->assertInvoiceJournalPosted($invoice, "allocations.{$index}");

                $amountCents = $this->toCents($allocation->amount);
                $otherReservations = $this->pendingReservations(
                    $invoice->id,
                    excludingPaymentId: $record->id,
                );

                $availableCents = $this->toCents($invoice->balance_due)
                    - $otherReservations;

                if ($amountCents <= 0 || $amountCents > $availableCents) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}" => 'The allocation is greater than the invoice balance still available.',
                    ]);
                }

                $newPaidCents = $this->toCents($invoice->paid_amount)
                    + $amountCents;

                $newBalanceCents = $this->toCents($invoice->total_amount)
                    - $newPaidCents;

                if ($newBalanceCents < 0) {
                    throw ValidationException::withMessages([
                        "allocations.{$index}" => 'The invoice cannot be overpaid.',
                    ]);
                }

                $invoice->update([
                    'paid_amount' => $this->money($newPaidCents),
                    'balance_due' => $this->money($newBalanceCents),
                    'status' => $newBalanceCents === 0
                        ? 'paid'
                        : 'partially_paid',
                ]);

                $totalAllocatedCents += $amountCents;

                if ($invoice->customer_name) {
                    $customerNames[] = $invoice->customer_name;
                } elseif ($invoice->student) {
                    $customerNames[] = $invoice->student->full_name;
                }
            }

            if ($totalAllocatedCents !== $this->toCents($record->amount)) {
                throw ValidationException::withMessages([
                    'allocations' => 'Payment allocations do not equal the payment amount.',
                ]);
            }

            $existingReceipt = $record->receipt()->exists();

            if ($existingReceipt) {
                throw ValidationException::withMessages([
                    'receipt' => 'A receipt already exists for this payment. Reconciliation is required.',
                ]);
            }

            $uniqueNames = collect($customerNames)->filter()->unique()->values();

            $receivedFrom = $uniqueNames->count() === 1
                ? $uniqueNames->first()
                : ($uniqueNames->count() > 1 ? 'Multiple customers' : null);

            $record->update([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            $receipt = FinanceReceipt::query()->create([
                'receipt_number' => app(CodeGenerator::class)->generate(
                    new FinanceReceipt(),
                    'receipt_number',
                    'RCP-' . Carbon::parse($paymentDate)->format('Y'),
                    padding: 5,
                ),
                'finance_payment_id' => $record->id,
                'receipt_date' => $paymentDate,
                'received_from' => $receivedFrom,
                'notes' => 'Automatically issued after journal posting for payment ' . $record->payment_number,
                'issued_by' => $actor->id,
            ]);

            AuditEvent::record(
                'finance.payment.confirmed',
                $record,
                [
                    'payment_number' => $record->payment_number,
                    'journal_entry_id' => $journal->id,
                    'journal_entry_number' => $journal->entry_number,
                    'receipt_number' => $receipt->receipt_number,
                    'amount' => $record->amount,
                    'allocation_count' => $allocations->count(),
                ],
                causer: $actor,
            );

            return $record->fresh([
                'cashAccount',
                'allocations.invoice',
                'receipt',
                'journalEntry',
                'confirmer',
            ]);
        }, attempts: 5);
    }

    public function cancelDraft(
        FinancePayment $payment,
        User $actor,
        ?string $reason = null,
    ): FinancePayment {
        $reason = trim((string) $reason);

        if (mb_strlen($reason) > 5000) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Cancellation reason cannot exceed 5000 characters.',
            ]);
        }

        return DB::transaction(function () use (
            $payment,
            $actor,
            $reason,
        ): FinancePayment {
            $record = FinancePayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft payments can be cancelled. Confirmed payments require an accounting reversal.',
                ]);
            }

            if ($record->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'journal_entry_id' => 'A payment with an accounting journal cannot be cancelled as a draft.',
                ]);
            }

            if ($record->receipt()->exists()) {
                throw ValidationException::withMessages([
                    'receipt' => 'A payment with an issued receipt cannot be cancelled as a draft.',
                ]);
            }

            $record->update([
                'status' => 'cancelled',
            ]);

            AuditEvent::record(
                'finance.payment.cancelled',
                $record,
                [
                    'payment_number' => $record->payment_number,
                    'amount' => $record->amount,
                    'reason' => $reason !== ''
                        ? $reason
                        : 'Draft payment cancelled by authorized finance user.',
                    'allocation_count' => $record->allocations()->count(),
                ],
                causer: $actor,
            );

            return $record->fresh([
                'cashAccount',
                'allocations.invoice',
                'creator',
            ]);
        }, attempts: 5);
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'payment_date' => ['required', 'date'],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:1000000000',
            ],
            'payment_method' => [
                'required',
                'string',
                'in:cash,bank_transfer,mobile_money',
            ],
            'cash_account_id' => [
                'required',
                'integer',
                'exists:chart_of_accounts,id',
            ],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'allocations' => ['required', 'array', 'min:1', 'max:100'],
            'allocations.*.finance_invoice_id' => [
                'required',
                'integer',
                'distinct',
                'exists:finance_invoices,id',
            ],
            'allocations.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:1000000000',
            ],
        ])->validate();
    }

    private function assertInvoiceJournalPosted(
        FinanceInvoice $invoice,
        string $field,
    ): void {
        if (! $invoice->journal_entry_id) {
            throw ValidationException::withMessages([
                $field => 'The invoice has no accounting journal entry.',
            ]);
        }

        $journal = \App\Models\JournalEntry::query()
            ->lockForUpdate()
            ->find($invoice->journal_entry_id);

        if (! $journal || $journal->status !== \App\Models\JournalEntry::STATUS_POSTED) {
            throw ValidationException::withMessages([
                $field => 'The invoice accounting journal must be posted before payment can be recorded.',
            ]);
        }
    }

    private function pendingReservations(
        int $invoiceId,
        ?int $excludingPaymentId = null,
    ): int {
        $query = FinancePaymentAllocation::query()
            ->where('finance_invoice_id', $invoiceId)
            ->whereHas('payment', function ($paymentQuery) use ($excludingPaymentId): void {
                $paymentQuery->whereIn('status', ['draft', 'pending_accounting']);

                if ($excludingPaymentId !== null) {
                    $paymentQuery->where('id', '!=', $excludingPaymentId);
                }
            });

        return $query->get()
            ->sum(fn (FinancePaymentAllocation $allocation): int =>
                $this->toCents($allocation->amount)
            );
    }

    private function cashAccount(int $id, string $paymentMethod): ChartOfAccount
    {
        $account = ChartOfAccount::query()->findOrFail($id);

        $this->assertCashAccount($account, $paymentMethod);

        return $account;
    }

    private function assertCashAccount(
        ChartOfAccount $account,
        string $paymentMethod,
    ): void {
        $expectedCode = match ($paymentMethod) {
            'cash' => '1010',
            'bank_transfer' => '1020',
            'mobile_money' => '1030',
            default => null,
        };

        if (! $account->isPostable()
            || $account->account_type !== ChartOfAccount::TYPE_ASSET
            || ! $account->is_cash_account
            || $account->code !== $expectedCode) {
            throw ValidationException::withMessages([
                'cash_account_id' =>
                    'Select an active cash or bank account matching the payment method.',
            ]);
        }
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round(
            (float) $amount * 100,
            0,
            PHP_ROUND_HALF_UP,
        );
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
