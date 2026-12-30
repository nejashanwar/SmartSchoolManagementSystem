<?php

namespace App\Livewire\Hrm;

use App\Models\HrmPayrollPeriod;
use App\Models\HrmPayrollRun;
use App\Services\HrmPayrollService;
use Livewire\Component;

class PayrollProcessingTab extends Component
{
    public string $periodId = '';

    public string $search = '';

    public string $statusFilter = '';

    public bool $formsOpen = false;

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
    }

    public function toggleForms(): void
    {
        $this->formsOpen = ! $this->formsOpen;
    }

    public function calculate(): void
    {
        $this->validate(['periodId' => ['required', 'exists:hr_payroll_periods,id']]);
        app(HrmPayrollService::class)->calculatePayroll(HrmPayrollPeriod::findOrFail($this->periodId));
        $this->dispatch('notify', message: __('Payroll calculation completed.'));
    }

    public function render()
    {
        $search = trim($this->search);

        return view('livewire.hrm.payroll-processing-tab', [
            'periods' => HrmPayrollPeriod::query()->with('budget')->latest('starts_on')->get(),
            'runs' => HrmPayrollRun::query()
                ->with(['period', 'items'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('run_number', 'like', "%{$search}%")
                    ->orWhereHas('period', fn ($periodQuery) => $periodQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"))))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest()
                ->get(),
        ]);
    }
}
