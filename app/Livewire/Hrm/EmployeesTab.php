<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmEmployee;
use App\Models\HrmPosition;
use App\Services\HrmEmployeeService;
use Filament\Notifications\Notification;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class EmployeesTab extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $categoryFilter = '';

    public string $departmentFilter = '';

    public string $positionFilter = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public array $qualifications = [];

    public ?array $temporaryCredentials = null;

    public function updated(string $property): void
    {
        if (in_array($property, [
            'search', 'statusFilter', 'categoryFilter',
            'departmentFilter', 'positionFilter',
        ], true)) {
            $this->resetPage();
        }
    }

    public function mount(): void
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmEmployee::class);
        $this->resetForm();
    }

    public function create(): void
    {
        $this->authorizeTab();
        $this->authorize('create', HrmEmployee::class);
        $this->editingId = null;
        $this->temporaryCredentials = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $employeeId): void
    {
        $this->authorizeTab();
        $employee = HrmEmployee::query()
            ->with(['emergencyContacts', 'qualifications'])
            ->findOrFail($employeeId);
        $this->authorize('update', $employee);

        $this->editingId = $employee->getKey();
        $contact = $employee->emergencyContacts->firstWhere('is_primary', true);
        $this->qualifications = $employee->qualifications->map(fn ($qualification): array => [
            'id' => $qualification->id,
            'education_level' => $qualification->education_level ?? '',
            'institution' => $qualification->institution ?? '',
            'field_of_study' => $qualification->field_of_study ?? '',
            'qualification' => $qualification->qualification ?? '',
            'graduation_year' => $qualification->graduation_year ?? '',
            'professional_certifications' => $qualification->professional_certifications ?? '',
        ])->all();
        if ($this->qualifications === []) {
            $this->qualifications = [$this->blankQualification()];
        }
        $this->data = [
            ...$employee->only([
                'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth', 'phone', 'email',
                'address', 'department_id', 'position_id', 'supervisor_id', 'employee_category',
                'employment_type', 'employment_status', 'joined_on', 'work_location',
            ]),
            'create_user_account' => false,
            'account_role' => '',
            'emergency_contact_name' => $contact?->name ?? '',
            'emergency_contact_phone' => $contact?->phone ?? '',
            'emergency_contact_relationship' => $contact?->relationship ?? '',
        ];
        $this->formOpen = true;
        $this->temporaryCredentials = null;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $employee = $this->editingId ? HrmEmployee::query()->findOrFail($this->editingId) : null;
        $this->authorize($employee ? 'update' : 'create', $employee ?? HrmEmployee::class);

        $position = filled($this->data['position_id'] ?? null)
            ? HrmPosition::query()->find($this->data['position_id'])
            : null;
        $requiresAccount = (bool) ($position?->is_teaching_position)
            || (bool) ($this->data['create_user_account'] ?? false)
            || (bool) ($employee?->user_id);
        $categoryOptions = $position?->is_teaching_position
            ? ['teaching']
            : ['administrative', 'support_staff', 'other'];
        $emailRules = [$requiresAccount ? 'required' : 'nullable', 'email', 'max:255'];
        $emailRules[] = Rule::unique('users', 'email')->ignore($employee?->user_id);
        $emailRules[] = Rule::unique('hr_employees', 'email')->ignore($employee?->getKey());
        $statusOptions = $employee
            ? ($employee->employment_status === 'separated' ? ['separated'] : ['draft', 'active', 'on_leave', 'suspended'])
            : ['draft', 'active'];

        $validatedForm = $this->validate([
            'data.first_name' => ['required', 'string', 'max:100'],
            'data.middle_name' => ['nullable', 'string', 'max:100'],
            'data.last_name' => ['nullable', 'string', 'max:100'],
            'data.gender' => ['nullable', Rule::in(['female', 'male', 'other'])],
            'data.date_of_birth' => ['nullable', 'date', 'before:today'],
            'data.phone' => ['nullable', 'string', 'max:40'],
            'data.email' => $emailRules,
            'data.address' => ['nullable', 'string', 'max:2000'],
            'data.department_id' => ['required', 'integer', 'exists:hr_departments,id'],
            'data.position_id' => [
                'required',
                'integer',
                Rule::exists('hr_positions', 'id')->where('department_id', $this->data['department_id'] ?? 0),
            ],
            'data.supervisor_id' => [
                'nullable',
                'integer',
                Rule::exists('hr_employees', 'id'),
                Rule::notIn([$employee?->getKey()]),
            ],
            'data.employee_category' => ['required', Rule::in($categoryOptions)],
            'data.employment_type' => ['nullable', Rule::in(['permanent', 'fixed_term', 'temporary', 'probation', 'part_time'])],
            'data.employment_status' => ['required', Rule::in($statusOptions)],
            'data.joined_on' => ['nullable', 'date'],
            'data.work_location' => ['nullable', 'string', 'max:160'],
            'data.create_user_account' => ['nullable', 'boolean'],
            'data.account_role' => [Rule::requiredIf((bool) ($this->data['create_user_account'] ?? false) && ! $position?->is_teaching_position), 'nullable', Rule::in(['HR_OFFICER', 'PAYROLL_OFFICER', 'ATTENDANCE_OFFICER', 'DEPARTMENT_HEAD'])],
            'data.emergency_contact_name' => ['nullable', 'string', 'max:160', 'required_with:data.emergency_contact_phone'],
            'data.emergency_contact_phone' => ['nullable', 'string', 'max:40', 'required_with:data.emergency_contact_name'],
            'data.emergency_contact_relationship' => ['nullable', 'string', 'max:80'],
            'qualifications' => ['array', 'max:20'],
            'qualifications.*.id' => ['nullable', 'integer'],
            'qualifications.*.education_level' => ['nullable', 'string', 'max:120'],
            'qualifications.*.institution' => ['nullable', 'string', 'max:180'],
            'qualifications.*.field_of_study' => ['nullable', 'string', 'max:180'],
            'qualifications.*.qualification' => ['nullable', 'string', 'max:180'],
            'qualifications.*.graduation_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'qualifications.*.professional_certifications' => ['nullable', 'string', 'max:4000'],
        ]);
        $validated = $validatedForm['data'];

        $validated['qualifications'] = $validatedForm['qualifications'] ?? [];

        if ($employee) {
            $savedEmployee = app(HrmEmployeeService::class)->update($employee, $validated);
            $this->temporaryCredentials = null;
            Notification::make()->title(__('Employee record updated'))->success()->send();
        } else {
            $result = app(HrmEmployeeService::class)->create($validated);
            $savedEmployee = $result['employee'];
            $this->temporaryCredentials = $result['temporary_credentials'];
            Notification::make()->title(__('Employee registered'))->success()->send();
        }

        $this->editingId = $savedEmployee->getKey();
        $this->formOpen = false;
        $this->resetPage();
    }

    public function dismissTemporaryCredentials(): void
    {
        $this->temporaryCredentials = null;
    }

    public function selectedPositionIsTeaching(): bool
    {
        if (! filled($this->data['position_id'] ?? null)) {
            return false;
        }

        return (bool) HrmPosition::query()->whereKey($this->data['position_id'])->value('is_teaching_position');
    }

    public function addQualification(): void
    {
        abort_unless(auth()->user()?->can('View:EmployeeManagementTab.Employees') ?? false, 403);
        $this->qualifications[] = $this->blankQualification();
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->formOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search', 'statusFilter', 'categoryFilter',
            'departmentFilter', 'positionFilter',
        ]);
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeTab();
        $this->authorize('viewAny', HrmEmployee::class);
        $employees = HrmEmployee::query()
            ->with(['department', 'position', 'user'])
            ->withCount(['documents' => function ($query): void {
                if (! auth()->user()?->can('View:DisciplinaryCase')) {
                    $query->where('document_type', '!=', 'disciplinary');
                }
            }])
            ->when(trim($this->search) !== '', function ($query): void {
                $term = trim($this->search);
                $query->where(function ($nested) use ($term): void {
                    $nested->where('employee_number', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('middle_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->when($this->statusFilter !== '', fn ($query) => $query->where('employment_status', $this->statusFilter))
            ->when($this->categoryFilter !== '', fn ($query) => $query->where('employee_category', $this->categoryFilter))
            ->when($this->departmentFilter !== '', fn ($query) => $query->where('department_id', $this->departmentFilter))
            ->when($this->positionFilter !== '', fn ($query) => $query->where('position_id', $this->positionFilter))
            ->orderByDesc('id')
            ->paginate(12);

        $departments = HrmDepartment::query()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $filterDepartments = HrmDepartment::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $filterPositions = HrmPosition::query()
            ->with('department')
            ->orderBy('title')
            ->get(['id', 'title', 'department_id']);

        $positions = HrmPosition::query()
            ->with('department')
            ->where('status', 'active')
            ->when($this->data['department_id'] ?? null, fn ($query, $departmentId) => $query->where('department_id', $departmentId))
            ->orderBy('title')
            ->get();

        $supervisors = HrmEmployee::query()
            ->where('employment_status', 'active')
            ->when($this->editingId, fn ($query) => $query->where('id', '!=', $this->editingId))
            ->orderBy('first_name')
            ->get();

        $editingEmployee = $this->editingId
            ? HrmEmployee::query()->with(['department', 'position'])->find($this->editingId)
            : null;

        return view('livewire.hrm.employees-tab', compact(
            'employees', 'departments', 'positions', 'supervisors',
            'editingEmployee', 'filterDepartments', 'filterPositions'
        ));
    }

    private function resetForm(): void
    {
        $this->data = [
            'first_name' => '', 'middle_name' => '', 'last_name' => '', 'gender' => '',
            'date_of_birth' => '', 'phone' => '', 'email' => '', 'address' => '',
            'department_id' => '', 'position_id' => '', 'supervisor_id' => '',
            'employee_category' => 'other', 'employment_type' => '', 'employment_status' => 'active',
            'joined_on' => now()->toDateString(), 'work_location' => '',
            'create_user_account' => false, 'account_role' => '',
            'emergency_contact_name' => '', 'emergency_contact_phone' => '', 'emergency_contact_relationship' => '',
        ];
        $this->qualifications = [$this->blankQualification()];
    }

    private function blankQualification(): array
    {
        return [
            'id' => null,
            'education_level' => '',
            'institution' => '',
            'field_of_study' => '',
            'qualification' => '',
            'graduation_year' => '',
            'professional_certifications' => '',
        ];
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:EmployeeManagementTab.Employees') ?? false, 403);
    }
}
