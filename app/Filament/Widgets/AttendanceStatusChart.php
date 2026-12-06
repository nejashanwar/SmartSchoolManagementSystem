<?php

namespace App\Filament\Widgets;

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class AttendanceStatusChart extends ChartWidget
{
    protected ?string $maxHeight = '180px';
    protected ?string $heading = 'Attendance overview';

    protected ?string $description = 'Attendance records for the latest month with recorded data';

    protected ?string $emptyStateHeading = 'No attendance records yet';

    protected ?string $emptyStateDescription = 'Attendance information will appear here after attendance has been recorded.';

    protected string | \BackedEnum | null $emptyStateIcon = 'heroicon-o-calendar-days';

    protected int | string | array $columnSpan = ['default' => 1, 'xl' => 6];

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $latestDate = AttendanceRecord::query()->max('attendance_date');

        if (! $latestDate) {
            return [
                'datasets' => [['label' => 'Attendance records', 'data' => []]],
                'labels' => [],
            ];
        }

        $month = Carbon::parse($latestDate);
        $this->description = 'Attendance records for ' . $month->format('F Y');

        $rows = AttendanceRecord::query()
            ->whereBetween('attendance_date', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

        $colors = [
            'present' => '#16a34a',
            'absent' => '#dc2626',
            'late' => '#d5a83b',
            'excused' => '#64748b',
        ];

        return [
            'datasets' => [[
                'label' => 'Attendance records',
                'data' => $rows->pluck('total')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => $rows->pluck('status')->map(fn ($s) => $colors[$s] ?? '#94a3b8')->all(),
                'borderColor' => '#ffffff',
                'borderWidth' => 3,
            ]],
            'labels' => $rows->pluck('status')
                ->map(fn ($s) => ucfirst(str_replace('_', ' ', $s)))
                ->all(),
        ];
    }
}
