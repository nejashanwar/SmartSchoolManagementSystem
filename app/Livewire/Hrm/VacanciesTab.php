<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmPosition;
use App\Models\HrmVacancy;
use App\Services\HrmRecruitmentService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class VacanciesTab extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $departmentFilter = '';

    public string $positionFilter = '';

    public string $employmentTypeFilter = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmVacancy::class);
        $this->resetForm();
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search',
            'statusFilter',
            'departmentFilter',
            'positionFilter',
            'employmentTypeFilter',
        ], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'departmentFilter',
            'positionFilter',
            'employmentTypeFilter',
        ]);

        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmVacancy::class);
        $this->editingId = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeTab();
        $vacancy = HrmVacancy::query()->findOrFail($id);
        Gate::authorize('update', $vacancy);
        $this->editingId = $id;
        $this->data = $vacancy->only([
            'title', 'department_id', 'position_id', 'employees_required', 'job_description',
            'qualification_requirements', 'experience_requirements', 'employment_type', 'opens_on', 'closes_on',
        ]);
        $this->data['opens_on'] = $vacancy->opens_on?->toDateString();
        $this->data['closes_on'] = $vacancy->closes_on?->toDateString();
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $vacancy = $this->editingId ? HrmVacancy::query()->findOrFail($this->editingId) : null;
        Gate::authorize($vacancy ? 'update' : 'create', $vacancy ?? HrmVacancy::class);
        $validated = $this->validate([
            'data.title' => ['required', 'string', 'max:160'],
            'data.department_id' => ['required', 'integer', 'exists:hr_departments,id'],
            'data.position_id' => ['required', 'integer', Rule::exists('hr_positions', 'id')->where('department_id', $this->data['department_id'] ?? 0)],
            'data.employees_required' => ['required', 'integer', 'between:1,999'],
            'data.job_description' => ['required', 'string', 'max:10000'],
            'data.qualification_requirements' => ['nullable', 'string', 'max:5000'],
            'data.experience_requirements' => ['nullable', 'string', 'max:5000'],
            'data.employment_type' => ['required', Rule::in(['permanent', 'fixed_term', 'temporary', 'probation', 'part_time', 'other'])],
            'data.opens_on' => ['required', 'date'],
            'data.closes_on' => ['required', 'date', 'after_or_equal:data.opens_on', 'after_or_equal:today'],
        ])['data'];
        $vacancy = app(HrmRecruitmentService::class)->saveVacancy($validated, $vacancy);
        $this->editingId = $vacancy->getKey();
        $this->formOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Vacancy saved as draft'))->success()->send();
    }

    public function approve(int $id): void
    {
        $this->authorizeTab();
        $vacancy = HrmVacancy::query()->findOrFail($id);
        app(HrmRecruitmentService::class)->approveVacancy($vacancy);
        Notification::make()->title(__('Vacancy approved'))->success()->send();
    }

    public function cancel(): void
    {
        $this->formOpen = false;
        $this->editingId = null;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmVacancy::class);
        app(HrmRecruitmentService::class)->syncVacancyStatuses();
        $vacancies = HrmVacancy::query()->with(['department', 'position', 'creator', 'approver'])->withCount('applications')
            ->when(trim($this->search) !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('vacancy_number', 'like', '%'.trim($this->search).'%')
                ->orWhere('title', 'like', '%'.trim($this->search).'%')))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->departmentFilter !== '', fn ($query) => $query->where('department_id', $this->departmentFilter))
            ->when($this->positionFilter !== '', fn ($query) => $query->where('position_id', $this->positionFilter))
            ->when($this->employmentTypeFilter !== '', fn ($query) => $query->where('employment_type', $this->employmentTypeFilter))
            ->latest()->paginate(10);

        $departments = HrmDepartment::query()->where('status', 'active')->orderBy('name')->get();

        // Keep form positions dependent on the selected form department.
        $positions = HrmPosition::query()
            ->where('department_id', $this->data['department_id'] ?? 0)
            ->where('status', 'active')
            ->orderBy('title')
            ->get();

        // Filter positions are independent from the vacancy form.
        $filterPositions = HrmPosition::query()
            ->where('status', 'active')
            ->when($this->departmentFilter !== '', fn ($query) => $query->where('department_id', $this->departmentFilter))
            ->orderBy('title')
            ->get();

        return view('livewire.hrm.vacancies-tab', compact(
            'vacancies', 'departments', 'positions', 'filterPositions'
        ));
    }

    private function resetForm(): void
    {
        $this->data = [
            'title' => '', 'department_id' => '', 'position_id' => '', 'employees_required' => 1,
            'job_description' => '', 'qualification_requirements' => '', 'experience_requirements' => '',
            'employment_type' => 'permanent', 'opens_on' => today()->toDateString(), 'closes_on' => today()->addMonth()->toDateString(),
        ];
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:RecruitmentAndContractsTab.Vacancies') ?? false, 403);
    }
}
