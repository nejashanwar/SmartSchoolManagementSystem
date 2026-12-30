<?php

namespace App\Livewire\Hrm;

use App\Models\HrmPayrollAdjustment;
use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollPeriod;
use App\Models\HrmPayrollRun;
use App\Services\HrmPayrollAdjustmentService;
use App\Services\HrmPayrollService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PayrollApprovalsTab extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public bool $formsOpen = false;

    public array $notes = [];

    public array $adjustmentData = ['run_id' => '', 'item_id' => '', 'apply_to_period_id' => '', 'adjustment_type' => 'deduction', 'amount' => '', 'reason' => ''];

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
    }

    public function toggleForms(): void
    {
        $this->formsOpen = ! $this->formsOpen;
    }

    public function advance(int $runId, string $action): void
    {
        app(HrmPayrollService::class)->advanceRun(HrmPayrollRun::findOrFail($runId), $action, $this->notes[$runId] ?? null);
        $this->notes[$runId] = '';
        $this->dispatch('notify', message: __('Payroll approval stage recorded.'));
    }

    public function createJournal(int $runId): void
    {
        $journal = app(HrmPayrollService::class)->createFinanceJournal(HrmPayrollRun::findOrFail($runId));
        $this->dispatch('notify', message: __('Payroll journal draft sent to Finance: :number', ['number' => $journal->entry_number]));
    }

    public function refreshFinanceStatus(int $runId): void
    {
        app(HrmPayrollService::class)->syncFinanceStatus(HrmPayrollRun::findOrFail($runId));
        $this->dispatch('notify', message: __('Finance posting status refreshed.'));
    }

    public function requestAdjustment(): void
    {
        $data = $this->validate(['adjustmentData.run_id' => ['required', 'exists:hr_payroll_runs,id'], 'adjustmentData.item_id' => ['required', 'exists:hr_payroll_items,id'], 'adjustmentData.apply_to_period_id' => ['required', 'exists:hr_payroll_periods,id'], 'adjustmentData.adjustment_type' => ['required', Rule::in(['earning', 'deduction', 'employer_cost'])], 'adjustmentData.amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'], 'adjustmentData.reason' => ['required', 'string', 'min:5', 'max:2000']])['adjustmentData'];
        $run = HrmPayrollRun::findOrFail($data['run_id']);
        $item = filled($data['item_id']) ? HrmPayrollItem::findOrFail($data['item_id']) : null;
        app(HrmPayrollAdjustmentService::class)->request($run, $item, $data);
        $this->adjustmentData = ['run_id' => '', 'item_id' => '', 'apply_to_period_id' => '', 'adjustment_type' => 'deduction', 'amount' => '', 'reason' => ''];
        $this->dispatch('notify', message: __('Payroll adjustment request submitted.'));
    }

    public function advanceAdjustment(int $id, string $action): void
    {
        app(HrmPayrollAdjustmentService::class)->advance(HrmPayrollAdjustment::findOrFail($id), $action, $this->notes['adjustment-'.$id] ?? null);
        $this->dispatch('notify', message: __('Payroll adjustment workflow updated.'));
    }

    public function rejectAdjustment(int $id): void
    {
        $reason = $this->notes['adjustment-'.$id] ?? '';
        $this->validate(['notes.adjustment-'.$id => ['required', 'string', 'min:3', 'max:2000']]);
        app(HrmPayrollAdjustmentService::class)->reject(HrmPayrollAdjustment::findOrFail($id), $reason);
        $this->dispatch('notify', message: __('Payroll adjustment rejected.'));
    }

    public function render()
    {
        $search = trim($this->search);

        return view('livewire.hrm.payroll-approvals-tab', [
            'runs' => HrmPayrollRun::query()
                ->with(['period', 'approvals.actor', 'journalEntry', 'items'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('run_number', 'like', "%{$search}%")
                    ->orWhereHas('period', fn ($periodQuery) => $periodQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"))))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest()
                ->get(),
            'adjustments' => HrmPayrollAdjustment::query()
                ->with(['run.period', 'item.employee'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('reason', 'like', "%{$search}%")
                    ->orWhere('adjustment_type', 'like', "%{$search}%")
                    ->orWhereHas('run', fn ($runQuery) => $runQuery->where('run_number', 'like', "%{$search}%"))
                    ->orWhereHas('item', fn ($itemQuery) => $itemQuery
                        ->where('employee_snapshot->employee_number', 'like', "%{$search}%")
                        ->orWhere('employee_snapshot->full_name', 'like', "%{$search}%"))))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest()
                ->get(),
            'periods' => HrmPayrollPeriod::query()->orderByDesc('starts_on')->get(),
        ]);
    }
}
