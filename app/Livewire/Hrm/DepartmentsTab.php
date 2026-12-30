<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmEmployee;
use App\Services\HrmOrganizationService;
use Filament\Notifications\Notification;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class DepartmentsTab extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'statusFilter'], true)) {
            $this->resetPage();
        }
    }

    public function mount(): void
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmDepartment::class);
        $this->resetForm();
    }

    public function create(): void
    {
        $this->authorizeTab();
        $this->authorize('create', HrmDepartment::class);
        $this->editingId = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $departmentId): void
    {
        $this->authorizeTab();
        $department = HrmDepartment::query()->findOrFail($departmentId);
        $this->authorize('update', $department);
        $this->editingId = $department->getKey();
        $this->data = $department->only(['name', 'code', 'description', 'head_employee_id', 'status']);
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $department = $this->editingId ? HrmDepartment::query()->findOrFail($this->editingId) : null;
        $this->authorize($department ? 'update' : 'create', $department ?? HrmDepartment::class);

        $validated = $this->validate([
            'data.name' => ['required', 'string', 'max:120', Rule::unique('hr_departments', 'name')->ignore($department?->getKey())],
            'data.code' => ['required', 'string', 'max:40', 'alpha_dash:ascii', Rule::unique('hr_departments', 'code')->ignore($department?->getKey())],
            'data.description' => ['nullable', 'string', 'max:5000'],
            'data.head_employee_id' => [
                'nullable',
                Rule::exists('hr_employees', 'id')->where('department_id', $department?->getKey() ?? 0),
            ],
            'data.status' => ['required', Rule::in(['active', 'inactive'])],
        ])['data'];

        app(HrmOrganizationService::class)->saveDepartment($validated, $department);

        $this->formOpen = false;
        $this->resetForm();
        $this->resetPage();
        Notification::make()->title(__('Department saved'))->success()->send();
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
        $this->reset(['search', 'statusFilter']);
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmDepartment::class);
        $departments = HrmDepartment::query()
            ->with('head')
            ->withCount(['employees', 'positions'])
            ->when(trim($this->search) !== '', function ($query): void {
                $term = trim($this->search);
                $query->where(fn ($nested) => $nested
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('code', 'like', "%{$term}%"));
            })
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->orderBy('name')
            ->paginate(10);

        $heads = $this->editingId
            ? HrmEmployee::query()->where('department_id', $this->editingId)->orderBy('first_name')->get()
            : collect();

        return view('livewire.hrm.departments-tab', compact('departments', 'heads'));
    }

    private function resetForm(): void
    {
        $this->data = [
            'name' => '',
            'code' => '',
            'description' => '',
            'head_employee_id' => null,
            'status' => 'active',
        ];
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:EmployeeManagementTab.Departments') ?? false, 403);
    }
}
