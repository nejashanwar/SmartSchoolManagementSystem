<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\FeePayment;
use App\Models\StudentFeeCredit;
use App\Models\StudentFeeInvoice;
use App\Models\StudentFeePaymentAllocation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RecordStudentFeePayment
{
    public const METHOD_CASH = 'cash';
    public const METHOD_BANK_TRANSFER = 'bank_transfer';
    public const METHOD_MOBILE_MONEY = 'mobile_money';
    public const METHOD_CARD_OTHER = 'card_other';

    public function handle(StudentFeeInvoice $invoice, array $data): FeePayment
    {
        $validated = Validator::make($data, [
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:99999999.99',
            ],
            'payment_method' => [
                'required',
                Rule::in([
                    self::METHOD_CASH,
                    self::METHOD_BANK_TRANSFER,
                    self::METHOD_MOBILE_MONEY,
                    self::METHOD_CARD_OTHER,
                ]),
            ],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        $paymentCents = $this->toCents($validated['amount']);

        return DB::transaction(function () use (
            $invoice,
            $validated,
            $paymentCents,
        ): FeePayment {
            // Serialize payments for the same invoice.
            $lockedInvoice = StudentFeeInvoice::query()
                ->lockForUpdate()
                ->with('student')
                ->findOrFail($invoice->getKey());

            $registrationTotal = $this->toCents(
                $lockedInvoice->registration_fee_amount
            );

            $monthlyTotal = $this->toCents(
                $lockedInvoice->fee_amount
            );

            $creditAlreadyApplied = $this->toCents(
                $lockedInvoice->credit_applied
            );

            $payableTotal = $this->toCents(
                $lockedInvoice->payable_amount
            );

            $paymentIds = $lockedInvoice->payments()->select('id');

            $registrationPaid = $this->toCents(
                StudentFeePaymentAllocation::query()
                    ->whereIn('fee_payment_id', $paymentIds)
                    ->where('component', StudentFeePaymentAllocation::COMPONENT_REGISTRATION)
                    ->sum('amount')
            );

            $monthlyPaid = $this->toCents(
                StudentFeePaymentAllocation::query()
                    ->whereIn('fee_payment_id', $paymentIds)
                    ->where('component', StudentFeePaymentAllocation::COMPONENT_MONTHLY)
                    ->sum('amount')
            );

            $registrationDue = max(0, $registrationTotal - $registrationPaid);
            $monthlyDue = max(
                0,
                $monthlyTotal - $creditAlreadyApplied - $monthlyPaid
            );

            $outstanding = $registrationDue + $monthlyDue;

            if ($outstanding <= 0 || $lockedInvoice->status === 'paid') {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice has already been fully paid.',
                ]);
            }

            $receiptNumber = app(CodeGenerator::class)->generate(
                new FeePayment,
                'receipt_number',
                'MII-RCP-'.now()->format('Ymd'),
            );

            $payment = FeePayment::query()->create([
                'student_fee_invoice_id' => $lockedInvoice->id,
                'receipt_number' => $receiptNumber,
                'amount' => number_format($paymentCents / 100, 2, '.', ''),
                'payment_method' => $validated['payment_method'],
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'paid_at' => isset($validated['paid_at'])
                    ? CarbonImmutable::parse($validated['paid_at'])
                    : now(),
                'received_by' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            // Always allocate registration fee before monthly fee.
            $remaining = $paymentCents;

            $registrationAllocation = min($remaining, $registrationDue);

            if ($registrationAllocation > 0) {
                $payment->allocations()->create([
                    'component' => StudentFeePaymentAllocation::COMPONENT_REGISTRATION,
                    'amount' => $this->fromCents($registrationAllocation),
                ]);

                $remaining -= $registrationAllocation;
            }

            $monthlyAllocation = min($remaining, $monthlyDue);

            if ($monthlyAllocation > 0) {
                $payment->allocations()->create([
                    'component' => StudentFeePaymentAllocation::COMPONENT_MONTHLY,
                    'amount' => $this->fromCents($monthlyAllocation),
                ]);

                $remaining -= $monthlyAllocation;
            }

            // Any amount beyond this invoice becomes student credit.
            if ($remaining > 0) {
                $credit = StudentFeeCredit::query()->create([
                    'student_id' => $lockedInvoice->student_id,
                    'source_payment_id' => $payment->id,
                    'amount' => $this->fromCents($remaining),
                    'remaining_amount' => $this->fromCents($remaining),
                ]);

                AuditEvent::record('student_fee_credit.created', $credit, [
                    'student_id' => $lockedInvoice->student_id,
                    'source_payment_id' => $payment->id,
                    'amount' => $this->fromCents($remaining),
                ]);
            }

            $newRegistrationPaid = $registrationPaid + $registrationAllocation;
            $newMonthlyPaid = $monthlyPaid + $monthlyAllocation;
            $totalAllocated = $newRegistrationPaid + $newMonthlyPaid;

            $newStatus = $totalAllocated >= $payableTotal
                ? 'paid'
                : 'partial';

            $lockedInvoice->update([
                'status' => $newStatus,
            ]);

            AuditEvent::record('student_fee_payment.recorded', $payment, [
                'invoice_id' => $lockedInvoice->id,
                'student_id' => $lockedInvoice->student_id,
                'amount' => $this->fromCents($paymentCents),
                'payment_method' => $validated['payment_method'],
                'registration_allocated' => $this->fromCents($registrationAllocation),
                'monthly_allocated' => $this->fromCents($monthlyAllocation),
                'credit_generated' => $this->fromCents($remaining),
                'invoice_status' => $newStatus,
            ]);

            // Automatically create the Finance journal inside this transaction.
            $actor = auth()->user();

            if (! $actor instanceof \App\Models\User) {
                throw ValidationException::withMessages([
                    'finance' => 'An authenticated Admin or Cashier is required to record the fee payment in Finance.',
                ]);
            }

            app(FeeFinanceIntegrationService::class)->recordPayment(
                $payment,
                $actor,
            );

            app(CompleteStudentAcademicEnrollment::class)->handle(
                $lockedInvoice->fresh()
            );

            return $payment->load([
                'invoice',
                'receiver',
                'allocations',
                'generatedCredit',
            ]);
        });
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
