<?php

namespace App\Filament\Widgets;

use App\Models\Result;
use Filament\Widgets\ChartWidget;

class ExamPerformanceChart extends ChartWidget
{
    protected ?string $maxHeight = '180px';
    protected ?string $heading = 'Published exam performance';

    protected ?string $description = 'Average published result percentage by month';

    protected int | string | array $columnSpan = ['default' => 1, 'xl' => 6];

    protected string $color = 'primary';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $rows = Result::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '>=', now()->subMonths(5)->startOfMonth())
            ->selectRaw("DATE_FORMAT(published_at, '%Y-%m') as month_key, AVG(average_percentage) as average")
            ->groupBy('month_key')
            ->orderBy('month_key')
            ->get();

        return [
            'datasets' => [[
                'label' => 'Average percentage',
                'data' => $rows->pluck('average')->map(fn ($v) => round((float) $v, 2))->all(),
                'backgroundColor' => '#172b4d',
                'borderRadius' => 7,
            ]],
            'labels' => $rows->pluck('month_key')->map(fn ($m) => \Carbon\Carbon::createFromFormat('Y-m', $m)->format('M Y'))->all(),
        ];
    }
}
