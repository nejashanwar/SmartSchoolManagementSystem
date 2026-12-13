<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\FeePayment;
use App\Models\FeeRefundRequest;
use App\Models\StudentFeeCredit;
use App\Models\StudentFeePaymentAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeRefundService
{
    public function requestPaymentRefund(
        FeePayment $payment,
        User $actor,
        string|int|float $amount,
        string $reason,
    ): FeeRefundRequest {
        $this->authorize($actor, 'Create:FeeRefundRequest');

        return DB::transaction(function () use ($payment, $actor, $amount, $reason) {
            $payment = FeePayment::query()
                ->lockForUpdate()
                ->with('allocations')
                ->findOrFail($payment->id);

            $requestedCents = $this->cents($amount);

            if ($requestedCents <= 0 || trim($reason) === '') {
                throw ValidationException::withMessages([
                    'amount' => 'Refund amount and reason are required.',
                ]);
            }

            $monthlyTotal = 0;
            $registrationTotal = 0;

            foreach ($payment->allocations as $allocation) {
                if ($allocation->component === StudentFeePaymentAllocation::COMPONENT_MONTHLY) {
                    $monthlyTotal += $this->cents($allocation->amount);
                } elseif ($allocation->component === StudentFeePaymentAllocation::COMPONENT_REGISTRATION) {
                    $registrationTotal += $this->cents($allocation->amount);
                } else {
                    throw ValidationException::withMessages([
                        'fee_payment' => 'Unsupported fee allocation component.',
                    ]);
                }
            }

            $reserved = FeeRefundRequest::query()
                ->where('fee_payment_id', $payment->id)
                ->whereIn('status', [
                    FeeRefundRequest::STATUS_PENDING,
                    FeeRefundRequest::STATUS_APPROVED,
                    FeeRefundRequest::STATUS_PAID,
                ])
                ->lockForUpdate()
                ->get();

            $monthlyReserved = $reserved->sum(fn ($r) => $this->cents($r->monthly_amount));
            $registrationReserved = $reserved->sum(fn ($r) => $this->cents($r->registration_amount));

            $monthlyAvailable = max(0, $monthlyTotal - $monthlyReserved);
            $registrationAvailable = max(0, $registrationTotal - $registrationReserved);
            $totalAvailable = $monthlyAvailable + $registrationAvailable;

            if ($requestedCents > $totalAvailable) {
                throw ValidationException::withMessages([
                    'amount' => 'The requested refund exceeds the remaining refundable amount.',
                ]);
            }

            // Business rule: refund monthly tuition first, then registration.
            $monthlyRefund = min($requestedCents, $monthlyAvailable);
            $registrationRefund = $requestedCents - $monthlyRefund;

            $refund = FeeRefundRequest::query()->create([
                'request_number' => app(CodeGenerator::class)->generate(
                    new FeeRefundRequest,
                    'request_number',
                    'MII-REF-'.now()->format('Ymd'),
                ),
                'refund_type' => FeeRefundRequest::TYPE_PAYMENT,
                'fee_payment_id' => $payment->id,
                'amount' => $this->money($requestedCents),
                'monthly_amount' => $this->money($monthlyRefund),
                'registration_amount' => $this->money($registrationRefund),
                'reason' => trim($reason),
                'status' => FeeRefundRequest::STATUS_PENDING,
                'requested_by' => $actor->id,
            ]);

            AuditEvent::record(
                'fee_refund.requested',
                $refund,
                [
                    'refund_type' => $refund->refund_type,
                    'payment_id' => $payment->id,
                    'amount' => $refund->amount,
                    'monthly_amount' => $refund->monthly_amount,
                    'registration_amount' => $refund->registration_amount,
                ],
                causer: $actor,
            );

            return $refund;
        }, attempts: 5);
    }

    public function requestCreditRefund(
        StudentFeeCredit $credit,
        User $actor,
        string|int|float $amount,
        string $reason,
    ): FeeRefundRequest {
        $this->authorize($actor, 'Create:FeeRefundRequest');

        return DB::transaction(function () use ($credit, $actor, $amount, $reason) {
            $credit = StudentFeeCredit::query()
                ->lockForUpdate()
                ->findOrFail($credit->id);

            $requestedCents = $this->cents($amount);

            if ($requestedCents <= 0 || trim($reason) === '') {
                throw ValidationException::withMessages([
                    'amount' => 'Refund amount and reason are required.',
                ]);
            }

            $reservedCents = FeeRefundRequest::query()
                ->where('student_fee_credit_id', $credit->id)
                ->whereIn('status', [
                    FeeRefundRequest::STATUS_PENDING,
                    FeeRefundRequest::STATUS_APPROVED,
                ])
                ->lockForUpdate()
                ->get()
                ->sum(fn ($r) => $this->cents($r->amount));

            $availableCents = max(
                0,
                $this->cents($credit->remaining_amount) - $reservedCents,
            );

            if ($requestedCents > $availableCents) {
                throw ValidationException::withMessages([
                    'amount' => 'Credit refund cannot exceed the unused student credit balance.',
                ]);
            }

            $refund = FeeRefundRequest::query()->create([
                'request_number' => app(CodeGenerator::class)->generate(
                    new FeeRefundRequest,
                    'request_number',
                    'MII-REF-'.now()->format('Ymd'),
                ),
                'refund_type' => FeeRefundRequest::TYPE_CREDIT,
                'student_fee_credit_id' => $credit->id,
                'amount' => $this->money($requestedCents),
                'monthly_amount' => '0.00',
                'registration_amount' => '0.00',
                'reason' => trim($reason),
                'status' => FeeRefundRequest::STATUS_PENDING,
                'requested_by' => $actor->id,
            ]);

            AuditEvent::record(
                'fee_refund.credit_requested',
                $refund,
                [
                    'credit_id' => $credit->id,
                    'amount' => $refund->amount,
                ],
                causer: $actor,
            );

            return $refund;
        }, attempts: 5);
    }

    public function approve(
        FeeRefundRequest $refund,
        User $actor,
        ?string $notes = null,
    ): FeeRefundRequest {
        $this->authorize($actor, 'Approve:FeeRefundRequest');

        return DB::transaction(function () use ($refund, $actor, $notes) {
            $refund = FeeRefundRequest::query()->lockForUpdate()->findOrFail($refund->id);

            if ($refund->status !== FeeRefundRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending refund requests can be approved.',
                ]);
            }

            $refund->update([
                'status' => FeeRefundRequest::STATUS_APPROVED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            AuditEvent::record('fee_refund.approved', $refund, [], causer: $actor);

            return $refund->refresh();
        }, attempts: 5);
    }

    public function reject(
        FeeRefundRequest $refund,
        User $actor,
        string $reason,
    ): FeeRefundRequest {
        $this->authorize($actor, 'Reject:FeeRefundRequest');

        return DB::transaction(function () use ($refund, $actor, $reason) {
            $refund = FeeRefundRequest::query()->lockForUpdate()->findOrFail($refund->id);

            if (
                $refund->status !== FeeRefundRequest::STATUS_PENDING
                || trim($reason) === ''
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending requests can be rejected, and a reason is required.',
                ]);
            }

            $refund->update([
                'status' => FeeRefundRequest::STATUS_REJECTED,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => trim($reason),
            ]);

            AuditEvent::record('fee_refund.rejected', $refund, [
                'reason' => trim($reason),
            ], causer: $actor);

            return $refund->refresh();
        }, attempts: 5);
    }

    public function complete(
        FeeRefundRequest $refund,
        User $actor,
        string $paymentMethod,
        ?string $reference = null,
    ): FeeRefundRequest {
        $this->authorize($actor, 'Complete:FeeRefundRequest');

        if (! in_array($paymentMethod, [
            'cash', 'bank_transfer', 'mobile_money', 'card_other',
        ], true)) {
            throw ValidationException::withMessages([
                'payment_method' => 'Unsupported refund payment method.',
            ]);
        }

        return DB::transaction(function () use (
            $refund,
            $actor,
            $paymentMethod,
            $reference,
        ) {
            $refund = FeeRefundRequest::query()
                ->lockForUpdate()
                ->findOrFail($refund->id);

            if ($refund->status !== FeeRefundRequest::STATUS_APPROVED) {
                throw ValidationException::withMessages([
                    'status' => 'Only approved refunds can be paid.',
                ]);
            }

            if ($refund->refund_type === FeeRefundRequest::TYPE_CREDIT) {
                $credit = StudentFeeCredit::query()
                    ->lockForUpdate()
                    ->findOrFail($refund->student_fee_credit_id);

                if ($this->cents($credit->remaining_amount) < $this->cents($refund->amount)) {
                    throw ValidationException::withMessages([
                        'amount' => 'The unused student credit is no longer sufficient for this refund.',
                    ]);
                }

                $credit->decrement('remaining_amount', $refund->amount);
            }

            $refund->update([
                'status' => FeeRefundRequest::STATUS_PAID,
                'paid_by' => $actor->id,
                'paid_at' => now(),
                'payment_method' => $paymentMethod,
                'transaction_reference' => $reference,
            ]);

            $journal = app(FeeFinanceIntegrationService::class)
                ->recordRefund($refund->fresh(), $actor);

            $refund->update(['journal_entry_id' => $journal?->id]);

            AuditEvent::record(
                'fee_refund.paid',
                $refund,
                [
                    'amount' => $refund->amount,
                    'payment_method' => $paymentMethod,
                    'journal_entry_id' => $journal?->id,
                ],
                causer: $actor,
            );

            return $refund->fresh(['journalEntry']);
        }, attempts: 5);
    }

    private function authorize(User $actor, string $permission): void
    {
        if (! $actor->can($permission)) {
            abort(403, 'You are not authorized to perform this refund action.');
        }
    }

    private function cents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
