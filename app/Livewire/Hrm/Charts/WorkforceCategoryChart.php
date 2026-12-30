<?php

namespace App\Livewire\Hrm\Charts;

class WorkforceCategoryChart extends HrmDashboardChart
{
    protected ?string $heading = 'Workforce Category Distribution';

    protected ?string $description = 'Distribution of teaching and non-teaching employees.';

    protected function getType(): string
    {
        return 'doughnut';
    }
}
