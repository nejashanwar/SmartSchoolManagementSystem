<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmPayrollPeriod;
use App\Services\HrmReportService;
use Livewire\Component;

abstract class HrmDashboardTab extends Component
{
    public string $from = '';

    public string $to = '';

    public ?int $departmentId = null;

    public string $status = '';

    public string $category = '';

    public ?int $payrollPeriodId = null;

    abstract protected function dashboardSection(): string;

    public function render()
    {
        return view('livewire.hrm.dashboard-tab', ['dashboard' => app(HrmReportService::class)->dashboard(['from' => $this->from ?: null, 'to' => $this->to ?: null, 'department_id' => $this->departmentId, 'status' => $this->status ?: null, 'category' => $this->category ?: null, 'payroll_period_id' => $this->payrollPeriodId, 'include_charts' => $this->dashboardSection() === 'overview']), 'section' => $this->dashboardSection(), 'departments' => HrmDepartment::where('status', 'active')->orderBy('name')->get(), 'periods' => HrmPayrollPeriod::query()->latest('starts_on')->limit(24)->get()]);
    }
}
