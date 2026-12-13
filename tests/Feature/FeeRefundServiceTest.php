<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\ChartOfAccount;
use App\Models\FeeRefundRequest;
use App\Models\FiscalYear;
use App\Models\Grade;
use App\Models\JournalEntry;
use App\Models\Student;
use App\Models\User;
use App\Services\AccountingPeriodService;
use App\Services\FeeRefundService;
use App\Services\RecordStudentFeePayment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FeeRefundServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function grant(User $user, string ...$permissions): void
    {
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $user->givePermissionTo($permissions);
    }

    private function makePaidPayment(string $paymentMethod = 'cash'): array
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
            'reference_number' => 'MII-'.strtoupper(\Illuminate\Support\Str::random(12)),
            'student_name' => 'Refund Test Student',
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
            'full_name' => 'Refund Test Student',
            'status' => 'active',
            'admitted_at' => now(),
        ]);

        $invoice = \App\Models\StudentFeeInvoice::query()->create([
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

        $this->grant($cashier, 'Create:FeePayment', 'Create:FeeRefundRequest');

        $fiscalYear = FiscalYear::query()->create([
            'name' => 'FY 2026/2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-08-31',
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $cashier->id,
        ]);

        app(AccountingPeriodService::class)->generateForFiscalYear($fiscalYear, $cashier);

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

        $this->actingAs($cashier);

        $payment = app(RecordStudentFeePayment::class)->handle($invoice, [
            'amount' => '700.00',
            'payment_method' => $paymentMethod,
        ]);

        return compact('cashier', 'payment', 'invoice', 'student');
    }

    public function test_original_payment_refund_uses_monthly_fee_before_registration_and_creates_draft_journal_when_paid(): void
    {
        $data = $this->makePaidPayment();

        $refund = app(FeeRefundService::class)->requestPaymentRefund(
            $data['payment'],
            $data['cashier'],
            '550.00',
            'Approved fee refund test',
        );

        $this->assertSame('550.00', $refund->amount);
        $this->assertSame('500.00', $refund->monthly_amount);
        $this->assertSame('50.00', $refund->registration_amount);
        $this->assertSame(FeeRefundRequest::STATUS_PENDING, $refund->status);

        $admin = User::factory()->create();
        $this->grant($admin, 'Approve:FeeRefundRequest', 'Complete:FeeRefundRequest');

        app(FeeRefundService::class)->approve($refund, $admin, 'Verified by administration');

        $paidRefund = app(FeeRefundService::class)->complete(
            $refund->fresh(),
            $admin,
            'cash',
        );

        $this->assertSame(FeeRefundRequest::STATUS_PAID, $paidRefund->status);
        $this->assertNotNull($paidRefund->journal_entry_id);

        $journal = JournalEntry::query()
            ->with('lines.account')
            ->findOrFail($paidRefund->journal_entry_id);

        $this->assertSame(JournalEntry::STATUS_DRAFT, $journal->status);

        $lines = $journal->lines->keyBy(fn ($line) => $line->account->code);

        $this->assertSame('500.00', $lines['4000']->debit);
        $this->assertSame('50.00', $lines['5000']->debit);
        $this->assertSame('550.00', $lines['1010']->credit);
    }

    public function test_student_credit_refund_only_reduces_unused_credit_after_actual_payment(): void
    {
        $data = $this->makePaidPayment();

        $credit = $data['payment']->generatedCredit;

        $this->assertNotNull($credit);
        $this->assertSame('100.00', $credit->remaining_amount);

        $refund = app(FeeRefundService::class)->requestCreditRefund(
            $credit,
            $data['cashier'],
            '40.00',
            'Unused credit refund test',
        );

        $admin = User::factory()->create();
        $this->grant($admin, 'Approve:FeeRefundRequest', 'Complete:FeeRefundRequest');

        app(FeeRefundService::class)->approve($refund, $admin);

        $paidRefund = app(FeeRefundService::class)->complete(
            $refund->fresh(),
            $admin,
            'bank_transfer',
            'BANK-REFUND-001',
        );

        $this->assertSame(FeeRefundRequest::STATUS_PAID, $paidRefund->status);
        $this->assertSame('60.00', $credit->fresh()->remaining_amount);

        $journal = JournalEntry::query()
            ->with('lines.account')
            ->findOrFail($paidRefund->journal_entry_id);

        $this->assertSame(JournalEntry::STATUS_DRAFT, $journal->status);

        $lines = $journal->lines->keyBy(fn ($line) => $line->account->code);

        $this->assertSame('40.00', $lines['2100']->debit);
        $this->assertSame('40.00', $lines['1020']->credit);
    }

    public function test_cashier_cannot_approve_or_complete_refund(): void
    {
        $data = $this->makePaidPayment();

        $refund = app(FeeRefundService::class)->requestPaymentRefund(
            $data['payment'],
            $data['cashier'],
            '50.00',
            'Permission test',
        );

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(FeeRefundService::class)->approve($refund, $data['cashier']);
    }

    public function test_paid_credit_refund_is_not_reserved_twice_against_remaining_credit(): void
    {
        $data = $this->makePaidPayment();
        $credit = $data['payment']->generatedCredit;

        $admin = User::factory()->create();
        $this->grant($admin, 'Approve:FeeRefundRequest', 'Complete:FeeRefundRequest');

        $firstRefund = app(FeeRefundService::class)->requestCreditRefund(
            $credit,
            $data['cashier'],
            '40.00',
            'First unused credit refund',
        );

        app(FeeRefundService::class)->approve($firstRefund, $admin);
        app(FeeRefundService::class)->complete($firstRefund, $admin, 'cash');

        $this->assertSame('60.00', $credit->fresh()->remaining_amount);

        // The paid ETB 40 has already been deducted; all remaining ETB 60 is available.
        $secondRefund = app(FeeRefundService::class)->requestCreditRefund(
            $credit->fresh(),
            $data['cashier'],
            '60.00',
            'Refund remaining unused credit',
        );

        $this->assertSame('60.00', $secondRefund->amount);
        $this->assertSame(FeeRefundRequest::STATUS_PENDING, $secondRefund->status);
    }


    public function test_card_other_refund_payout_completes_without_finance_journal(): void
    {
        $data = $this->makePaidPayment();

        $refund = app(FeeRefundService::class)->requestPaymentRefund(
            $data['payment'],
            $data['cashier'],
            '50.00',
            'Card other payout exclusion test',
        );

        $admin = User::factory()->create();
        $this->grant($admin, 'Approve:FeeRefundRequest', 'Complete:FeeRefundRequest');

        app(FeeRefundService::class)->approve($refund, $admin);

        $paidRefund = app(FeeRefundService::class)->complete(
            $refund->fresh(),
            $admin,
            'card_other',
        );

        $this->assertSame(FeeRefundRequest::STATUS_PAID, $paidRefund->status);
        $this->assertNull($paidRefund->journal_entry_id);
        $this->assertDatabaseCount('journal_entries', 1);
        $this->assertDatabaseMissing('journal_entries', [
            'source_type' => 'fee_refund',
            'source_id' => $refund->id,
        ]);
    }

    public function test_refund_from_card_other_original_payment_has_no_finance_journal(): void
    {
        $data = $this->makePaidPayment('card_other');

        $this->assertDatabaseCount('fee_payments', 1);
        $this->assertDatabaseCount('journal_entries', 0);

        $refund = app(FeeRefundService::class)->requestPaymentRefund(
            $data['payment'],
            $data['cashier'],
            '50.00',
            'Original card other payment refund test',
        );

        $admin = User::factory()->create();
        $this->grant($admin, 'Approve:FeeRefundRequest', 'Complete:FeeRefundRequest');

        app(FeeRefundService::class)->approve($refund, $admin);

        $paidRefund = app(FeeRefundService::class)->complete(
            $refund->fresh(),
            $admin,
            'cash',
        );

        $this->assertSame(FeeRefundRequest::STATUS_PAID, $paidRefund->status);
        $this->assertNull($paidRefund->journal_entry_id);
        $this->assertDatabaseCount('journal_entries', 0);
    }

    public function test_credit_refund_from_card_other_source_has_no_finance_journal(): void
    {
        $data = $this->makePaidPayment('card_other');
        $credit = $data['payment']->generatedCredit;

        $this->assertNotNull($credit);
        $this->assertSame('100.00', $credit->remaining_amount);

        $refund = app(FeeRefundService::class)->requestCreditRefund(
            $credit,
            $data['cashier'],
            '40.00',
            'Card other source credit refund test',
        );

        $admin = User::factory()->create();
        $this->grant($admin, 'Approve:FeeRefundRequest', 'Complete:FeeRefundRequest');

        app(FeeRefundService::class)->approve($refund, $admin);

        $paidRefund = app(FeeRefundService::class)->complete(
            $refund->fresh(),
            $admin,
            'bank_transfer',
        );

        $this->assertSame(FeeRefundRequest::STATUS_PAID, $paidRefund->status);
        $this->assertNull($paidRefund->journal_entry_id);
        $this->assertSame('60.00', $credit->fresh()->remaining_amount);
        $this->assertDatabaseCount('journal_entries', 0);
    }

}
