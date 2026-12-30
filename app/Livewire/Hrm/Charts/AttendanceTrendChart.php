<?php

namespace App\Livewire\Hrm\Charts;

class AttendanceTrendChart extends HrmDashboardChart
{
    protected ?string $heading = 'Monthly Attendance Trend';

    protected ?string $description = 'Monthly staff attendance records by attendance status.';

    protected function getType(): string
    {
        return 'line';
    }
}
