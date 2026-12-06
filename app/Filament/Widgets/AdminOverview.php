<?php

namespace App\Filament\Widgets;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\AttendanceSession;
use App\Models\FeePayment;
use App\Models\Result;
use App\Models\Student;
use App\Models\StudentAcademicEnrollment;
use App\Models\TeacherProfile;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'School at a glance';

    protected ?string $description = 'Live figures from the school database';

    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $activeYearId = AcademicYear::query()
            ->where('is_active', true)
            ->value('id');

        $completedEnrollments = StudentAcademicEnrollment::query()
            ->where('status', StudentAcademicEnrollment::STATUS_COMPLETED);

        if ($activeYearId) {
            $completedEnrollments->where('academic_year_id', $activeYearId);
        }

        $publishedResults = Result::query()->where('status', 'published');

        return [
            Stat::make('Total students', Student::query()->count())
                ->description('Admitted student profiles')
                ->icon('heroicon-o-academic-cap')
                ->color('primary'),

            Stat::make('Teachers', TeacherProfile::query()->count())
                ->description(TeacherProfile::query()->where('employment_status', 'active')->count().' active teachers')
                ->icon('heroicon-o-user-group')
                ->color('success'),

            Stat::make('Applications to review', AdmissionApplication::query()
                ->whereIn('status', [
                    AdmissionApplication::STATUS_PENDING,
                    AdmissionApplication::STATUS_CORRECTION_REQUESTED,
                ])->count())
                ->description('Pending or awaiting correction')
                ->icon('heroicon-o-inbox')
                ->color('warning'),

            Stat::make('Completed enrollments', $completedEnrollments->count())
                ->description($activeYearId ? 'In the active academic year' : 'Across all academic years')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('info'),

            Stat::make('Published results', $publishedResults->count())
                ->description('Results available to students')
                ->icon('heroicon-o-chart-bar')
                ->color('success'),

            Stat::make('Average published result', number_format((float) (clone $publishedResults)->avg('average_percentage'), 2).'%')
                ->description('Average of published result records')
                ->icon('heroicon-o-trophy')
                ->color('warning'),

            Stat::make('Fee payments received', number_format((float) FeePayment::query()->sum('amount'), 2))
                ->description('Total recorded payment receipts')
                ->icon('heroicon-o-banknotes')
                ->color('success'),

            Stat::make('Attendance sessions today', AttendanceSession::query()
                ->whereDate('session_date', today())->count())
                ->description('Sessions scheduled for today')
                ->icon('heroicon-o-calendar-days')
                ->color('info'),
        ];
    }
}
