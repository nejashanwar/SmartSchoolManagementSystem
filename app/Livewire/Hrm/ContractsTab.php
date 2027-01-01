<?php

namespace App\Livewire\Hrm;

use App\Models\HrmContract;
use App\Models\HrmEmployee;
use App\Services\HrmRecruitmentService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ContractsTab extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $employeeFilter = '';

    public string $contractTypeFilter = '';

    public string $startDateFrom = '';

    public string $startDateTo = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public $attachment = null;

    public ?string $decisionNotes = null;

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmContract::class);
        $this->resetForm();
    }

    public function updated($property): void
    {
        if (in_array($property, [
            'search',
            'statusFilter',
            'employeeFilter',
            'contractTypeFilter',
            'startDateFrom',
            'startDateTo',
        ], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search',
            'statusFilter',
            'employeeFilter',
            'contractTypeFilter',
            'startDateFrom',
            'startDateTo',
        ]);

        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmContract::class);
        $this->editingId = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeTab();
        $contract = HrmContract::query()->findOrFail($id);
        Gate::authorize('update', $contract);
        $this->editingId = $id;
        $this->data = [
            'employee_id' => $contract->employee_id, 'contract_type' => $contract->contract_type,
            'starts_on' => $contract->starts_on?->toDateString(), 'ends_on' => $contract->ends_on?->toDateString(),
            'working_hours_per_week' => $contract->working_hours_per_week, 'benefits' => $contract->benefits,
            'probation_period_days' => $contract->probation_period_days, 'notes' => $contract->notes,
            'salary_terms' => Gate::allows('viewSalaryTerms', $contract) ? ($contract->salary_terms ?? []) : [],
        ];
        $this->attachment = null;
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $contract = $this->editingId ? HrmContract::query()->findOrFail($this->editingId) : null;
        Gate::authorize($contract ? 'update' : 'create', $contract ?? HrmContract::class);
        // Normalize optional numeric inputs before validation.
        // Empty HTML number inputs must become NULL, not an empty string.
        foreach (['working_hours_per_week', 'probation_period_days'] as $field) {
            if (! array_key_exists($field, $this->data) || $this->data[$field] === '') {
                $this->data[$field] = null;
            }
        }

        if (($this->data['ends_on'] ?? null) === '') {
            $this->data['ends_on'] = null;
        }

        $rules = [
            'data.employee_id' => ['required', 'integer', 'exists:hr_employees,id'],
            'data.contract_type' => ['required', Rule::in(['permanent', 'fixed_term', 'temporary', 'probation', 'part_time', 'other'])],
            'data.starts_on' => ['required', 'date'],
            'data.ends_on' => ['nullable', 'date', 'after_or_equal:data.starts_on'],
            'data.working_hours_per_week' => ['nullable', 'integer', 'min:1', 'max:168'],
            'data.benefits' => ['nullable', 'string', 'max:5000'],
            'data.probation_period_days' => ['nullable', 'integer', 'min:0', 'max:730'],
            'data.notes' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ];
        if (auth()->user()?->can('Update:HrmContractSalaryTerms')) {
            $rules['data.salary_terms'] = ['nullable', 'array'];
            $rules['data.salary_terms.base_amount'] = ['nullable', 'numeric', 'min:0', 'max:999999999'];
            $rules['data.salary_terms.currency'] = ['nullable', 'string', 'size:3'];
            $rules['data.salary_terms.reference'] = ['nullable', 'string', 'max:120'];
        }
        $validated = $this->validate($rules)['data'];
        if (! auth()->user()?->can('Update:HrmContractSalaryTerms')) {
            unset($validated['salary_terms']);
        }
        if ($this->attachment) {
            $extension = strtolower($this->attachment->getClientOriginalExtension() ?: $this->attachment->extension());
            $validated['attachment_path'] = $this->attachment->storeAs(
                'hrm/contracts/'.($contract?->contract_number ?? 'drafts'), Str::uuid().'.'.$extension, 'local',
            );
        }
        try {
            app(HrmRecruitmentService::class)->saveContract($validated, $contract);
        } catch (\Throwable $exception) {
            if (isset($validated['attachment_path'])) {
                Storage::disk('local')->delete($validated['attachment_path']);
            }
            throw $exception;
        }
        $this->formOpen = false;
        $this->attachment = null;
        $this->resetPage();
        Notification::make()->title(__('Contract saved as draft'))->success()->send();
    }

    public function submit(int $id): void
    {
        $this->authorizeTab();
        $contract = HrmContract::query()->findOrFail($id);
        app(HrmRecruitmentService::class)->submitContract($contract);
        Notification::make()->title(__('Contract sent for approval'))->success()->send();
    }

    public function decide(int $id, bool $approve): void
    {
        $this->authorizeTab();
        $contract = HrmContract::query()->findOrFail($id);
        app(HrmRecruitmentService::class)->decideContract($contract, $approve, $this->decisionNotes);
        $this->decisionNotes = null;
        Notification::make()->title($approve ? __('Contract approved') : __('Contract rejected'))->success()->send();
    }

    public function terminate(int $id): void
    {
        $this->authorizeTab();
        $validated = $this->validate(['decisionNotes' => ['required', 'string', 'min:5', 'max:1000']]);
        $contract = HrmContract::query()->findOrFail($id);
        app(HrmRecruitmentService::class)->terminateContract($contract, $validated['decisionNotes']);
        $this->decisionNotes = null;
        Notification::make()->title(__('Contract terminated'))->success()->send();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmContract::class);
        app(HrmRecruitmentService::class)->syncExpiredContracts();
        $contracts = HrmContract::query()->with(['employee.department', 'employee.position', 'approver'])
            ->when(trim($this->search) !== '', fn ($query) => $query->where(fn ($searchQuery) => $searchQuery
                ->where('contract_number', 'like', '%'.trim($this->search).'%')
                ->orWhereHas('employee', fn ($employee) => $employee
                    ->where('employee_number', 'like', '%'.trim($this->search).'%')
                    ->orWhere('first_name', 'like', '%'.trim($this->search).'%'))))
            ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
            ->when($this->employeeFilter !== '', fn ($query) => $query->where('employee_id', $this->employeeFilter))
            ->when($this->contractTypeFilter !== '', fn ($query) => $query->where('contract_type', $this->contractTypeFilter))
            ->when($this->startDateFrom !== '', fn ($query) => $query->whereDate('starts_on', '>=', $this->startDateFrom))
            ->when($this->startDateTo !== '', fn ($query) => $query->whereDate('starts_on', '<=', $this->startDateTo))
            ->latest()->paginate(10);

        $employees = HrmEmployee::query()
            ->whereIn('employment_status', ['draft', 'active', 'on_leave'])
            ->orderBy('first_name')
            ->get();

        return view('livewire.hrm.contracts-tab', compact('contracts', 'employees'));
    }

    private function resetForm(): void
    {
        $this->data = ['employee_id' => '', 'contract_type' => 'permanent', 'starts_on' => today()->toDateString(), 'ends_on' => '',
            'working_hours_per_week' => 40, 'benefits' => '', 'probation_period_days' => '', 'notes' => '', 'salary_terms' => ['base_amount' => '', 'currency' => 'ETB', 'reference' => '']];
        $this->attachment = null;
        $this->resetValidation();
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:RecruitmentAndContractsTab.Employment-contracts') ?? false, 403);
    }
}
