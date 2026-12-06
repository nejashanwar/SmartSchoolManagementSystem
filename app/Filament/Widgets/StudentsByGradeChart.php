<?php

namespace App\Filament\Widgets;

use App\Models\Grade;
use Filament\Widgets\ChartWidget;

class StudentsByGradeChart extends ChartWidget
{
    protected ?string $maxHeight = '240px';

    protected ?string $heading = 'Male & Female Students by Grade';

    protected ?string $description = 'Comparison of registered male and female students across all grades';

    protected int | string | array $columnSpan = [
        'default' => 1,
        'xl' => 6,
    ];

    protected string $color = 'primary';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = Grade::query()
            ->leftJoin('students', 'students.grade_id', '=', 'grades.id')
            ->leftJoin(
                'admission_applications',
                'admission_applications.id',
                '=',
                'students.admission_application_id'
            )
            ->selectRaw("
                grades.name AS grade_name,
                COALESCE(SUM(
                    CASE
                        WHEN LOWER(TRIM(COALESCE(admission_applications.gender, '')))
                            IN ('male', 'm')
                        THEN 1 ELSE 0
                    END
                ), 0) AS male_total,
                COALESCE(SUM(
                    CASE
                        WHEN LOWER(TRIM(COALESCE(admission_applications.gender, '')))
                            IN ('female', 'f')
                        THEN 1 ELSE 0
                    END
                ), 0) AS female_total
            ")
            ->groupBy('grades.id', 'grades.name', 'grades.sort_order')
            ->orderBy('grades.sort_order')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Male',
                    'data' => $rows->pluck('male_total')
                        ->map(fn ($value) => (int) $value)
                        ->all(),
                    'backgroundColor' => '#172b4d',
                    'borderColor' => '#172b4d',
                    'borderRadius' => 6,
                    'barThickness' => 13,
                ],
                [
                    'label' => 'Female',
                    'data' => $rows->pluck('female_total')
                        ->map(fn ($value) => (int) $value)
                        ->all(),
                    'backgroundColor' => '#d5a83b',
                    'borderColor' => '#d5a83b',
                    'borderRadius' => 6,
                    'barThickness' => 13,
                ],
            ],
            'labels' => $rows->pluck('grade_name')->all(),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'x',
            'maintainAspectRatio' => false,
            'responsive' => true,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                    'align' => 'end',
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'autoSkip' => false,
                        'maxRotation' => 0,
                        'minRotation' => 0,
                    ],
                ],
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
