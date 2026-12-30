<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmPerformanceCriterion;
use App\Models\HrmPerformanceReview;
use App\Models\User;
use App\Services\HrmPerformanceDevelopmentService;
use Livewire\Component;

class PerformanceReviewsTab extends Component
{
    public array $data = ['employee_id' => '', 'reviewer_id' => '', 'period_starts_on' => '', 'period_ends_on' => '', 'review_date' => '', 'comments' => '', 'strengths' => '', 'improvement_areas' => '', 'recommendations' => ''];

    public array $scores = [];

    public array $feedback = [];

    public function mount(): void
    {
        foreach (HrmPerformanceCriterion::query()->where('is_active', true)->get() as $criterion) {
            $this->scores[$criterion->id] = ['score' => 0, 'comments' => ''];
        }
    }

    public function save(): void
    {
        $data = $this->validate(['data.employee_id' => ['required', 'exists:hr_employees,id'], 'data.reviewer_id' => ['required', 'exists:users,id'], 'data.period_starts_on' => ['required', 'date'], 'data.period_ends_on' => ['required', 'date', 'after_or_equal:data.period_starts_on'], 'data.review_date' => ['nullable', 'date'], 'data.comments' => ['nullable', 'string', 'max:4000'], 'data.strengths' => ['nullable', 'string', 'max:4000'], 'data.improvement_areas' => ['nullable', 'string', 'max:4000'], 'data.recommendations' => ['nullable', 'string', 'max:4000'], 'scores' => ['required', 'array', 'min:1'], 'scores.*.score' => ['required', 'numeric', 'min:0'], 'scores.*.comments' => ['nullable', 'string', 'max:1000']]);
        app(HrmPerformanceDevelopmentService::class)->saveReview([...$data['data'], 'scores' => $data['scores']]);
        $this->dispatch('notify', message: __('Performance review saved as draft.'));
    }

    public function submit(int $id): void
    {
        app(HrmPerformanceDevelopmentService::class)->submitReview(HrmPerformanceReview::findOrFail($id));
        $this->dispatch('notify', message: __('Performance review submitted.'));
    }

    public function review(int $id): void
    {
        app(HrmPerformanceDevelopmentService::class)->review(HrmPerformanceReview::findOrFail($id), $this->feedback['review-'.$id] ?? null);
        $this->dispatch('notify', message: __('Performance review marked reviewed.'));
    }

    public function approve(int $id): void
    {
        app(HrmPerformanceDevelopmentService::class)->approve(HrmPerformanceReview::findOrFail($id));
        $this->dispatch('notify', message: __('Performance review approved.'));
    }

    public function acknowledge(int $id): void
    {
        app(HrmPerformanceDevelopmentService::class)->acknowledge(HrmPerformanceReview::findOrFail($id), $this->feedback['employee-'.$id] ?? null);
        $this->dispatch('notify', message: __('Performance review acknowledged.'));
    }

    public function render()
    {
        return view('livewire.hrm.performance-reviews-tab', [
            'reviews' => HrmPerformanceReview::query()->with(['employee.department', 'reviewer', 'items'])->latest()->paginate(12),
            'employees' => HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get(),
            'reviewers' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'criteria' => HrmPerformanceCriterion::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get(),
        ]);
    }
}
