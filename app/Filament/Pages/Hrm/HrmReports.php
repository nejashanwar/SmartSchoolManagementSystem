<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\AttendanceLeaveReportsTab;
use App\Livewire\Hrm\PayrollReportsTab;
use App\Livewire\Hrm\PerformanceTrainingReportsTab;
use App\Livewire\Hrm\RecruitmentReportsTab;
use App\Livewire\Hrm\WorkforceReportsTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class HrmReports extends HrmTabbedPage
{
    protected static ?string $slug = 'hrm/reports';

    protected static ?string $navigationLabel = 'HR Reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 8;

    protected static function pagePermission(): string
    {
        return 'ViewAny:HrmReports';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'workforce-reports' => static::tab('Workforce Reports', 'Employee totals, classifications and workforce trends.'),
            'recruitment-reports' => static::tab('Recruitment Reports', 'Vacancies, applications, interviews and outcomes.'),
            'attendance-leave-reports' => static::tab('Attendance & Leave Reports', 'Staff attendance, absence and leave usage.'),
            'payroll-reports' => static::tab('Payroll Reports', 'Salary, payment and budget reports with restricted access.'),
            'performance-training-reports' => static::tab('Performance & Training Reports', 'Review outcomes, training and development progress.'),
        ];
    }

    protected static function tabPermission(string $key): string
    {
        return 'View:'.match ($key) {
            'workforce-reports' => 'HrmReportsTab.Workforce-reports',
            'recruitment-reports' => 'HrmReportsTab.Recruitment-reports',
            'attendance-leave-reports' => 'HrmReportsTab.Attendance-leave-reports',
            'payroll-reports' => 'HrmReportsTab.Payroll-reports',
            'performance-training-reports' => 'HrmReportsTab.Performance-training-reports',
            default => 'HrmReportsTab',
        };
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'workforce-reports' => WorkforceReportsTab::class,
            'recruitment-reports' => RecruitmentReportsTab::class,
            'attendance-leave-reports' => AttendanceLeaveReportsTab::class,
            'payroll-reports' => PayrollReportsTab::class,
            'performance-training-reports' => PerformanceTrainingReportsTab::class,
            default => null,
        };
    }
}
