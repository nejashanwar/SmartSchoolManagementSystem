<?php

namespace App\Livewire\Hrm\Charts;

class PayrollCostTrendChart extends HrmDashboardChart
{
    protected ?string $heading = 'Monthly Payroll Cost Trend';

    protected ?string $description = 'Monthly employer payroll cost in Ethiopian Birr (ETB).';

    protected function getType(): string
    {
        return 'line';
    }
}
