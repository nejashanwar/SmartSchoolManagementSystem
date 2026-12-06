<?php

namespace App\Filament\Widgets;

use App\Models\FeePayment;
use Filament\Widgets\ChartWidget;

class FeeCollectionChart extends ChartWidget
{
    protected ?string $maxHeight = '180px';
    protected ?string $heading = 'Fee collection trend';

    protected ?string $description = 'Actual recorded payments over the last six months';

    protected int | string | array $columnSpan = ['default' => 1, 'xl' => 6];

    protected string $color = 'warning';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $start = now()->subMonths(5)->startOfMonth();
        $end = now()->endOfMonth();

        $rows = FeePayment::query()
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw("DATE_FORMAT(paid_at, '%Y-%m') as month_key, SUM(amount) as total")
            ->groupBy('month_key')
            ->pluck('total', 'month_key');

        $labels = [];
        $values = [];

        for ($date = $start->copy(); $date <= $end; $date->addMonth()) {
            $key = $date->format('Y-m');
            $labels[] = $date->format('M Y');
            $values[] = (float) ($rows[$key] ?? 0);
        }

        return [
            'datasets' => [[
                'label' => 'Payments received',
                'data' => $values,
                'borderColor' => '#d5a83b',
                'backgroundColor' => 'rgba(213, 168, 59, 0.18)',
                'fill' => true,
                'tension' => 0.35,
            ]],
            'labels' => $labels,
        ];
    }
}
