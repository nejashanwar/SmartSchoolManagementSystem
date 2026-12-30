<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmPosition;
use App\Services\HrmOrganizationService;
use Filament\Notifications\Notification;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class PositionsTab extends Component
{
    use WithPagination;

    public string $search = '';

    public string $departmentFilter = '';

    public string $statusFilter = '';

    public string $typeFilter = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public function updated(string $property): void
    {
        if (in_array($property, [
            'search', 'departmentFilter', 'statusFilter', 'typeFilter',
        ], true)) {
            $this->resetPage();
        }
    }

    public function mount(): void
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmPosition::class);
        $this->resetForm();
    }

    public function create(): void
    {
        $this->authorizeTab();
        $this->authorize('create', HrmPosition::class);
        $this->editingId = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $positionId): void
    {
        $this->authorizeTab();
        $position = HrmPosition::query()->findOrFail($positionId);
        $this->authorize('update', $position);
        $this->editingId = $position->getKey();
        $this->data = $position->only([
            'department_id', 'title', 'code', 'description', 'minimum_qualification',
            'salary_grade_reference', 'status', 'is_teaching_position',
        ]);
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $position = $this->editingId ? HrmPosition::query()->findOrFail($this->editingId) : null;
        $this->authorize($position ? 'update' : 'create', $position ?? HrmPosition::class);

        $validated = $this->validate([
            'data.department_id' => ['required', 'integer', 'exists:hr_departments,id'],
            'data.title' => [
                'required', 'string', 'max:120',
                Rule::unique('hr_positions', 'title')->where('department_id', $this->data['department_id'] ?? 0)->ignore($position?->getKey()),
            ],
            'data.code' => ['required', 'string', 'max:40', 'alpha_dash:ascii', Rule::unique('hr_positions', 'code')->ignore($position?->getKey())],
            'data.description' => ['nullable', 'string', 'max:5000'],
            'data.minimum_qualification' => ['nullable', 'string', 'max:160'],
            'data.salary_grade_reference' => ['nullable', 'string', 'max:80'],
            'data.status' => ['required', Rule::in(['active', 'inactive'])],
            'data.is_teaching_position' => ['required', 'boolean'],
        ])['data'];

        app(HrmOrganizationService::class)->savePosition($validated, $position);
        $this->formOpen = false;
        $this->resetForm();
        $this->resetPage();
        Notification::make()->title(__('Position saved'))->success()->send();
    }

    public function cancel(): void
    {
        $this->formOpen = false;
        $this->editingId = null;
        $this->resetForm();
        $this->resetValidation();
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search', 'departmentFilter', 'statusFilter', 'typeFilter',
        ]);
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmPosition::class);
        $positions = HrmPosition::query()
            ->with('department')
            ->withCount('employees')
            ->when(trim($this->search) !== '', function ($query): void {
                $term = trim($this->search);
                $query->where(fn ($nested) => $nested
                    ->where('title', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%")
                    ->orWhereHas('department', fn ($department) => $department->where('name', 'like', "%{$term}%")));
            })
            ->when($this->departmentFilter !== '', fn ($query) => $query->where('department_id', $this->departmentFilter))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->typeFilter === 'teaching', fn ($query) => $query->where('is_teaching_position', true))
            ->when($this->typeFilter === 'non_teaching', fn ($query) => $query->where('is_teaching_position', false))
            ->orderBy('title')
            ->paginate(10);

        $filterDepartments = HrmDepartment::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $departments = HrmDepartment::query()
            ->where(function ($query): void {
                $query->where('status', 'active');
                if ($this->editingId) {
                    $query->orWhereKey($this->data['department_id'] ?? 0);
                }
            })
            ->orderBy('name')
            ->get();

        return view('livewire.hrm.positions-tab', compact('positions', 'departments', 'filterDepartments'));
    }

    private function resetForm(): void
    {
        $this->data = [
            'department_id' => null,
            'title' => '',
            'code' => '',
            'description' => '',
            'minimum_qualification' => '',
            'salary_grade_reference' => '',
            'status' => 'active',
            'is_teaching_position' => false,
        ];
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:EmployeeManagementTab.Positions') ?? false, 403);
    }
}
