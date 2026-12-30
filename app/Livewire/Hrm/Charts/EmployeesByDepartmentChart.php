<?php

namespace App\Livewire\Hrm\Charts;

class EmployeesByDepartmentChart extends HrmDashboardChart
{
    protected ?string $heading = 'Employees by Department';

    protected ?string $description = 'Number of employees assigned to each department.';

    protected function getType(): string
    {
        return 'bar';
    }
}
