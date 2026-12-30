<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmPerformanceCriterion;
use App\Models\HrmPosition;
use App\Services\HrmPerformanceDevelopmentService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PerformanceCriteriaTab extends Component
{
    public array $data = ['code' => '', 'name' => '', 'category' => 'job_performance', 'description' => '', 'weight' => '1', 'maximum_score' => '5', 'department_id' => '', 'position_id' => '', 'is_active' => true];

    public ?int $criterionId = null;

    public function save(): void
    {
        $data = $this->validate(['data.code' => ['required', 'string', 'max:48', Rule::unique('hr_performance_criteria', 'code')->ignore($this->criterionId)], 'data.name' => ['required', 'string', 'max:140'], 'data.category' => ['required', Rule::in(['attendance', 'punctuality', 'job_performance', 'quality', 'responsibility', 'communication', 'teamwork', 'conduct', 'role_specific', 'other'])], 'data.description' => ['nullable', 'string', 'max:2000'], 'data.weight' => ['required', 'numeric', 'gt:0', 'decimal:0,3'], 'data.maximum_score' => ['required', 'numeric', 'gt:0', 'decimal:0,2'], 'data.department_id' => ['nullable', 'exists:hr_departments,id'], 'data.position_id' => ['nullable', 'exists:hr_positions,id'], 'data.is_active' => ['boolean']])['data'];
        $data['department_id'] = $data['department_id'] ?: null;
        $data['position_id'] = $data['position_id'] ?: null;
        app(HrmPerformanceDevelopmentService::class)->saveCriterion($data, $this->criterionId ? HrmPerformanceCriterion::findOrFail($this->criterionId) : null);
        $this->criterionId = null;
        $this->data = ['code' => '', 'name' => '', 'category' => 'job_performance', 'description' => '', 'weight' => '1', 'maximum_score' => '5', 'department_id' => '', 'position_id' => '', 'is_active' => true];
        $this->dispatch('notify', message: __('Performance criterion saved.'));
    }

    public function edit(int $id): void
    {
        $criterion = HrmPerformanceCriterion::findOrFail($id);
        $this->criterionId = $criterion->getKey();
        $this->data = $criterion->only(['code', 'name', 'category', 'description', 'weight', 'maximum_score', 'department_id', 'position_id', 'is_active']);
    }

    public function toggle(int $id): void
    {
        $criterion = HrmPerformanceCriterion::findOrFail($id);
        app(HrmPerformanceDevelopmentService::class)->saveCriterion($criterion->only(['code', 'name', 'category', 'description', 'weight', 'maximum_score', 'department_id', 'position_id']) + ['is_active' => ! $criterion->is_active], $criterion);
    }

    public function render()
    {
        return view('livewire.hrm.performance-criteria-tab', [
            'criteria' => HrmPerformanceCriterion::query()->with(['department', 'position'])->orderBy('category')->orderBy('name')->get(),
            'departments' => HrmDepartment::query()->where('status', 'active')->orderBy('name')->get(),
            'positions' => HrmPosition::query()->where('status', 'active')->orderBy('title')->get(),
        ]);
    }
}
