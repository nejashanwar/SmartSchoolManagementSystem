<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\AdmissionApplication;
use App\Models\Grade;
use App\Models\GradeMonthlyFee;
use App\Models\GradeRegistrationFee;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\StudentAcademicEnrollment;
use App\Models\User;
use App\Services\AccountingPeriodService;
use App\Services\GenerateStudentMonthlyInvoice;
use App\Services\RecordStudentFeePayment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GenerateStudentMonthlyInvoiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function setupEnrollment(
        string $status = StudentAcademicEnrollment::STATUS_AWAITING_PAYMENT
    ): array {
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
            'reference_number' => 'MII-'.Str::upper(Str::random(10)),
            'student_name' => 'Invoice Test Student',
            'guardian_name' => 'Test Guardian',
            'guardian_phone' => '+251900000000',
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'status' => AdmissionApplication::STATUS_APPROVED,
            'submitted_at' => '2026-09-10 10:00:00',
        ]);

        $user = User::factory()->create();

        $student = Student::query()->create([
            'user_id' => $user->id,
            'admission_application_id' => $application->id,
            'admission_number' => 'MII-2026-'.Str::upper(Str::random(6)),
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'full_name' => 'Invoice Test Student',
            'status' => 'active',
            'admitted_at' => '2026-09-10 10:00:00',
        ]);

        $enrollment = StudentAcademicEnrollment::query()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'grade_id' => $grade->id,
            'status' => $status,
            'requested_at' => '2026-09-10 10:00:00',
            'reviewed_at' => '2026-09-15 10:00:00',
        ]);

        return compact('year', 'grade', 'student', 'enrollment');
    }

    private function setupFinance(User $actor): void
    {
        $fiscalYear = FiscalYear::query()->create([
            'name' => 'FY 2026/2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-08-31',
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $actor->id,
        ]);

        app(AccountingPeriodService::class)
            ->generateForFiscalYear($fiscalYear, $actor);

        foreach ([
            ['1010', 'Cash on Hand', ChartOfAccount::TYPE_ASSET],
            ['1020', 'Bank Account', ChartOfAccount::TYPE_ASSET],
            ['1030', 'Mobile Money', ChartOfAccount::TYPE_ASSET],
            ['4000', 'Tuition Fee Revenue', ChartOfAccount::TYPE_REVENUE],
            ['5000', 'Registration Fee Revenue', ChartOfAccount::TYPE_REVENUE],
            ['2100', 'Student Fee Credit', ChartOfAccount::TYPE_LIABILITY],
        ] as [$code, $name, $type]) {
            ChartOfAccount::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'account_type' => $type,
                    'is_group' => false,
                    'is_active' => true,
                ],
            );
        }
    }

    private function assertFinanceDraft(
        string $sourceType,
        int $sourceId,
        array $expectedLines,
    ): JournalEntry {
        $journal = JournalEntry::query()
            ->with('lines.account')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        $this->assertNotNull($journal, 'Expected Finance journal was not created.');
        $this->assertSame(JournalEntry::STATUS_DRAFT, $journal->status);

        $actualLines = [];

        foreach ($journal->lines as $line) {
            $actualLines[$line->account->code] = [
                'debit' => number_format((float) $line->debit, 2, '.', ''),
                'credit' => number_format((float) $line->credit, 2, '.', ''),
            ];
        }

        ksort($actualLines);
        ksort($expectedLines);

        $this->assertSame($expectedLines, $actualLines);

        $totalDebit = $journal->lines->sum(
            fn ($line) => (float) $line->debit
        );

        $totalCredit = $journal->lines->sum(
            fn ($line) => (float) $line->credit
        );

        $this->assertEqualsWithDelta($totalDebit, $totalCredit, 0.001);

        return $journal;
    }

    private function configureFees(AcademicYear $year, Grade $grade): void
    {
        GradeMonthlyFee::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'monthly_amount' => '500.00',
            'effective_from' => '2026-09-01',
            'effective_until' => '2026-12-31',
        ]);

        GradeMonthlyFee::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'monthly_amount' => '600.00',
            'effective_from' => '2027-01-01',
            'effective_until' => '2027-06-30',
        ]);

        GradeRegistrationFee::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'amount' => '300.00',
        ]);
    }

    public function test_generates_first_invoice_with_registration_and_monthly_fees(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $invoice = app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-09-01');

        $this->assertSame('300.00', $invoice->registration_fee_amount);
        $this->assertSame('500.00', $invoice->fee_amount);
        $this->assertSame('800.00', $invoice->payable_amount);
        $this->assertSame('unpaid', $invoice->status);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'student_fee_invoice.generated',
            'subject_id' => $invoice->id,
            'causer_id' => $admin->id,
        ]);
    }

    public function test_later_month_invoice_does_not_repeat_registration_fee(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);
        $service = app(GenerateStudentMonthlyInvoice::class);

        $service->handle($data['enrollment'], '2026-09-01');
        $invoice = $service->handle($data['enrollment'], '2026-10-01');

        $this->assertSame('0.00', $invoice->registration_fee_amount);
        $this->assertSame('500.00', $invoice->payable_amount);
    }

    public function test_uses_the_monthly_fee_effective_for_the_billed_month(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $invoice = app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2027-01-01');

        $this->assertSame('600.00', $invoice->fee_amount);
        $this->assertSame('900.00', $invoice->payable_amount);
    }

    public function test_generating_the_same_month_twice_returns_the_existing_invoice(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);
        $service = app(GenerateStudentMonthlyInvoice::class);

        $first = $service->handle($data['enrollment'], '2026-09-01');
        $second = $service->handle($data['enrollment'], '2026-09-01');

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseCount('student_fee_invoices', 1);
    }

    public function test_rejects_month_before_enrollment_approval(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);
        $this->expectException(ValidationException::class);

        app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-08-01');
    }

    public function test_rejects_pending_enrollment(): void
    {
        $data = $this->setupEnrollment(StudentAcademicEnrollment::STATUS_PENDING);
        $this->configureFees($data['year'], $data['grade']);
        $this->expectException(ValidationException::class);

        app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-09-01');
    }

    public function test_rejects_when_monthly_fee_is_missing(): void
    {
        $data = $this->setupEnrollment();

        GradeRegistrationFee::query()->create([
            'grade_id' => $data['grade']->id,
            'academic_year_id' => $data['year']->id,
            'amount' => '300.00',
        ]);

        $this->expectException(ValidationException::class);

        app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-09-01');
    }

    public function test_rejects_when_registration_fee_is_missing_for_first_invoice(): void
    {
        $data = $this->setupEnrollment();

        GradeMonthlyFee::query()->create([
            'grade_id' => $data['grade']->id,
            'academic_year_id' => $data['year']->id,
            'monthly_amount' => '500.00',
            'effective_from' => '2026-09-01',
            'effective_until' => '2027-06-30',
        ]);

        $this->expectException(ValidationException::class);

        app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-09-01');
    }

    public function test_rejects_billing_date_that_is_not_first_of_month(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);
        $this->expectException(ValidationException::class);

        app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-09-15');
    }

    public function test_rejects_month_outside_academic_year(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);
        $this->expectException(ValidationException::class);

        app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2027-07-01');
    }

    public function test_existing_student_credit_reduces_monthly_fee_only(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $invoiceService = app(GenerateStudentMonthlyInvoice::class);
        $firstInvoice = $invoiceService->handle($data['enrollment'], '2026-09-01');

        $cashier = User::factory()->create();
        $this->actingAs($cashier);
        $this->setupFinance($cashier);

        // Pay 900 against an 800 invoice: 100 becomes student credit.
        app(RecordStudentFeePayment::class)->handle($firstInvoice, [
            'amount' => '900.00',
            'payment_method' => 'cash',
        ]);

        $nextInvoice = $invoiceService->handle($data['enrollment'], '2026-10-01');

        $this->assertSame('0.00', $nextInvoice->registration_fee_amount);
        $this->assertSame('500.00', $nextInvoice->fee_amount);
        $this->assertSame('100.00', $nextInvoice->credit_applied);
        $this->assertSame('400.00', $nextInvoice->payable_amount);

        $this->assertDatabaseHas('student_fee_credits', [
            'student_id' => $data['student']->id,
            'remaining_amount' => '0.00',
        ]);

        $this->assertDatabaseHas('student_fee_credit_usages', [
            'student_fee_invoice_id' => $nextInvoice->id,
            'amount' => '100.00',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'student_fee_credit.applied',
            'subject_id' => $nextInvoice->id,
        ]);

        $payment = $firstInvoice->payments()->firstOrFail();
        $usage = \App\Models\StudentFeeCreditUsage::query()
            ->where('student_fee_invoice_id', $nextInvoice->id)
            ->firstOrFail();

        $this->assertFinanceDraft('fee_payment', $payment->id, [
            '1010' => ['debit' => '900.00', 'credit' => '0.00'],
            '2100' => ['debit' => '0.00', 'credit' => '100.00'],
            '4000' => ['debit' => '0.00', 'credit' => '500.00'],
            '5000' => ['debit' => '0.00', 'credit' => '300.00'],
        ]);

        $this->assertFinanceDraft('student_fee_credit_usage', $usage->id, [
            '2100' => ['debit' => '100.00', 'credit' => '0.00'],
            '4000' => ['debit' => '0.00', 'credit' => '100.00'],
        ]);

        $this->assertDatabaseCount('journal_entries', 2);
    }

    public function test_credit_cannot_reduce_registration_fee_and_fully_covers_monthly_fee(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $invoiceService = app(GenerateStudentMonthlyInvoice::class);
        $firstInvoice = $invoiceService->handle($data['enrollment'], '2026-09-01');

        $cashier = User::factory()->create();
        $this->actingAs($cashier);
        $this->setupFinance($cashier);

        // 1300 paid against 800 leaves 500 credit.
        app(RecordStudentFeePayment::class)->handle($firstInvoice, [
            'amount' => '1300.00',
            'payment_method' => 'cash',
        ]);

        $nextInvoice = $invoiceService->handle($data['enrollment'], '2026-10-01');

        $this->assertSame('0.00', $nextInvoice->registration_fee_amount);
        $this->assertSame('500.00', $nextInvoice->fee_amount);
        $this->assertSame('500.00', $nextInvoice->credit_applied);
        $this->assertSame('0.00', $nextInvoice->payable_amount);
        $this->assertSame('paid', $nextInvoice->status);

        $this->assertDatabaseHas('student_fee_credits', [
            'student_id' => $data['student']->id,
            'remaining_amount' => '0.00',
        ]);

        $payment = $firstInvoice->payments()->firstOrFail();
        $usage = \App\Models\StudentFeeCreditUsage::query()
            ->where('student_fee_invoice_id', $nextInvoice->id)
            ->firstOrFail();

        $this->assertFinanceDraft('fee_payment', $payment->id, [
            '1010' => ['debit' => '1300.00', 'credit' => '0.00'],
            '2100' => ['debit' => '0.00', 'credit' => '500.00'],
            '4000' => ['debit' => '0.00', 'credit' => '500.00'],
            '5000' => ['debit' => '0.00', 'credit' => '300.00'],
        ]);

        $this->assertFinanceDraft('student_fee_credit_usage', $usage->id, [
            '2100' => ['debit' => '500.00', 'credit' => '0.00'],
            '4000' => ['debit' => '0.00', 'credit' => '500.00'],
        ]);

        $this->assertDatabaseCount('journal_entries', 2);
    }


    public function test_invoice_and_credit_usage_are_rolled_back_when_finance_journal_cannot_be_created(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $invoiceService = app(GenerateStudentMonthlyInvoice::class);
        $firstInvoice = $invoiceService->handle($data['enrollment'], '2026-09-01');

        $cashier = User::factory()->create();
        $this->actingAs($cashier);
        $this->setupFinance($cashier);

        // Pay 900 against an 800 invoice, leaving 100 in student credit.
        app(RecordStudentFeePayment::class)->handle($firstInvoice, [
            'amount' => '900.00',
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseHas('student_fee_credits', [
            'student_id' => $data['student']->id,
            'remaining_amount' => '100.00',
        ]);

        $this->assertDatabaseCount('journal_entries', 1);

        // No open fiscal year is available for the October credit-usage journal.
        FiscalYear::query()->firstOrFail()->update([
            'status' => FiscalYear::STATUS_CLOSED,
        ]);

        try {
            $invoiceService->handle($data['enrollment'], '2026-10-01');
            $this->fail('Invoice generation should fail when its Finance journal cannot be created.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('fiscal_year_id', $exception->errors());
        }

        // The October invoice and credit usage must be rolled back.
        $this->assertDatabaseCount('student_fee_invoices', 1);
        $this->assertDatabaseCount('student_fee_credit_usages', 0);

        $this->assertDatabaseHas('student_fee_credits', [
            'student_id' => $data['student']->id,
            'remaining_amount' => '100.00',
        ]);

        // The original payment journal remains; no credit-usage journal was saved.
        $this->assertDatabaseCount('journal_entries', 1);

        $this->assertDatabaseMissing('student_fee_invoices', [
            'student_id' => $data['student']->id,
            'billing_month' => '2026-10-01',
        ]);
    }

    public function test_partial_initial_invoice_payment_keeps_enrollment_awaiting_payment(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $invoice = app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-09-01');

        $cashier = User::factory()->create();
        $this->actingAs($cashier);
        $this->setupFinance($cashier);

        app(RecordStudentFeePayment::class)->handle($invoice, [
            'amount' => '799.00',
            'payment_method' => 'cash',
        ]);

        $data['enrollment']->refresh();

        $this->assertSame(
            StudentAcademicEnrollment::STATUS_AWAITING_PAYMENT,
            $data['enrollment']->status
        );
        $this->assertNull($data['enrollment']->completed_at);
    }

    public function test_fully_paid_initial_invoice_completes_enrollment(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $invoice = app(GenerateStudentMonthlyInvoice::class)
            ->handle($data['enrollment'], '2026-09-01');

        $cashier = User::factory()->create();
        $this->actingAs($cashier);
        $this->setupFinance($cashier);

        app(RecordStudentFeePayment::class)->handle($invoice, [
            'amount' => '800.00',
            'payment_method' => 'cash',
        ]);

        $data['enrollment']->refresh();

        $this->assertSame(
            StudentAcademicEnrollment::STATUS_COMPLETED,
            $data['enrollment']->status
        );
        $this->assertNotNull($data['enrollment']->completed_at);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'student.academic_enrollment_completed',
            'subject_id' => $data['enrollment']->id,
        ]);
    }

    public function test_completed_enrollment_is_not_reverted_by_later_invoice_generation(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $service = app(GenerateStudentMonthlyInvoice::class);
        $firstInvoice = $service->handle($data['enrollment'], '2026-09-01');

        $cashier = User::factory()->create();
        $this->actingAs($cashier);
        $this->setupFinance($cashier);

        app(RecordStudentFeePayment::class)->handle($firstInvoice, [
            'amount' => '800.00',
            'payment_method' => 'cash',
        ]);

        $data['enrollment']->refresh();
        $completedAt = $data['enrollment']->completed_at;

        $service->handle($data['enrollment'], '2026-10-01');

        $data['enrollment']->refresh();

        $this->assertSame(
            StudentAcademicEnrollment::STATUS_COMPLETED,
            $data['enrollment']->status
        );
        $this->assertEquals($completedAt, $data['enrollment']->completed_at);
    }


    public function test_credit_from_card_other_payment_is_applied_without_finance_journal(): void
    {
        $data = $this->setupEnrollment();
        $this->configureFees($data['year'], $data['grade']);

        $invoiceService = app(GenerateStudentMonthlyInvoice::class);
        $firstInvoice = $invoiceService->handle($data['enrollment'], '2026-09-01');

        $cashier = User::factory()->create();
        $this->actingAs($cashier);
        $this->setupFinance($cashier);

        // Card-other payments remain in Fee Management but are excluded from Finance.
        $payment = app(RecordStudentFeePayment::class)->handle($firstInvoice, [
            'amount' => '900.00',
            'payment_method' => 'card_other',
        ]);

        $this->assertDatabaseCount('fee_payments', 1);
        $this->assertDatabaseCount('journal_entries', 0);

        $credit = $payment->generatedCredit;
        $this->assertNotNull($credit);
        $this->assertSame('100.00', $credit->remaining_amount);

        // The credit is applied to the next monthly invoice, without a Finance journal.
        $nextInvoice = $invoiceService->handle($data['enrollment'], '2026-10-01');

        $this->assertSame('100.00', $nextInvoice->credit_applied);
        $this->assertSame('400.00', $nextInvoice->payable_amount);

        $this->assertDatabaseHas('student_fee_credit_usages', [
            'student_fee_invoice_id' => $nextInvoice->id,
            'amount' => '100.00',
        ]);

        $this->assertDatabaseHas('student_fee_credits', [
            'id' => $credit->id,
            'remaining_amount' => '0.00',
        ]);

        $this->assertDatabaseCount('journal_entries', 0);
    }

}
