<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\DevelopmentPlansTab;
use App\Livewire\Hrm\EmployeeTrainingTab;
use App\Livewire\Hrm\PerformanceCriteriaTab;
use App\Livewire\Hrm\PerformanceReviewsTab;
use App\Livewire\Hrm\TrainingProgramsTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class PerformanceAndDevelopment extends HrmTabbedPage
{
    protected static ?string $slug = 'hrm/performance-development';

    protected static ?string $navigationLabel = 'Performance & Development';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 6;

    protected static function pagePermission(): string
    {
        return 'ViewAny:PerformanceAndDevelopment';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'performance-reviews' => static::tab('Performance Reviews', 'Employee reviews, feedback and approval.'),
            'performance-criteria' => static::tab('Performance Criteria', 'Configurable review criteria and scoring.'),
            'training-programs' => static::tab('Training Programs', 'Training plans, providers and schedules.'),
            'employee-training' => static::tab('Employee Training', 'Employee participation, completion and certificates.'),
            'development-plans' => static::tab('Development Plans', 'Employee development objectives and progress.'),
        ];
    }

    protected static function tabPermission(string $key): string
    {
        return 'View:'.match ($key) {
            'performance-reviews' => 'PerformanceReviews',
            'performance-criteria' => 'PerformanceCriteria',
            'training-programs' => 'TrainingPrograms',
            'employee-training' => 'EmployeeTraining',
            'development-plans' => 'DevelopmentPlans',
            default => 'PerformanceAndDevelopmentTab',
        };
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'performance-reviews' => PerformanceReviewsTab::class,
            'performance-criteria' => PerformanceCriteriaTab::class,
            'training-programs' => TrainingProgramsTab::class,
            'employee-training' => EmployeeTrainingTab::class,
            'development-plans' => DevelopmentPlansTab::class,
            default => null,
        };
    }
}
