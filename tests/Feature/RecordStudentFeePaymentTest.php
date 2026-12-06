<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AuditEvent;
use App\Models\FeePayment;
use App\Models\Grade;
use App\Models\Student;
use App\Models\StudentFeeCredit;
use App\Models\StudentFeeInvoice;
use App\Models\StudentFeePaymentAllocation;
use App\Models\User;
use App\Services\RecordStudentFeePayment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecordStudentFeePaymentTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeInvoice(): array
    {
        $year = AcademicYear::query()->create([
            'name' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'is_active' => true,
        ]);

        $grade = Grade::query()->create([
            'name' => 'Grade 1',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $application = AdmissionApplication::query()->create([
            'reference_number' => 'MII-'.\Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(10)),
            'student_name' => 'Payment Test Student',
            'guardian_name' => 'Test Guardian',
            'guardian_phone' => '+251900000000',
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'status' => AdmissionApplication::STATUS_APPROVED,
            'submitted_at' => now(),
        ]);

        $user = User::factory()->create();

        $student = Student::query()->create([
            'user_id' => $user->id,
            'admission_application_id' => $application->id,
            'admission_number' => 'MII-2026-'.strtoupper(\Illuminate\Support\Str::random(6)),
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'full_name' => 'Payment Test Student',
            'status' => 'active',
            'admitted_at' => now(),
        ]);

        $invoice = StudentFeeInvoice::query()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'grade_id' => $grade->id,
            'billing_month' => '2026-12-01',
            'registration_fee_amount' => '100.00',
            'fee_amount' => '500.00',
            'credit_applied' => '0.00',
            'payable_amount' => '600.00',
            'status' => 'unpaid',
        ]);

        $cashier = User::factory()->create();
        $this->actingAs($cashier);

        return compact('year', 'grade', 'student', 'invoice', 'cashier');
    }

    public function test_partial_payments_allocate_registration_before_monthly_fee(): void
    {
        $data = $this->makeInvoice();
        $service = app(RecordStudentFeePayment::class);

        $first = $service->handle($data['invoice'], [
            'amount' => '50.00',
            'payment_method' => 'cash',
        ]);

        $this->assertSame('50.00', $first->amount);
        $this->assertDatabaseHas('student_fee_payment_allocations', [
            'fee_payment_id' => $first->id,
            'component' => 'registration',
            'amount' => '50.00',
        ]);

        $data['invoice']->refresh();
        $this->assertSame('partial', $data['invoice']->status);

        $second = $service->handle($data['invoice'], [
            'amount' => '100.00',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'BANK-001',
        ]);

        $this->assertDatabaseHas('student_fee_payment_allocations', [
            'fee_payment_id' => $second->id,
            'component' => 'registration',
            'amount' => '50.00',
        ]);

        $this->assertDatabaseHas('student_fee_payment_allocations', [
            'fee_payment_id' => $second->id,
            'component' => 'monthly',
            'amount' => '50.00',
        ]);

        $third = $service->handle($data['invoice'], [
            'amount' => '450.00',
            'payment_method' => 'mobile_money',
        ]);

        $this->assertDatabaseHas('student_fee_payment_allocations', [
            'fee_payment_id' => $third->id,
            'component' => 'monthly',
            'amount' => '450.00',
        ]);

        $data['invoice']->refresh();
        $this->assertSame('paid', $data['invoice']->status);
        $this->assertDatabaseCount('fee_payments', 3);
        $this->assertDatabaseCount('student_fee_credits', 0);
    }

    public function test_overpayment_creates_student_credit_after_invoice_is_paid(): void
    {
        $data = $this->makeInvoice();

        $payment = app(RecordStudentFeePayment::class)->handle(
            $data['invoice'],
            [
                'amount' => '700.00',
                'payment_method' => 'cash',
            ],
        );

        $this->assertSame('700.00', $payment->amount);
        $this->assertNotEmpty($payment->receipt_number);

        $this->assertDatabaseHas('student_fee_payment_allocations', [
            'fee_payment_id' => $payment->id,
            'component' => 'registration',
            'amount' => '100.00',
        ]);

        $this->assertDatabaseHas('student_fee_payment_allocations', [
            'fee_payment_id' => $payment->id,
            'component' => 'monthly',
            'amount' => '500.00',
        ]);

        $this->assertDatabaseHas('student_fee_credits', [
            'student_id' => $data['student']->id,
            'source_payment_id' => $payment->id,
            'amount' => '100.00',
            'remaining_amount' => '100.00',
        ]);

        $data['invoice']->refresh();
        $this->assertSame('paid', $data['invoice']->status);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'student_fee_payment.recorded',
            'subject_id' => $payment->id,
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'student_fee_credit.created',
            'subject_type' => StudentFeeCredit::class,
        ]);
    }

    public function test_receipt_numbers_are_unique_for_separate_payments(): void
    {
        $data = $this->makeInvoice();
        $service = app(RecordStudentFeePayment::class);

        $first = $service->handle($data['invoice'], [
            'amount' => '20.00',
            'payment_method' => 'cash',
        ]);

        $second = $service->handle($data['invoice'], [
            'amount' => '30.00',
            'payment_method' => 'card_other',
        ]);

        $prefix = 'MII-RCP-'.now()->format('Ymd');

        $this->assertSame($prefix.'-0001', $first->receipt_number);
        $this->assertSame($prefix.'-0002', $second->receipt_number);
        $this->assertNotSame($first->receipt_number, $second->receipt_number);
        $this->assertDatabaseCount('fee_payments', 2);
    }

    public function test_rejects_zero_or_negative_payment_amount(): void
    {
        $data = $this->makeInvoice();

        try {
            app(RecordStudentFeePayment::class)->handle($data['invoice'], [
                'amount' => '0.00',
                'payment_method' => 'cash',
            ]);

            $this->fail('A zero payment should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $this->assertDatabaseCount('fee_payments', 0);
    }

    public function test_rejects_unsupported_payment_method(): void
    {
        $data = $this->makeInvoice();

        try {
            app(RecordStudentFeePayment::class)->handle($data['invoice'], [
                'amount' => '50.00',
                'payment_method' => 'cheque',
            ]);

            $this->fail('An unsupported payment method should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_method', $exception->errors());
        }

        $this->assertDatabaseCount('fee_payments', 0);
    }

    public function test_rejects_payment_after_invoice_is_fully_paid(): void
    {
        $data = $this->makeInvoice();
        $service = app(RecordStudentFeePayment::class);

        $service->handle($data['invoice'], [
            'amount' => '600.00',
            'payment_method' => 'cash',
        ]);

        try {
            $service->handle($data['invoice'], [
                'amount' => '10.00',
                'payment_method' => 'cash',
            ]);

            $this->fail('A second payment on a fully paid invoice should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('invoice', $exception->errors());
        }

        $this->assertDatabaseCount('fee_payments', 1);
        $this->assertDatabaseCount('student_fee_credits', 0);
    }
}
