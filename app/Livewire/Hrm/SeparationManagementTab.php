<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmSeparation;
use App\Services\HrmEmployeeLifecycleService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class SeparationManagementTab extends Component
{
    public array $data = ['employee_id' => '', 'separation_type' => 'resignation', 'notice_date' => '', 'last_working_date' => '', 'reason' => '', 'exit_interview' => '', 'supporting_document_notes' => ''];

    public array $settlement = [];

    public array $payment = [];

    public function create(): void
    {
        $d = $this->validate(['data.employee_id' => ['required', 'exists:hr_employees,id'], 'data.separation_type' => ['required', Rule::in(['resignation', 'retirement', 'contract_expiry', 'termination', 'death', 'other'])], 'data.notice_date' => ['nullable', 'date'], 'data.last_working_date' => ['required', 'date'], 'data.reason' => ['required', 'string', 'max:4000'], 'data.exit_interview' => ['nullable', 'string', 'max:4000'], 'data.supporting_document_notes' => ['nullable', 'string', 'max:2000']])['data'];
        app(HrmEmployeeLifecycleService::class)->createSeparation($d);
        $this->dispatch('notify', message: __('Separation request submitted.'));
    }

    public function act(int $id, string $action): void
    {
        app(HrmEmployeeLifecycleService::class)->advanceSeparation(HrmSeparation::findOrFail($id), $action);
    }

    public function saveSettlement(int $id): void
    {
        $s = HrmSeparation::findOrFail($id);
        abort_unless(auth()->user()?->can('Update:HrmSeparation'), 403);
        if ($s->status !== 'clearance') {
            abort(403);
        }$defaults = $s->only(['outstanding_salary', 'approved_unpaid_salary', 'approved_deductions', 'loan_balances', 'other_liabilities', 'currency']);
        $this->settlement[$id] = array_replace($defaults, $this->settlement[$id] ?? []);
        $d = $this->validate(['settlement.'.$id.'.outstanding_salary' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'settlement.'.$id.'.approved_unpaid_salary' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'settlement.'.$id.'.approved_deductions' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'settlement.'.$id.'.loan_balances' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'settlement.'.$id.'.other_liabilities' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'settlement.'.$id.'.currency' => ['required', 'size:3']])['settlement'][$id];
        $s->fill($d);
        $s->final_payment = max(0, (float) $d['outstanding_salary'] + (float) $d['approved_unpaid_salary'] - (float) $d['approved_deductions'] - (float) $d['loan_balances'] - (float) $d['other_liabilities']);
        $s->save();
    }

    public function recordPayment(int $id): void
    {
        $d = $this->validate(['payment.'.$id.'.reference_number' => ['required', 'string', 'max:100', Rule::unique('hr_separation_payments', 'reference_number')], 'payment.'.$id.'.payment_date' => ['required', 'date'], 'payment.'.$id.'.amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2']])['payment'][$id];
        $d['currency'] = HrmSeparation::findOrFail($id)->currency;
        app(HrmEmployeeLifecycleService::class)->recordSeparationPayment(HrmSeparation::findOrFail($id), $d);
        $this->dispatch('notify', message: __('Final settlement payment recorded.'));
    }

    public function render()
    {
        return view('livewire.hrm.separation-management-tab', ['employees' => HrmEmployee::whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get(), 'separations' => HrmSeparation::with(['employee', 'clearances', 'payments'])->latest()->paginate(12)]);
    }
}
