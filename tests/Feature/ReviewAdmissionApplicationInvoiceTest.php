<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AuditEvent;
use App\Models\Grade;
use App\Models\GradeMonthlyFee;
use App\Models\GradeRegistrationFee;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicEnrollment;
use App\Models\StudentFeeInvoice;
use App\Models\User;
use App\Services\ReviewAdmissionApplication;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReviewAdmissionApplicationInvoiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_approving_admission_creates_student_enrollment_and_first_invoice(): void
    {
        $year = $this->createAcademicYear();
        $grade = $this->createGrade();

        $section = Section::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 1 A',
            'capacity' => 30,
            'is_active' => true,
        ]);

        GradeMonthlyFee::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'monthly_amount' => 500,
            'effective_from' => $year->starts_on,
            'effective_until' => null,
        ]);

        GradeRegistrationFee::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'amount' => 100,
        ]);

        Role::findOrCreate('STUDENT', 'web');

        $application = $this->createAdmissionApplicationRecord($grade, $year);
        $reviewer = User::factory()->create();

        $this->actingAs($reviewer);

        $result = app(ReviewAdmissionApplication::class)->handle(
            $application,
            AdmissionApplication::STATUS_APPROVED,
            'Application approved.',
            $reviewer,
            $section->id,
        );

        $invoice = $result['invoice'];

        $this->assertInstanceOf(StudentFeeInvoice::class, $invoice);
        $this->assertSame('100.00', $invoice->registration_fee_amount);
        $this->assertSame('500.00', $invoice->fee_amount);
        $this->assertSame('600.00', $invoice->payable_amount);
        $this->assertSame(now()->startOfMonth()->toDateString(), $invoice->billing_month->toDateString());

        $this->assertDatabaseHas('admission_applications', [
            'id' => $application->id,
            'status' => AdmissionApplication::STATUS_APPROVED,
        ]);

        $this->assertDatabaseHas('students', [
            'id' => $result['application']->student->id,
            'section_id' => $section->id,
        ]);

        $this->assertDatabaseHas('student_academic_enrollments', [
            'student_id' => $result['application']->student->id,
            'academic_year_id' => $year->id,
            'section_id' => $section->id,
            'status' => StudentAcademicEnrollment::STATUS_AWAITING_PAYMENT,
        ]);

        $this->assertDatabaseHas('student_fee_invoices', [
            'id' => $invoice->id,
            'student_id' => $result['application']->student->id,
            'registration_fee_amount' => 100,
            'fee_amount' => 500,
            'payable_amount' => 600,
            'status' => 'unpaid',
        ]);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'student_fee_invoice.generated',
            'subject_id' => $invoice->id,
        ]);
    }

    public function test_admission_approval_rolls_back_if_monthly_fee_is_not_configured(): void
    {
        $year = $this->createAcademicYear();
        $grade = $this->createGrade();

        $section = Section::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 1 B',
            'capacity' => 30,
            'is_active' => true,
        ]);

        GradeRegistrationFee::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'amount' => 100,
        ]);

        Role::findOrCreate('STUDENT', 'web');

        $application = $this->createAdmissionApplicationRecord($grade, $year);
        $reviewer = User::factory()->create();
        $userCountBeforeApproval = User::query()->count();

        $this->actingAs($reviewer);

        try {
            app(ReviewAdmissionApplication::class)->handle(
                $application,
                AdmissionApplication::STATUS_APPROVED,
                'Application approved.',
                $reviewer,
                $section->id,
            );

            $this->fail('Approval should fail when the monthly fee is missing.');
        } catch (ValidationException) {
            // Expected: fee validation aborts the complete approval transaction.
        }

        $this->assertSame($userCountBeforeApproval, User::query()->count());

        $this->assertDatabaseHas('admission_applications', [
            'id' => $application->id,
            'status' => AdmissionApplication::STATUS_PENDING,
            'reviewed_at' => null,
        ]);

        $this->assertSame(0, Student::query()->count());
        $this->assertSame(0, StudentAcademicEnrollment::query()->count());
        $this->assertSame(0, StudentFeeInvoice::query()->count());

        $this->assertDatabaseMissing('audit_events', [
            'event' => 'admission.reviewed',
            'subject_id' => $application->id,
        ]);
    }

    private function createAcademicYear(): AcademicYear
    {
        return AcademicYear::query()->create([
            'name' => '2026-2027',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'admission_opens_at' => now()->subDay(),
            'admission_closes_at' => now()->addDay(),
            'is_active' => true,
        ]);
    }

    private function createGrade(): Grade
    {
        return Grade::query()->create([
            'name' => 'Grade 1',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function createAdmissionApplicationRecord(Grade $grade, AcademicYear $year): AdmissionApplication
    {
        return AdmissionApplication::query()->create([
            'reference_number' => 'MII-'.strtoupper(\Illuminate\Support\Str::random(12)),
            'student_name' => 'Test Student',
            'guardian_name' => 'Test Guardian',
            'guardian_phone' => '+251900000000',
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'status' => AdmissionApplication::STATUS_PENDING,
            'submitted_at' => now(),
        ]);
    }
}
