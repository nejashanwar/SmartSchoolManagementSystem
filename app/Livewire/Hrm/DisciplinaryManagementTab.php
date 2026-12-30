<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDisciplinaryCase;
use App\Models\HrmEmployee;
use App\Services\HrmEmployeeLifecycleService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class DisciplinaryManagementTab extends Component
{
    public array $data = ['employee_id' => '', 'incident_date' => '', 'incident_description' => ''];

    public array $updates = [];

    public function report(): void
    {
        $d = $this->validate(['data.employee_id' => ['required', 'exists:hr_employees,id'], 'data.incident_date' => ['required', 'date'], 'data.incident_description' => ['required', 'string', 'max:5000']])['data'];
        app(HrmEmployeeLifecycleService::class)->createDisciplinaryCase($d);
        $this->dispatch('notify', message: __('Disciplinary case reported.'));
    }

    public function save(int $id): void
    {
        $case = HrmDisciplinaryCase::findOrFail($id);
        $input = $this->updates[$id] ?? [];
        $d = validator(['status' => $input['status'] ?? $case->status, 'investigation_details' => $input['investigation_details'] ?? $case->investigation_details, 'employee_response' => $input['employee_response'] ?? $case->employee_response, 'decision' => $input['decision'] ?? $case->decision, 'action_taken' => $input['action_taken'] ?? $case->action_taken, 'review_date' => $input['review_date'] ?? $case->review_date?->toDateString()], ['status' => ['required', Rule::in(['reported', 'under_investigation', 'employee_response', 'decision', 'closed'])], 'investigation_details' => ['nullable', 'string', 'max:5000'], 'employee_response' => ['nullable', 'string', 'max:5000'], 'decision' => ['nullable', 'string', 'max:5000'], 'action_taken' => ['nullable', Rule::in(['verbal_warning', 'written_warning', 'final_warning', 'suspension', 'other'])], 'review_date' => ['nullable', 'date']])->validate();
        app(HrmEmployeeLifecycleService::class)->updateDisciplinaryCase($case, $d);
        $this->dispatch('notify', message: __('Disciplinary case updated.'));
    }

    public function render()
    {
        abort_unless(auth()->user()?->can('View:DisciplinaryCase'), 403);

        return view('livewire.hrm.disciplinary-management-tab', ['employees' => HrmEmployee::whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get(), 'cases' => HrmDisciplinaryCase::with(['employee', 'actions'])->latest()->paginate(12)]);
    }
}
