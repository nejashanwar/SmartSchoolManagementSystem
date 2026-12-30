<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDevelopmentPlan;
use App\Models\HrmEmployee;
use App\Models\HrmPerformanceReview;
use App\Services\HrmPerformanceDevelopmentService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class DevelopmentPlansTab extends Component
{
    public array $data = ['employee_id' => '', 'performance_review_id' => null, 'objective' => '', 'required_skills_text' => '', 'training_recommendations' => '', 'target_date' => null, 'progress_percent' => 0, 'status' => 'planned', 'progress_notes' => '', 'review_notes' => ''];

    public array $reviewNotes = [];

    public ?int $planId = null;

    public function save(): void
    {
        $data = $this->validate(['data.employee_id' => ['required', 'exists:hr_employees,id'], 'data.performance_review_id' => ['nullable', 'exists:hr_performance_reviews,id'], 'data.objective' => ['required', 'string', 'max:220'], 'data.required_skills_text' => ['nullable', 'string', 'max:4000'], 'data.training_recommendations' => ['nullable', 'string', 'max:4000'], 'data.target_date' => ['nullable', 'date'], 'data.progress_percent' => ['required', 'integer', 'min:0', 'max:100'], 'data.status' => ['required', Rule::in(['planned', 'in_progress', 'completed', 'deferred', 'cancelled'])], 'data.progress_notes' => ['nullable', 'string', 'max:4000'], 'data.review_notes' => ['nullable', 'string', 'max:4000']])['data'];
        $data['required_skills'] = collect(preg_split('/\r\n|\r|\n/', $data['required_skills_text']))->map(fn ($line) => trim($line))->filter()->values()->all();
        unset($data['required_skills_text']);
        $data['performance_review_id'] = $data['performance_review_id'] ?: null;
        app(HrmPerformanceDevelopmentService::class)->saveDevelopmentPlan($data, $this->planId ? HrmDevelopmentPlan::findOrFail($this->planId) : null);
        $this->planId = null;
        $this->dispatch('notify', message: __('Development plan saved.'));
    }

    public function edit(int $id): void
    {
        $plan = HrmDevelopmentPlan::findOrFail($id);
        $this->planId = $plan->getKey();
        $this->data = [...$plan->only(['employee_id', 'performance_review_id', 'objective', 'training_recommendations', 'progress_percent', 'status', 'progress_notes', 'review_notes']),
            'required_skills_text' => implode("\n", $plan->required_skills ?? []), 'target_date' => $plan->target_date?->toDateString()];
    }

    public function review(int $id): void
    {
        app(HrmPerformanceDevelopmentService::class)->reviewDevelopmentPlan(HrmDevelopmentPlan::findOrFail($id), $this->reviewNotes[$id] ?? null);
        $this->dispatch('notify', message: __('Development plan reviewed.'));
    }

    public function render()
    {
        return view('livewire.hrm.development-plans-tab', [
            'plans' => HrmDevelopmentPlan::query()->with(['employee.department', 'performanceReview'])->latest()->paginate(20),
            'employees' => HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get(),
            'reviews' => HrmPerformanceReview::query()->whereIn('status', ['approved', 'acknowledged'])->with('employee')->latest()->get(),
        ]);
    }
}
