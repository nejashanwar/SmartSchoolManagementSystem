<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Exam;
use App\Models\Grade;
use App\Models\Result;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAcademicEnrollment;
use App\Models\Term;
use App\Models\User;
use App\Services\ProcessAcademicYearResults;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProcessAcademicYearResultsTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function setupAcademicYear(string $endsOn = '2026-06-30'): array
    {
        $year = AcademicYear::query()->create([
            'name' => 'Test Year '.Str::random(8),
            'starts_on' => '2025-09-01',
            'ends_on' => $endsOn,
            'is_active' => false,
        ]);

        $terms = collect([
            ['name' => 'First Semester', 'sort_order' => 1],
            ['name' => 'Second Semester', 'sort_order' => 2],
        ])->map(fn (array $data) => Term::query()->create([
            'academic_year_id' => $year->id,
            ...$data,
            'starts_on' => '2025-09-01',
            'ends_on' => '2026-06-30',
            'is_active' => true,
        ]));

        $grades = collect(range(1, 8))->map(fn (int $number) => Grade::query()->create([
            'name' => "Grade {$number}",
            'sort_order' => $number,
            'is_active' => true,
        ]));

        return compact('year', 'terms', 'grades');
    }

    private function createStudentEnrollment(
        AcademicYear $year,
        Grade $grade,
        Section $section,
        string $name
    ): array {
        $application = AdmissionApplication::query()->create([
            'reference_number' => 'MII-'.Str::upper(Str::random(10)),
            'student_name' => $name,
            'guardian_name' => 'Test Guardian',
            'guardian_phone' => '+251900000000',
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'status' => AdmissionApplication::STATUS_APPROVED,
            'submitted_at' => '2025-09-10 10:00:00',
        ]);

        $user = User::factory()->create();

        $student = Student::query()->create([
            'user_id' => $user->id,
            'admission_application_id' => $application->id,
            'admission_number' => 'MII-'.Str::upper(Str::random(12)),
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'section_id' => $section->id,
            'full_name' => $name,
            'status' => 'active',
            'admitted_at' => '2025-09-10 10:00:00',
        ]);

        $enrollment = StudentAcademicEnrollment::query()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'grade_id' => $grade->id,
            'section_id' => $section->id,
            'status' => StudentAcademicEnrollment::STATUS_COMPLETED,
            'requested_at' => '2025-09-10 10:00:00',
            'reviewed_at' => '2025-09-15 10:00:00',
            'completed_at' => '2025-09-16 10:00:00',
        ]);

        return compact('student', 'enrollment');
    }

    private function createPublishedExamsAndResults(
        AcademicYear $year,
        Section $section,
        Collection $terms,
        array $students,
        array $percentages,
        ?int $omitFinalResultForStudentId = null
    ): void {
        $exams = [];

        foreach ($terms as $term) {
            $exams[$term->sort_order] = Exam::query()->create([
                'academic_year_id' => $year->id,
                'term_id' => $term->id,
                'section_id' => $section->id,
                'name' => $term->name.' Exam',
                'exam_date' => $term->ends_on,
                'status' => 'published',
            ]);
        }

        foreach ($students as $student) {
            $firstPercentage = $percentages[$student->id][0];
            $secondPercentage = $percentages[$student->id][1];

            Result::query()->create([
                'exam_id' => $exams[1]->id,
                'student_id' => $student->id,
                'total_marks' => $firstPercentage,
                'maximum_marks' => 100,
                'average_percentage' => $firstPercentage,
                'grade_label' => 'Test',
                'status' => 'published',
                'published_at' => now(),
            ]);

            if ($omitFinalResultForStudentId === $student->id) {
                continue;
            }

            Result::query()->create([
                'exam_id' => $exams[2]->id,
                'student_id' => $student->id,
                'total_marks' => $secondPercentage,
                'maximum_marks' => 100,
                'average_percentage' => $secondPercentage,
                'cumulative_average_percentage' => round(
                    ($firstPercentage + $secondPercentage) / 2,
                    2
                ),
                'grade_label' => 'Test',
                'status' => 'published',
                'published_at' => now(),
            ]);
        }
    }

    public function test_promotes_and_graduates_students_using_the_fifty_percent_threshold(): void
    {
        $data = $this->setupAcademicYear();
        $year = $data['year'];
        $grades = $data['grades'];
        $terms = $data['terms'];

        $gradeOneSection = Section::query()->create([
            'grade_id' => $grades[0]->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 1 A',
            'capacity' => 40,
            'is_active' => true,
        ]);

        $gradeEightSection = Section::query()->create([
            'grade_id' => $grades[7]->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 8 A',
            'capacity' => 40,
            'is_active' => true,
        ]);

        $gradeOnePass = $this->createStudentEnrollment(
            $year, $grades[0], $gradeOneSection, 'Grade One Pass'
        );
        $gradeOneFail = $this->createStudentEnrollment(
            $year, $grades[0], $gradeOneSection, 'Grade One Fail'
        );
        $gradeEightPass = $this->createStudentEnrollment(
            $year, $grades[7], $gradeEightSection, 'Grade Eight Pass'
        );
        $gradeEightFail = $this->createStudentEnrollment(
            $year, $grades[7], $gradeEightSection, 'Grade Eight Fail'
        );

        $this->createPublishedExamsAndResults(
            $year,
            $gradeOneSection,
            $terms,
            [$gradeOnePass['student'], $gradeOneFail['student']],
            [
                $gradeOnePass['student']->id => [60, 40],
                $gradeOneFail['student']->id => [40, 40],
            ]
        );

        $this->createPublishedExamsAndResults(
            $year,
            $gradeEightSection,
            $terms,
            [$gradeEightPass['student'], $gradeEightFail['student']],
            [
                $gradeEightPass['student']->id => [60, 40],
                $gradeEightFail['student']->id => [40, 40],
            ]
        );

        $actor = User::factory()->create();
        $this->actingAs($actor);

        $processed = app(ProcessAcademicYearResults::class)->process($year, $actor);

        $this->assertSame(4, $processed);

        $gradeOnePass['enrollment']->refresh();
        $gradeOneFail['enrollment']->refresh();
        $gradeEightPass['enrollment']->refresh();
        $gradeEightFail['enrollment']->refresh();

        $this->assertSame('passed', $gradeOnePass['enrollment']->annual_result_status);
        $this->assertSame($grades[1]->id, $gradeOnePass['enrollment']->next_grade_id);
        $this->assertSame(50.0, (float) $gradeOnePass['enrollment']->annual_result_percentage);

        $this->assertSame('failed', $gradeOneFail['enrollment']->annual_result_status);
        $this->assertNull($gradeOneFail['enrollment']->next_grade_id);

        $this->assertSame('passed', $gradeEightPass['enrollment']->annual_result_status);
        $this->assertSame('Graduated', $gradeEightPass['student']->fresh()->status);
        $this->assertNull($gradeEightPass['enrollment']->next_grade_id);

        $this->assertSame('failed', $gradeEightFail['enrollment']->annual_result_status);
        $this->assertSame('active', $gradeEightFail['student']->fresh()->status);
        $this->assertNull($gradeEightFail['enrollment']->next_grade_id);

        $this->assertDatabaseCount('audit_events', 4);

        // Processing the same academic year again must not duplicate outcomes.
        $this->assertSame(0, app(ProcessAcademicYearResults::class)->process($year, $actor));
        $this->assertDatabaseCount('audit_events', 4);
    }

    public function test_does_not_process_an_academic_year_that_has_not_ended(): void
    {
        $year = $this->setupAcademicYear(now()->addDays(5)->toDateString())['year'];
        $actor = User::factory()->create();

        try {
            app(ProcessAcademicYearResults::class)->process($year, $actor);
            $this->fail('An unfinished academic year must not be processed.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('academic_year', $exception->errors());
        }
    }

    public function test_does_not_update_any_student_if_one_published_result_is_missing(): void
    {
        $data = $this->setupAcademicYear();
        $year = $data['year'];
        $grade = $data['grades'][0];
        $section = Section::query()->create([
            'grade_id' => $grade->id,
            'academic_year_id' => $year->id,
            'name' => 'Grade 1 A',
            'capacity' => 40,
            'is_active' => true,
        ]);

        $first = $this->createStudentEnrollment($year, $grade, $section, 'Complete Student');
        $second = $this->createStudentEnrollment($year, $grade, $section, 'Missing Result Student');

        $this->createPublishedExamsAndResults(
            $year,
            $section,
            $data['terms'],
            [$first['student'], $second['student']],
            [
                $first['student']->id => [70, 70],
                $second['student']->id => [60, 60],
            ],
            $second['student']->id
        );

        $actor = User::factory()->create();

        try {
            app(ProcessAcademicYearResults::class)->process($year, $actor);
            $this->fail('Incomplete annual results must stop processing.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('results', $exception->errors());
        }

        $this->assertNull($first['enrollment']->fresh()->outcome_processed_at);
        $this->assertNull($second['enrollment']->fresh()->outcome_processed_at);
        $this->assertSame('active', $first['student']->fresh()->status);
        $this->assertDatabaseCount('audit_events', 0);
    }
}
