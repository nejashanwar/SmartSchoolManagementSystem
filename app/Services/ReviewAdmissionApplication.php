<?php

namespace App\Services;

use App\Models\AdmissionApplication;
use App\Models\AuditEvent;
use App\Models\Student;
use App\Models\StudentAcademicEnrollment;
use App\Models\ParentProfile;
use App\Models\Section;
use App\Models\User;
use App\Services\GenerateStudentMonthlyInvoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role as PermissionRole;

class ReviewAdmissionApplication
{
    public function handle(
        AdmissionApplication $application,
        string $decision,
        string $reason,
        User $reviewer,
        ?int $sectionId = null,
    ): array {
        if (! in_array($decision, [
            AdmissionApplication::STATUS_APPROVED,
            AdmissionApplication::STATUS_REJECTED,
            AdmissionApplication::STATUS_CORRECTION_REQUESTED,
        ], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Choose a valid application decision.',
            ]);
        }

        return DB::transaction(function () use (
            $application,
            $decision,
            $reason,
            $reviewer,
            $sectionId
        ): array {
            $locked = AdmissionApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->getKey());

            if (in_array($locked->status, [
                AdmissionApplication::STATUS_APPROVED,
                AdmissionApplication::STATUS_REJECTED,
            ], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'This application has already been finalized.',
                ]);
            }

            $previousStatus = $locked->status;
            $temporaryPassword = null;
            $parentTemporaryPassword = null;
            $parentUsername = null;
            $parentAccountConflict = false;

            if ($decision === AdmissionApplication::STATUS_APPROVED) {
                if (! $sectionId) {
                    throw ValidationException::withMessages([
                        'section_id' => 'Please assign a section before approving this application.',
                    ]);
                }

                // Lock the selected section to prevent concurrent over-capacity assignments.
                $section = Section::query()
                    ->whereKey($sectionId)
                    ->lockForUpdate()
                    ->first();

                if (! $section
                    || ! $section->is_active
                    || (int) $section->grade_id !== (int) $locked->grade_id
                    || (int) $section->academic_year_id !== (int) $locked->academic_year_id) {
                    throw ValidationException::withMessages([
                        'section_id' => 'The selected section is invalid or does not match this student’s grade and academic year.',
                    ]);
                }

                $currentStudents = $section->students()->count();

                if ($section->capacity !== null && $currentStudents >= $section->capacity) {
                    throw ValidationException::withMessages([
                        'section_id' => 'This section is already full. Please select another section.',
                    ]);
                }

                $academicYear = $locked->academicYear;
                $admissionNumber = Student::newAdmissionNumber($academicYear);
                $temporaryPassword = Str::password(20);

                $studentUser = User::query()->create([
                    'name' => $locked->student_name,
                    'username' => $admissionNumber,
                    'email' => null,
                    'password' => $temporaryPassword,
                    'is_active' => true,
                    'must_change_password' => true,
                ]);

                $studentUser->assignRole(PermissionRole::findByName('STUDENT', 'web'));

                $student = Student::query()->create([
                    'user_id' => $studentUser->getKey(),
                    'admission_application_id' => $locked->getKey(),
                    'admission_number' => $admissionNumber,
                    'grade_id' => $locked->grade_id,
                    'academic_year_id' => $locked->academic_year_id,
                    'section_id' => $section->getKey(),
                    'full_name' => $locked->student_name,
                    'status' => 'active',
                    'admitted_at' => now(),
                ]);

                // Preserve the student's first academic-year enrollment.
                $enrollment = StudentAcademicEnrollment::query()->create([
                    'student_id' => $student->getKey(),
                    'academic_year_id' => $locked->academic_year_id,
                    'grade_id' => $locked->grade_id,
                    'section_id' => $section->getKey(),
                    'status' => StudentAcademicEnrollment::STATUS_AWAITING_PAYMENT,
                    'requested_at' => $locked->created_at ?? now(),
                    'reviewed_at' => now(),
                    'reviewed_by' => $reviewer->getKey(),
                ]);

                // Generate the first invoice in the same transaction as admission approval.
                // If the required fee configuration is missing, the whole approval is rolled back.
                $invoice = app(GenerateStudentMonthlyInvoice::class)->handle(
                    $enrollment,
                    now()->startOfMonth(),
                );

                AuditEvent::record('student.academic_enrollment_created', $enrollment, [
                    'student_id' => $student->getKey(),
                    'academic_year_id' => $enrollment->academic_year_id,
                    'grade_id' => $enrollment->grade_id,
                    'section_id' => $enrollment->section_id,
                    'status' => $enrollment->status,
                ]);

                AuditEvent::record('student.created', $student, [
                    'admission_number' => $admissionNumber,
                    'username' => $admissionNumber,
                    'grade_id' => $student->grade_id,
                    'academic_year_id' => $student->academic_year_id,
                    'section_id' => $student->section_id,
                    'application_reference' => $locked->reference_number,
                ]);

                if (filled($locked->guardian_email)) {
                    $parentUsername = strtolower(trim($locked->guardian_email));

                    $parentUser = User::query()
                        ->whereRaw('LOWER(email) = ?', [$parentUsername])
                        ->first();

                    if (! $parentUser) {
                        $parentTemporaryPassword = Str::password(20);

                        $parentUser = User::query()->create([
                            'name' => $locked->guardian_name,
                            'email' => $parentUsername,
                            'username' => null,
                            'password' => $parentTemporaryPassword,
                            'is_active' => true,
                            'must_change_password' => true,
                        ]);

                        $parentUser->assignRole(PermissionRole::findByName('PARENT', 'web'));
                    }

                    if ($parentUser->hasRole('PARENT')) {
                        $parentProfile = ParentProfile::query()->firstOrCreate(
                            ['user_id' => $parentUser->id],
                            ['phone' => $locked->guardian_phone],
                        );

                        $parentProfile->students()->syncWithoutDetaching([$student->id]);

                        AuditEvent::record('parent.student_linked', $parentProfile, [
                            'student_id' => $student->id,
                        ]);
                    } else {
                        $parentAccountConflict = true;
                        $parentUsername = null;
                        $parentTemporaryPassword = null;
                    }
                }
            }

            $locked->update([
                'status' => $decision,
                'review_reason' => $reason,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ]);

            AuditEvent::record('admission.reviewed', $locked, [
                'from' => $previousStatus,
                'to' => $decision,
                'reason' => $reason,
                'reference_number' => $locked->reference_number,
            ]);

            return [
                'application' => $locked->refresh()->load(['student.user']),
                'username' => $locked->student?->admission_number,
                'temporary_password' => $temporaryPassword,
                'parent_username' => $parentUsername,
                'parent_temporary_password' => $parentTemporaryPassword,
                'parent_account_conflict' => $parentAccountConflict,
                'invoice' => $decision === AdmissionApplication::STATUS_APPROVED ? $invoice : null,
            ];
        });
    }
}