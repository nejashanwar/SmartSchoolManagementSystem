<?php

namespace App\Livewire\Hrm;

use App\Models\HrmApplication;
use App\Models\HrmInterview;
use App\Models\User;
use App\Services\HrmRecruitmentService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class InterviewsTab extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $recommendationFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public ?int $evaluatingId = null;

    public array $evaluation = [];

    public ?int $finalizingId = null;

    public string $finalRecommendation = 'shortlist';

    public string $finalNotes = '';

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmInterview::class);
        $this->resetForm();
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search',
            'statusFilter',
            'recommendationFilter',
            'dateFrom',
            'dateTo',
        ], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'recommendationFilter',
            'dateFrom',
            'dateTo',
        ]);

        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmInterview::class);
        $this->editingId = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeTab();
        $interview = HrmInterview::query()->with('panel')->findOrFail($id);
        Gate::authorize('update', $interview);
        $this->editingId = $id;
        $this->data = [
            'application_id' => $interview->application_id,
            'starts_at' => $interview->starts_at?->format('Y-m-d\TH:i'),
            'ends_at' => $interview->ends_at?->format('Y-m-d\TH:i'),
            'location' => $interview->location, 'panel_user_ids' => $interview->panel->modelKeys(),
        ];
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $interview = $this->editingId ? HrmInterview::query()->findOrFail($this->editingId) : null;
        Gate::authorize($interview ? 'update' : 'create', $interview ?? HrmInterview::class);
        $validated = $this->validate([
            'data.application_id' => ['required', 'integer', 'exists:hr_applications,id'],
            'data.starts_at' => ['required', 'date', 'after:now'],
            'data.ends_at' => ['nullable', 'date', 'after:data.starts_at'],
            'data.location' => ['nullable', 'string', 'max:180'],
            'data.panel_user_ids' => ['required', 'array', 'min:1', 'max:20'],
            'data.panel_user_ids.*' => ['required', 'integer', Rule::exists('users', 'id')->where('is_active', true)
                ->whereIn('id', User::query()->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'ADMIN', 'HR_OFFICER', 'DEPARTMENT_HEAD']))->select('id'))],
        ])['data'];
        app(HrmRecruitmentService::class)->scheduleInterview($validated, $interview);
        $this->formOpen = false;
        $this->editingId = null;
        $this->resetPage();
        Notification::make()->title(__('Interview scheduled'))->success()->send();
    }

    public function beginEvaluation(int $id): void
    {
        $this->authorizeTab();
        $interview = HrmInterview::query()->findOrFail($id);
        Gate::authorize('evaluate', $interview);
        $this->evaluatingId = $id;
        $this->evaluation = ['score' => '', 'notes' => '', 'recommendation' => 'shortlist'];
    }

    public function saveEvaluation(): void
    {
        $this->authorizeTab();
        $interview = HrmInterview::query()->findOrFail($this->evaluatingId);
        Gate::authorize('evaluate', $interview);
        $validated = $this->validate([
            'evaluation.score' => ['nullable', 'integer', 'between:0,100'],
            'evaluation.notes' => ['required', 'string', 'max:5000'],
            'evaluation.recommendation' => ['required', Rule::in(['shortlist', 'reject', 'reinterview'])],
        ])['evaluation'];
        app(HrmRecruitmentService::class)->evaluateInterview($interview, $validated);
        $this->evaluatingId = null;
        $this->evaluation = [];
        Notification::make()->title(__('Interview evaluation saved'))->success()->send();
    }

    public function beginFinalization(int $id): void
    {
        $this->authorizeTab();
        $interview = HrmInterview::query()->withCount('evaluations')->findOrFail($id);
        Gate::authorize('finalize', $interview);
        abort_if($interview->evaluations_count === 0, 422, __('At least one panel evaluation is required before finalizing.'));
        $this->finalizingId = $id;
        $this->finalRecommendation = 'shortlist';
        $this->finalNotes = '';
    }

    public function finalize(): void
    {
        $this->authorizeTab();
        $interview = HrmInterview::query()->findOrFail($this->finalizingId);
        Gate::authorize('finalize', $interview);
        $validated = $this->validate([
            'finalRecommendation' => ['required', Rule::in(['shortlist', 'reject', 'reinterview'])],
            'finalNotes' => ['nullable', 'string', 'max:5000'],
        ]);
        app(HrmRecruitmentService::class)->finalizeInterview($interview, $validated['finalRecommendation'], $validated['finalNotes']);
        $this->finalizingId = null;
        Notification::make()->title(__('Interview finalized'))->success()->send();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmInterview::class);
        $interviews = HrmInterview::query()
            ->with(['application.vacancy', 'panel', 'evaluations.evaluator'])
            ->withCount('evaluations')
            ->when(trim($this->search) !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('location', 'like', '%'.trim($this->search).'%')
                ->orWhereHas('application', fn ($application) => $application
                    ->where('applicant_name', 'like', '%'.trim($this->search).'%')
                    ->orWhere('application_number', 'like', '%'.trim($this->search).'%')
                    ->orWhereHas('vacancy', fn ($vacancy) => $vacancy->where('title', 'like', '%'.trim($this->search).'%')))))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->recommendationFilter !== '', fn ($query) => $query->where('final_recommendation', $this->recommendationFilter))
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('starts_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('starts_at', '<=', $this->dateTo))
            ->latest('starts_at')
            ->paginate(10);
        $applications = HrmApplication::query()->whereIn('status', ['shortlisted', 'interview'])->orderBy('applicant_name')->get();
        $users = User::query()->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['super_admin', 'ADMIN', 'HR_OFFICER', 'DEPARTMENT_HEAD']))
            ->orderBy('name')->get(['id', 'name', 'email']);

        return view('livewire.hrm.interviews-tab', compact('interviews', 'applications', 'users'));
    }

    private function resetForm(): void
    {
        $this->data = ['application_id' => '', 'starts_at' => now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'),
            'ends_at' => '', 'location' => '', 'panel_user_ids' => []];
        $this->resetValidation();
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:RecruitmentAndContractsTab.Interviews') ?? false, 403);
    }
}
