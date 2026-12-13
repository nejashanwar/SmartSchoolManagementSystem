<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\GradeMonthlyFee;
use App\Models\GradeRegistrationFee;
use App\Models\StudentAcademicEnrollment;
use App\Models\StudentFeeCredit;
use App\Models\StudentFeeCreditUsage;
use App\Models\StudentFeeInvoice;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GenerateStudentMonthlyInvoice
{
    public function handle(
        StudentAcademicEnrollment $enrollment,
        string|DateTimeInterface|null $billingMonth = null,
    ): StudentFeeInvoice {
        $month = $billingMonth instanceof DateTimeInterface
            ? CarbonImmutable::instance($billingMonth)
            : CarbonImmutable::parse($billingMonth ?? now());

        if ($month->day !== 1) {
            throw ValidationException::withMessages([
                'billing_month' => 'The billing month must be the first day of a month.',
            ]);
        }

        $month = $month->startOfMonth();
        $monthEnd = $month->endOfMonth();

        return DB::transaction(function () use ($enrollment, $month, $monthEnd): StudentFeeInvoice {
            $enrollment = StudentAcademicEnrollment::query()
                ->lockForUpdate()
                ->with(['student', 'academicYear'])
                ->findOrFail($enrollment->getKey());

            if (in_array($enrollment->status, [
                StudentAcademicEnrollment::STATUS_PENDING,
                StudentAcademicEnrollment::STATUS_REJECTED,
            ], true)) {
                throw ValidationException::withMessages([
                    'enrollment' => 'An invoice can only be generated for an approved enrollment.',
                ]);
            }

            $existing = StudentFeeInvoice::query()
                ->where('student_id', $enrollment->student_id)
                ->whereDate('billing_month', $month->toDateString())
                ->first();

            if ($existing) {
                return $existing;
            }

            $approvalDate = $enrollment->reviewed_at
                ?? $enrollment->requested_at
                ?? $enrollment->student->admitted_at;

            if ($approvalDate && $month->lt(
                CarbonImmutable::parse($approvalDate)->startOfMonth()
            )) {
                throw ValidationException::withMessages([
                    'billing_month' => 'Invoices cannot be generated before the enrollment approval month.',
                ]);
            }

            $year = $enrollment->academicYear;

            if (
                ($year->starts_on && $month->lt($year->starts_on->startOfDay()))
                || ($year->ends_on && $monthEnd->gt($year->ends_on->endOfDay()))
            ) {
                throw ValidationException::withMessages([
                    'billing_month' => 'The billing month must be fully inside the academic year.',
                ]);
            }

            $monthlyFee = GradeMonthlyFee::query()
                ->where('grade_id', $enrollment->grade_id)
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->whereDate('effective_from', '<=', $month->toDateString())
                ->where(function ($query) use ($monthEnd): void {
                    $query->whereNull('effective_until')
                        ->orWhereDate('effective_until', '>=', $monthEnd->toDateString());
                })
                ->orderByDesc('effective_from')
                ->first();

            if (! $monthlyFee) {
                throw ValidationException::withMessages([
                    'billing_month' => 'No monthly fee is configured for this grade and billing month.',
                ]);
            }

            $hasYearInvoice = StudentFeeInvoice::query()
                ->where('student_id', $enrollment->student_id)
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->exists();

            $registrationAmount = '0.00';

            if (! $hasYearInvoice) {
                $registrationFee = GradeRegistrationFee::query()
                    ->where('grade_id', $enrollment->grade_id)
                    ->where('academic_year_id', $enrollment->academic_year_id)
                    ->first();

                if (! $registrationFee) {
                    throw ValidationException::withMessages([
                        'registration_fee' => 'The annual registration fee has not been configured for this grade and academic year.',
                    ]);
                }

                $registrationAmount = $registrationFee->amount;
            }

            $monthlyAmount = $monthlyFee->monthly_amount;
            $monthlyCents = $this->toCents($monthlyAmount);
            $creditAppliedCents = 0;

            // Lock available credits and calculate usage before creating the invoice.
            $credits = StudentFeeCredit::query()
                ->where('student_id', $enrollment->student_id)
                ->where('remaining_amount', '>', 0)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Pending and approved credit refunds reserve part of the balance.
            // Paid refunds are already deducted from remaining_amount.
            $reservedCreditRefunds = \App\Models\FeeRefundRequest::query()
                ->whereIn('student_fee_credit_id', $credits->pluck('id'))
                ->whereIn('status', [
                    \App\Models\FeeRefundRequest::STATUS_PENDING,
                    \App\Models\FeeRefundRequest::STATUS_APPROVED,
                ])
                ->get()
                ->groupBy('student_fee_credit_id');

            $creditUsages = [];

            foreach ($credits as $credit) {
                $monthlyRemaining = $monthlyCents - $creditAppliedCents;

                if ($monthlyRemaining <= 0) {
                    break;
                }

                $reservedRefundCents = ($reservedCreditRefunds->get($credit->id, collect()))
                    ->sum(fn ($refund) => $this->toCents($refund->amount));

                $creditBalance = max(
                    0,
                    $this->toCents($credit->remaining_amount) - $reservedRefundCents,
                );

                $usedCents = min($monthlyRemaining, $creditBalance);

                if ($usedCents > 0) {
                    $creditUsages[] = [
                        'credit' => $credit,
                        'amount_cents' => $usedCents,
                        'new_balance_cents' => $creditBalance - $usedCents,
                    ];

                    $creditAppliedCents += $usedCents;
                }
            }

            $registrationCents = $this->toCents($registrationAmount);
            $payableCents = $registrationCents + $monthlyCents - $creditAppliedCents;

            $creditApplied = $this->fromCents($creditAppliedCents);
            $payableAmount = $this->fromCents($payableCents);

            // Create invoice first so every credit usage has a valid invoice ID.
            $invoice = StudentFeeInvoice::query()->create([
                'student_id' => $enrollment->student_id,
                'academic_year_id' => $enrollment->academic_year_id,
                'grade_id' => $enrollment->grade_id,
                'grade_monthly_fee_id' => $monthlyFee->id,
                'registration_fee_amount' => $registrationAmount,
                'billing_month' => $month->toDateString(),
                'fee_amount' => $monthlyAmount,
                'credit_applied' => $creditApplied,
                'payable_amount' => $payableAmount,
                'status' => $payableCents === 0 ? 'paid' : 'unpaid',
                'due_date' => null,
            ]);

            // Credit usage must be recorded by an authenticated Admin or Cashier.
            $actor = null;

            if ($creditUsages !== []) {
                $actor = auth()->user();

                if (! $actor instanceof \App\Models\User) {
                    throw ValidationException::withMessages([
                        'finance' => 'An authenticated Admin or Cashier is required to apply student credit.',
                    ]);
                }
            }

            foreach ($creditUsages as $usage) {
                /** @var StudentFeeCredit $credit */
                $credit = $usage['credit'];

                $credit->update([
                    'remaining_amount' => $this->fromCents($usage['new_balance_cents']),
                ]);

                $creditUsage = StudentFeeCreditUsage::query()->create([
                    'student_fee_credit_id' => $credit->id,
                    'student_fee_invoice_id' => $invoice->id,
                    'amount' => $this->fromCents($usage['amount_cents']),
                    'applied_at' => now(),
                ]);

                app(FeeFinanceIntegrationService::class)->recordCreditUsage(
                    $creditUsage,
                    $actor,
                );
            }

            if ($creditAppliedCents > 0) {
                AuditEvent::record('student_fee_credit.applied', $invoice, [
                    'student_id' => $invoice->student_id,
                    'invoice_id' => $invoice->id,
                    'credit_applied' => $creditApplied,
                ]);
            }

            AuditEvent::record('student_fee_invoice.generated', $invoice, [
                'student_id' => $invoice->student_id,
                'academic_year_id' => $invoice->academic_year_id,
                'grade_id' => $invoice->grade_id,
                'billing_month' => $month->toDateString(),
                'registration_fee_amount' => $registrationAmount,
                'fee_amount' => $monthlyAmount,
                'credit_applied' => $creditApplied,
                'payable_amount' => $payableAmount,
            ]);

            app(CompleteStudentAcademicEnrollment::class)->handle(
                $invoice->fresh()
            );

            return $invoice;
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
