<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\StudentAcademicEnrollment;
use App\Models\StudentFeeInvoice;
use Illuminate\Support\Facades\DB;

class CompleteStudentAcademicEnrollment
{
    public function handle(StudentFeeInvoice $invoice): void
    {
        if ($invoice->status !== 'paid') {
            return;
        }

        DB::transaction(function () use ($invoice): void {
            // Only the first invoice created for this student and academic year
            // can complete the enrollment.
            $firstInvoiceId = StudentFeeInvoice::query()
                ->where('student_id', $invoice->student_id)
                ->where('academic_year_id', $invoice->academic_year_id)
                ->orderBy('id')
                ->value('id');

            if ((int) $firstInvoiceId !== (int) $invoice->id) {
                return;
            }

            $enrollment = StudentAcademicEnrollment::query()
                ->where('student_id', $invoice->student_id)
                ->where('academic_year_id', $invoice->academic_year_id)
                ->lockForUpdate()
                ->first();

            if (
                ! $enrollment
                || $enrollment->status !== StudentAcademicEnrollment::STATUS_AWAITING_PAYMENT
            ) {
                return;
            }

            $enrollment->update([
                'status' => StudentAcademicEnrollment::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            AuditEvent::record('student.academic_enrollment_completed', $enrollment, [
                'student_id' => $invoice->student_id,
                'academic_year_id' => $invoice->academic_year_id,
                'invoice_id' => $invoice->id,
            ]);
        });
    }
}
