<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\FeePayment;
use App\Models\Grade;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\StudentFeeCredit;
use App\Models\StudentFeeInvoice;
use App\Models\StudentFeePaymentAllocation;
use App\Models\User;
use App\Services\AccountingPeriodService;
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

        $this->setupFinance($cashier);

        return compact('year', 'grade', 'student', 'invoice', 'cashier');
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
    ): void {
        $entry = JournalEntry::query()
            ->with('lines.account')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();

        $this->assertNotNull($entry, 'Expected Finance journal draft was not created.');
        $this->assertSame(JournalEntry::STATUS_DRAFT, $entry->status);

        $actualLines = [];

        foreach ($entry->lines as $line) {
            $actualLines[$line->account->code] = [
                'debit' => $line->debit,
                'credit' => $line->credit,
            ];
        }

        ksort($actualLines);
        ksort($expectedLines);

        $this->assertSame($expectedLines, $actualLines);

        $totalDebit = $entry->lines->sum(
            fn ($line) => (float) $line->debit
        );

        $totalCredit = $entry->lines->sum(
            fn ($line) => (float) $line->credit
        );

        $this->assertEqualsWithDelta($totalDebit, $totalCredit, 0.001);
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
        $this->assertFinanceDraft('fee_payment', $first->id, [
            '1010' => ['debit' => '50.00', 'credit' => '0.00'],
            '5000' => ['debit' => '0.00', 'credit' => '50.00'],
        ]);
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
        $this->assertFinanceDraft('fee_payment', $second->id, [
            '1020' => ['debit' => '100.00', 'credit' => '0.00'],
            '4000' => ['debit' => '0.00', 'credit' => '50.00'],
            '5000' => ['debit' => '0.00', 'credit' => '50.00'],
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
        $this->assertFinanceDraft('fee_payment', $third->id, [
            '1030' => ['debit' => '450.00', 'credit' => '0.00'],
            '4000' => ['debit' => '0.00', 'credit' => '450.00'],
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
        $this->assertFinanceDraft('fee_payment', $payment->id, [
            '1010' => ['debit' => '700.00', 'credit' => '0.00'],
            '2100' => ['debit' => '0.00', 'credit' => '100.00'],
            '4000' => ['debit' => '0.00', 'credit' => '500.00'],
            '5000' => ['debit' => '0.00', 'credit' => '100.00'],
        ]);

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
        $this->assertFinanceDraft('fee_payment', $first->id, [
            '1010' => ['debit' => '20.00', 'credit' => '0.00'],
            '5000' => ['debit' => '0.00', 'credit' => '20.00'],
        ]);
        $this->assertDatabaseMissing('journal_entries', [
            'source_type' => 'fee_payment',
            'source_id' => $second->id,
        ]);
        $this->assertDatabaseCount('journal_entries', 1);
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
        $this->assertDatabaseCount('journal_entries', 1);
    }

    public function test_payment_and_journal_are_rolled_back_when_no_open_fiscal_year_exists(): void
    {
        $data = $this->makeInvoice();

        FiscalYear::query()->update([
            'status' => FiscalYear::STATUS_CLOSED,
        ]);

        try {
            app(RecordStudentFeePayment::class)->handle($data['invoice'], [
                'amount' => '50.00',
                'payment_method' => 'cash',
            ]);

            $this->fail('Payment must fail when no open fiscal year contains its date.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('fiscal_year_id', $exception->errors());
        }

        $this->assertDatabaseCount('fee_payments', 0);
        $this->assertDatabaseCount('student_fee_payment_allocations', 0);
        $this->assertDatabaseCount('student_fee_credits', 0);
        $this->assertDatabaseCount('journal_entries', 0);

        $data['invoice']->refresh();
        $this->assertSame('unpaid', $data['invoice']->status);
    }

    public function test_duplicate_fee_payment_journal_is_rejected_without_creating_another_journal(): void
    {
        $data = $this->makeInvoice();

        $payment = app(RecordStudentFeePayment::class)->handle(
            $data['invoice'],
            [
                'amount' => '50.00',
                'payment_method' => 'cash',
            ],
        );

        try {
            app(\App\Services\FeeFinanceIntegrationService::class)->recordPayment(
                $payment,
                $data['cashier'],
            );

            $this->fail('A second Finance journal for the same fee payment must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('journal_entry', $exception->errors());
        }

        $this->assertDatabaseCount('fee_payments', 1);
        $this->assertDatabaseCount('journal_entries', 1);

        $this->assertDatabaseHas('journal_entries', [
            'source_type' => 'fee_payment',
            'source_id' => $payment->id,
        ]);
    }

}
