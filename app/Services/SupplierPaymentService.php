<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPaymentService
{
    private const PAYABLES_SUBTYPE = 'accounts_payable';

    public function createDraft(User $actor, array $data): SupplierPayment
    {
        validator($data, [
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'payment_date' => ['required', 'date'],
            'payment_method' => [
                'required',
                'in:cash,bank_transfer,mobile_money,card_other',
            ],
            'chart_of_account_id' => [
                'required',
                'integer',
                'exists:chart_of_accounts,id',
            ],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.supplier_invoice_id' => [
                'required',
                'integer',
                'distinct',
                'exists:supplier_invoices,id',
            ],
            'allocations.*.amount' => ['required', 'numeric', 'gt:0'],
        ])->validate();

        return DB::transaction(function () use ($actor, $data): SupplierPayment {
            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($data['supplier_id']);

            if ($supplier->status !== 'active') {
                throw ValidationException::withMessages([
                    'supplier_id' => 'Only active suppliers can receive payments.',
                ]);
            }

            $account = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($data['chart_of_account_id']);

            $this->ensureCashAccountMatchesMethod(
                $account,
                $data['payment_method'],
            );

            $paymentAmountCents = $this->toCents($data['amount']);
            $allocationTotalCents = 0;

            if ($paymentAmountCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount must be greater than zero.',
                ]);
            }

            $validatedAllocations = [];

            foreach ($data['allocations'] as $allocation) {
                $invoice = SupplierInvoice::query()
                    ->lockForUpdate()
                    ->findOrFail($allocation['supplier_invoice_id']);

                if ((int) $invoice->supplier_id !== (int) $supplier->id) {
                    throw ValidationException::withMessages([
                        'allocations' => 'Every invoice must belong to the selected supplier.',
                    ]);
                }

                if (! $invoice->isConfirmed()) {
                    throw ValidationException::withMessages([
                        'allocations' => "Supplier invoice {$invoice->invoice_number} must be confirmed before payment.",
                    ]);
                }

                $this->ensureInvoiceBalanceConsistent($invoice);

                $allocationCents = $this->toCents($allocation['amount']);

                if ($allocationCents <= 0) {
                    throw ValidationException::withMessages([
                        'allocations' => 'Every allocation must be greater than zero.',
                    ]);
                }

                $balanceCents = $this->toCents($invoice->balance_due);

                if ($allocationCents > $balanceCents) {
                    throw ValidationException::withMessages([
                        'allocations' => "Allocation exceeds the outstanding balance of invoice {$invoice->invoice_number}.",
                    ]);
                }

                $allocationTotalCents += $allocationCents;

                $validatedAllocations[] = [
                    'invoice' => $invoice,
                    'amount_cents' => $allocationCents,
                ];
            }

            if ($allocationTotalCents !== $paymentAmountCents) {
                throw ValidationException::withMessages([
                    'allocations' => 'The total allocated amount must equal the payment amount exactly.',
                ]);
            }

            $payment = SupplierPayment::query()->create([
                'supplier_id' => $supplier->id,
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'chart_of_account_id' => $account->id,
                'amount' => $this->formatCents($paymentAmountCents),
                'reference_number' => $data['reference_number'] ?? null,
                'status' => SupplierPayment::STATUS_DRAFT,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($validatedAllocations as $allocation) {
                $payment->allocations()->create([
                    'supplier_invoice_id' => $allocation['invoice']->id,
                    'amount' => $this->formatCents($allocation['amount_cents']),
                ]);
            }

            AuditEvent::record(
                'procurement.supplier_payment.created',
                $payment,
                [
                    'payment_number' => $payment->payment_number,
                    'supplier_id' => $supplier->id,
                    'amount' => $payment->amount,
                    'payment_method' => $payment->payment_method,
                    'allocations_count' => count($validatedAllocations),
                ],
                causer: $actor,
            );

            return $payment->fresh([
                'supplier',
                'chartOfAccount',
                'allocations.supplierInvoice',
            ]);
        }, attempts: 5);
    }

    public function confirm(
        SupplierPayment $supplierPayment,
        User $actor,
    ): SupplierPayment {
        return DB::transaction(function () use (
            $supplierPayment,
            $actor,
        ): SupplierPayment {
            $payment = SupplierPayment::query()
                ->lockForUpdate()
                ->with('allocations')
                ->findOrFail($supplierPayment->id);

            if ($payment->status !== SupplierPayment::STATUS_DRAFT) {
                throw ValidationException::withMessages([
                    'status' => 'Only draft supplier payments can be confirmed.',
                ]);
            }

            if ($payment->allocations->isEmpty()) {
                throw ValidationException::withMessages([
                    'allocations' => 'A supplier payment must have at least one invoice allocation.',
                ]);
            }

            if (JournalEntry::query()
                ->where('source_type', 'supplier_payment')
                ->where('source_id', $payment->id)
                ->lockForUpdate()
                ->exists()) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A Finance journal already exists for this supplier payment.',
                ]);
            }

            $supplier = Supplier::query()
                ->lockForUpdate()
                ->findOrFail($payment->supplier_id);

            if ($supplier->status !== 'active') {
                throw ValidationException::withMessages([
                    'supplier_id' => 'The supplier must be active to confirm this payment.',
                ]);
            }

            $paymentAccount = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($payment->chart_of_account_id);

            $this->ensureCashAccountMatchesMethod(
                $paymentAccount,
                $payment->payment_method,
            );

            $allocationTotalCents = 0;
            $lockedInvoices = [];

            foreach ($payment->allocations as $allocation) {
                $invoice = SupplierInvoice::query()
                    ->lockForUpdate()
                    ->findOrFail($allocation->supplier_invoice_id);

                if ((int) $invoice->supplier_id !== (int) $payment->supplier_id) {
                    throw ValidationException::withMessages([
                        'allocations' => 'An allocated invoice belongs to a different supplier.',
                    ]);
                }

                if (! $invoice->isConfirmed()) {
                    throw ValidationException::withMessages([
                        'allocations' => "Invoice {$invoice->invoice_number} is not in a payable status.",
                    ]);
                }

                $this->ensureInvoiceBalanceConsistent($invoice);

                $allocationCents = $this->toCents($allocation->amount);
                $balanceCents = $this->toCents($invoice->balance_due);

                if ($allocationCents <= 0 || $allocationCents > $balanceCents) {
                    throw ValidationException::withMessages([
                        'allocations' => "The outstanding balance of invoice {$invoice->invoice_number} has changed. Review the allocation.",
                    ]);
                }

                $allocationTotalCents += $allocationCents;

                $lockedInvoices[] = [
                    'invoice' => $invoice,
                    'allocation_cents' => $allocationCents,
                ];
            }

            $paymentAmountCents = $this->toCents($payment->amount);

            if (
                $allocationTotalCents !== $paymentAmountCents
                || $paymentAmountCents <= 0
            ) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment amount must equal the sum of its invoice allocations.',
                ]);
            }

            $entryDate = Carbon::parse($payment->payment_date)->toDateString();
            $fiscalYear = $this->findOpenFiscalYear($entryDate);

            $payablesAccount = $this->findRequiredAccount(
                self::PAYABLES_SUBTYPE,
                ChartOfAccount::TYPE_LIABILITY,
                'Accounts Payable',
            );

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $entryDate,
                'description' => 'Supplier payment '.$payment->payment_number,
                'reference' => $payment->reference_number ?: $payment->payment_number,
                'source_type' => 'supplier_payment',
                'source_id' => $payment->id,
                'lines' => [
                    [
                        'chart_of_account_id' => $payablesAccount->id,
                        'description' => 'Reduce supplier payable - '.$payment->payment_number,
                        'debit' => $this->formatCents($paymentAmountCents),
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $paymentAccount->id,
                        'description' => 'Supplier payment from '.$paymentAccount->name,
                        'debit' => '0.00',
                        'credit' => $this->formatCents($paymentAmountCents),
                    ],
                ],
            ]);

            foreach ($lockedInvoices as $row) {
                /** @var SupplierInvoice $invoice */
                $invoice = $row['invoice'];

                $newPaidCents = $this->toCents($invoice->paid_amount)
                    + $row['allocation_cents'];

                $newBalanceCents = $this->toCents($invoice->total_amount)
                    - $newPaidCents;

                if ($newBalanceCents < 0) {
                    throw ValidationException::withMessages([
                        'allocations' => "Payment would overpay invoice {$invoice->invoice_number}.",
                    ]);
                }

                $invoice->update([
                    'paid_amount' => $this->formatCents($newPaidCents),
                    'balance_due' => $this->formatCents($newBalanceCents),
                    'status' => $newBalanceCents === 0
                        ? SupplierInvoice::STATUS_PAID
                        : SupplierInvoice::STATUS_PARTIALLY_PAID,
                ]);
            }

            $payment->update([
                'status' => SupplierPayment::STATUS_CONFIRMED,
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'procurement.supplier_payment.confirmed',
                $payment,
                [
                    'payment_number' => $payment->payment_number,
                    'amount' => $payment->amount,
                    'journal_entry_id' => $journal->id,
                    'invoices_count' => count($lockedInvoices),
                ],
                causer: $actor,
            );

            return $payment->fresh([
                'supplier',
                'chartOfAccount',
                'allocations.supplierInvoice',
                'journalEntry',
            ]);
        }, attempts: 5);
    }

    private function ensureInvoiceBalanceConsistent(SupplierInvoice $invoice): void
    {
        $totalCents = $this->toCents($invoice->total_amount);
        $paidCents = $this->toCents($invoice->paid_amount);
        $balanceCents = $this->toCents($invoice->balance_due);

        $amountsAreConsistent = $totalCents > 0
            && $paidCents >= 0
            && $balanceCents >= 0
            && ($paidCents + $balanceCents) === $totalCents;

        $statusIsConsistent = match ($invoice->status) {
            SupplierInvoice::STATUS_CONFIRMED =>
                $paidCents === 0 && $balanceCents === $totalCents,
            SupplierInvoice::STATUS_PARTIALLY_PAID =>
                $paidCents > 0 && $balanceCents > 0,
            SupplierInvoice::STATUS_PAID =>
                $paidCents > 0 && $balanceCents === 0,
            default => false,
        };

        if (! $amountsAreConsistent || ! $statusIsConsistent) {
            throw ValidationException::withMessages([
                'allocations' => "The paid amount, outstanding balance, and status of supplier invoice {$invoice->invoice_number} are inconsistent. Correct the invoice before making a payment.",
            ]);
        }
    }

    private function ensureCashAccountMatchesMethod(
        ChartOfAccount $account,
        string $method,
    ): void {
        if (
            ! $account->isPostable()
            || $account->account_type !== ChartOfAccount::TYPE_ASSET
            || ! $account->is_cash_account
        ) {
            throw ValidationException::withMessages([
                'chart_of_account_id' => 'Select an active, postable Cash/Bank/Mobile Money account. Group and non-cash accounts cannot receive supplier payments.',
            ]);
        }

        $valid = match ($method) {
            'cash' => $account->account_subtype === null
                || $account->account_subtype === '',
            'bank_transfer' => $account->account_subtype === 'bank',
            'mobile_money' => $account->account_subtype === 'mobile_money',
            'card_other' => true,
            default => false,
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                'chart_of_account_id' => 'The selected cash/bank account does not match the payment method.',
            ]);
        }
    }

    private function findOpenFiscalYear(string $date): FiscalYear
    {
        $years = FiscalYear::query()
            ->where('status', FiscalYear::STATUS_OPEN)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->lockForUpdate()
            ->get();

        if ($years->count() !== 1) {
            throw ValidationException::withMessages([
                'fiscal_year_id' => 'Exactly one open fiscal year must contain the supplier payment date.',
            ]);
        }

        return $years->first();
    }

    private function findRequiredAccount(
        string $subtype,
        string $accountType,
        string $label,
    ): ChartOfAccount {
        $accounts = ChartOfAccount::query()
            ->where('account_subtype', $subtype)
            ->where('account_type', $accountType)
            ->where('is_active', true)
            ->where('is_group', false)
            ->lockForUpdate()
            ->get();

        if ($accounts->count() !== 1 || ! $accounts->first()->isPostable()) {
            throw ValidationException::withMessages([
                'chart_of_accounts' => "Finance requires exactly one active, postable {$label} account with subtype '{$subtype}'.",
            ]);
        }

        return $accounts->first();
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function formatCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad(
            (string) ($amount % 100),
            2,
            '0',
            STR_PAD_LEFT,
        );
    }
}
