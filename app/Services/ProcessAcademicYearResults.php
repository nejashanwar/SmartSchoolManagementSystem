<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\AuditEvent;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Result;
use App\Models\Student;
use App\Models\StudentAcademicEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessAcademicYearResults
{
    public const PASS_PERCENTAGE = 50.0;
    public const FINAL_GRADE_SORT_ORDER = 8;

    /**
     * Process promotion and graduation only after the complete annual
     * results have been published for every completed enrollment.
     */
    public function process(AcademicYear $academicYear, User $actor): int
    {
        return DB::transaction(function () use ($academicYear, $actor): int {
            $year = AcademicYear::query()
                ->whereKey($academicYear->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $year->ends_on || $year->ends_on->copy()->endOfDay()->isFuture()) {
                throw ValidationException::withMessages([
                    'academic_year' => 'The academic year must have ended before promotion or graduation.',
                ]);
            }

            $terms = $year->terms()->orderBy('sort_order')->get();

            if (
                $terms->count() !== 2
                || (int) $terms[0]->sort_order !== 1
                || (int) $terms[1]->sort_order !== 2
            ) {
                throw ValidationException::withMessages([
                    'terms' => 'The academic year must have exactly two terms ordered as 1 and 2.',
                ]);
            }

            $enrollments = StudentAcademicEnrollment::query()
                ->with(['student', 'grade', 'section'])
                ->where('academic_year_id', $year->id)
                ->where('status', StudentAcademicEnrollment::STATUS_COMPLETED)
                ->lockForUpdate()
                ->get();

            if ($enrollments->isEmpty()) {
                throw ValidationException::withMessages([
                    'enrollments' => 'There are no completed student enrollments to process.',
                ]);
            }

            $grades = Grade::query()->orderBy('sort_order')->get();
            $finalGrade = $grades->firstWhere('sort_order', self::FINAL_GRADE_SORT_ORDER);

            if (! $finalGrade) {
                throw ValidationException::withMessages([
                    'grades' => 'The final grade (Grade 8) could not be found.',
                ]);
            }

            // Validate every section and every student's published results first.
            $annualResults = collect();

            foreach ($enrollments->groupBy('section_id') as $sectionId => $sectionEnrollments) {
                if (! $sectionId) {
                    throw ValidationException::withMessages([
                        'section' => 'Every completed enrollment must have a section.',
                    ]);
                }

                $section = $sectionEnrollments->first()->section;

                if (
                    ! $section
                    || (int) $section->academic_year_id !== (int) $year->id
                ) {
                    throw ValidationException::withMessages([
                        'section' => 'An enrollment refers to a section outside this academic year.',
                    ]);
                }

                foreach ($sectionEnrollments as $enrollment) {
                    if ((int) $section->grade_id !== (int) $enrollment->grade_id) {
                        throw ValidationException::withMessages([
                            'section' => "Student enrollment {$enrollment->id} has a grade that does not match section {$section->name}.",
                        ]);
                    }
                }

                $exams = [];

                foreach ($terms as $term) {
                    $termExams = Exam::query()
                        ->where('academic_year_id', $year->id)
                        ->where('section_id', $sectionId)
                        ->where('term_id', $term->id)
                        ->get();

                    if ($termExams->count() !== 1 || $termExams->first()->status !== 'published') {
                        throw ValidationException::withMessages([
                            'exams' => "Section {$section->name} must have exactly one published exam for {$term->name}.",
                        ]);
                    }

                    $exams[] = $termExams->first();
                }

                $firstExam = $exams[0];
                $finalExam = $exams[1];

                foreach ($sectionEnrollments as $enrollment) {
                    $studentId = $enrollment->student_id;

                    $firstResult = Result::query()
                        ->where('exam_id', $firstExam->id)
                        ->where('student_id', $studentId)
                        ->where('status', 'published')
                        ->first();

                    $finalResult = Result::query()
                        ->where('exam_id', $finalExam->id)
                        ->where('student_id', $studentId)
                        ->where('status', 'published')
                        ->first();

                    if (! $firstResult || ! $finalResult) {
                        throw ValidationException::withMessages([
                            'results' => "Published semester results are incomplete for student ID {$studentId}.",
                        ]);
                    }

                    if ($finalResult->cumulative_average_percentage === null) {
                        throw ValidationException::withMessages([
                            'results' => "The annual cumulative result is missing for student ID {$studentId}.",
                        ]);
                    }

                    $expectedAnnualAverage = round(
                        ((float) $firstResult->average_percentage + (float) $finalResult->average_percentage) / 2,
                        2
                    );

                    if (
                        abs(
                            (float) $finalResult->cumulative_average_percentage
                            - $expectedAnnualAverage
                        ) > 0.01
                    ) {
                        throw ValidationException::withMessages([
                            'results' => "The annual cumulative result does not match the two semester results for student ID {$studentId}.",
                        ]);
                    }

                    if (! $enrollment->grade) {
                        throw ValidationException::withMessages([
                            'grade' => "The enrollment grade is missing for student ID {$studentId}.",
                        ]);
                    }

                    $annualResults->put($enrollment->id, [
                        'enrollment' => $enrollment,
                        'result' => $finalResult,
                        'percentage' => round(
                            (float) $finalResult->cumulative_average_percentage,
                            2
                        ),
                    ]);
                }
            }

            // Only after every enrollment has passed validation do we write outcomes.
            $processed = 0;

            foreach ($annualResults as $row) {
                /** @var StudentAcademicEnrollment $enrollment */
                $enrollment = $row['enrollment'];

                if ($enrollment->outcome_processed_at !== null) {
                    continue;
                }

                $percentage = $row['percentage'];
                $passed = $percentage >= self::PASS_PERCENTAGE;
                $isFinalGrade = (int) $enrollment->grade->sort_order
                    === self::FINAL_GRADE_SORT_ORDER;

                $nextGrade = null;

                if ($passed && ! $isFinalGrade) {
                    $nextGrade = $grades->firstWhere(
                        'sort_order',
                        (int) $enrollment->grade->sort_order + 1
                    );

                    if (! $nextGrade) {
                        throw ValidationException::withMessages([
                            'grades' => "The next grade is missing for {$enrollment->grade->name}.",
                        ]);
                    }
                }

                $enrollment->update([
                    'annual_result_id' => $row['result']->id,
                    'annual_result_percentage' => $percentage,
                    'annual_result_status' => $passed
                        ? StudentAcademicEnrollment::OUTCOME_PASSED
                        : StudentAcademicEnrollment::OUTCOME_FAILED,
                    'next_grade_id' => $nextGrade?->id,
                    'outcome_processed_at' => now(),
                ]);

                // A student graduates only after passing the final grade.
                if ($isFinalGrade && $passed) {
                    Student::query()
                        ->whereKey($enrollment->student_id)
                        ->update(['status' => 'Graduated']);
                }

                AuditEvent::record('student.academic_year_outcome_processed', $enrollment, [
                    'academic_year_id' => $year->id,
                    'student_id' => $enrollment->student_id,
                    'grade_id' => $enrollment->grade_id,
                    'annual_result_id' => $row['result']->id,
                    'annual_result_percentage' => $percentage,
                    'outcome' => $passed ? 'passed' : 'failed',
                    'next_grade_id' => $nextGrade?->id,
                    'graduated' => $isFinalGrade && $passed,
                    'processed_by' => $actor->id,
                ]);

                $processed++;
            }

            return $processed;
        });
    }
}
