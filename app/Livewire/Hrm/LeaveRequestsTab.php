<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmLeaveRequest;
use App\Models\HrmLeaveType;
use App\Services\HrmLeaveService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class LeaveRequestsTab extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public $supportingDocument = null;

    public ?string $decisionNotes = null;

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmLeaveRequest::class);
        $this->resetForm();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmLeaveRequest::class);
        $this->editingId = null;
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeTab();
        $request = HrmLeaveRequest::query()->findOrFail($id);
        Gate::authorize('update', $request);
        $this->editingId = $id;
        $this->data = [
            'employee_id' => $request->employee_id, 'leave_type_id' => $request->leave_type_id,
            'starts_on' => $request->starts_on?->toDateString(), 'ends_on' => $request->ends_on?->toDateString(),
            'reason' => $request->reason,
        ];
        $this->formOpen = true;
    }

    public function save(): void
    {
        $this->authorizeTab();
        $request = $this->editingId ? HrmLeaveRequest::query()->findOrFail($this->editingId) : null;
        Gate::authorize($request ? 'update' : 'create', $request ?? HrmLeaveRequest::class);
        $validated = $this->validate([
            'data.employee_id' => ['required', 'integer', 'exists:hr_employees,id'],
            'data.leave_type_id' => ['required', 'integer', 'exists:hr_leave_types,id'],
            'data.starts_on' => ['required', 'date', 'after_or_equal:today'],
            'data.ends_on' => ['required', 'date', 'after_or_equal:data.starts_on'],
            'data.reason' => ['required', 'string', 'min:5', 'max:4000'],
            'supportingDocument' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ])['data'];
        if ($this->supportingDocument) {
            Gate::authorize('upload', HrmLeaveRequest::class);
            $employee = HrmEmployee::query()->findOrFail($validated['employee_id']);
            $extension = strtolower($this->supportingDocument->getClientOriginalExtension() ?: $this->supportingDocument->extension());
            $validated['supporting_document_path'] = $this->supportingDocument->storeAs(
                'hrm/leave-supporting-documents/'.$employee->employee_number,
                Str::uuid().'.'.$extension,
                'local',
            );
        }
        try {
            $saved = app(HrmLeaveService::class)->saveDraft($validated, $request);
        } catch (\Throwable $exception) {
            if (isset($validated['supporting_document_path'])) {
                Storage::disk('local')->delete($validated['supporting_document_path']);
            }
            throw $exception;
        }
        $this->editingId = $saved->getKey();
        $this->supportingDocument = null;
        $this->formOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Leave request saved as draft'))->success()->send();
    }

    public function submit(int $id): void
    {
        $this->authorizeTab();
        app(HrmLeaveService::class)->submitRequest(HrmLeaveRequest::query()->findOrFail($id));
        Notification::make()->title(__('Leave request submitted'))->success()->send();
    }

    public function review(int $id): void
    {
        $this->authorizeTab();
        app(HrmLeaveService::class)->reviewRequest(HrmLeaveRequest::query()->findOrFail($id));
        Notification::make()->title(__('Leave request moved to review'))->success()->send();
    }

    public function decide(int $id, bool $approve): void
    {
        $this->authorizeTab();
        app(HrmLeaveService::class)->decideRequest(HrmLeaveRequest::query()->findOrFail($id), $approve, $this->decisionNotes);
        $this->decisionNotes = null;
        Notification::make()->title($approve ? __('Leave request approved') : __('Leave request rejected'))->success()->send();
    }

    public function cancel(): void
    {
        $this->formOpen = false;
        $this->editingId = null;
        $this->supportingDocument = null;
        $this->resetForm();
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmLeaveRequest::class);
        app(HrmLeaveService::class)->syncCompletedRequests();
        $search = trim($this->search);
        $allowedStatuses = ['draft', 'submitted', 'under_review', 'approved', 'rejected', 'completed'];
        $status = in_array($this->statusFilter, $allowedStatuses, true)
            ? $this->statusFilter
            : '';

        $requests = HrmLeaveRequest::query()
            ->with(['employee.department', 'leaveType', 'creator', 'reviewer'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('request_number', 'like', '%'.$search.'%')
                        ->orWhereHas('employee', function ($employee) use ($search): void {
                            $employee->where('employee_number', 'like', '%'.$search.'%')
                                ->orWhere('first_name', 'like', '%'.$search.'%');
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(12);
        $employees = HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get();
        $leaveTypes = HrmLeaveType::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.hrm.leave-requests-tab', compact('requests', 'employees', 'leaveTypes'));
    }

    private function resetForm(): void
    {
        $this->data = ['employee_id' => '', 'leave_type_id' => '', 'starts_on' => today()->toDateString(),
            'ends_on' => today()->toDateString(), 'reason' => ''];
        $this->supportingDocument = null;
        $this->resetValidation();
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:AttendanceAndLeaveTab.Leave-requests') ?? false, 403);
    }
}
