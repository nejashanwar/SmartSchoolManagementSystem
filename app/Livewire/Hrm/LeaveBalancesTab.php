<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmLeaveBalance;
use App\Models\HrmLeaveType;
use App\Services\HrmLeaveBalanceService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class LeaveBalancesTab extends Component
{
    use WithPagination;

    public string $yearFilter = '';

    public string $employeeFilter = '';

    public string $typeFilter = '';

    public bool $formOpen = false;

    public array $data = [];

    public int $accrualYear = 0;

    public int $accrualMonth = 0;

    public ?int $viewingBalanceId = null;

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmLeaveBalance::class);
        $this->yearFilter = (string) today()->year;
        $this->accrualYear = today()->year;
        $this->accrualMonth = today()->month;
        $this->resetForm();
    }

    public function updatedYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatedEmployeeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->yearFilter = '';
        $this->employeeFilter = '';
        $this->typeFilter = '';
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorizeTab();
        Gate::authorize('manage', HrmLeaveBalance::class);
        $this->resetForm();
        $this->formOpen = true;
    }

    public function saveOpeningBalance(): void
    {
        $this->authorizeTab();
        Gate::authorize('manage', HrmLeaveBalance::class);
        $validated = $this->validate([
            'data.employee_id' => ['required', 'integer', 'exists:hr_employees,id'],
            'data.leave_type_id' => ['required', 'integer', 'exists:hr_leave_types,id'],
            'data.period_year' => ['required', 'integer', 'between:2000,2200'],
            'data.opening_balance' => ['required', 'numeric', 'between:0,9999'],
            'data.reason' => ['required', 'string', 'min:5', 'max:1000'],
        ])['data'];
        $employee = HrmEmployee::query()->findOrFail($validated['employee_id']);
        $leaveType = HrmLeaveType::query()->findOrFail($validated['leave_type_id']);
        app(HrmLeaveBalanceService::class)->adjustOpening($employee, $leaveType, (int) $validated['period_year'], (float) $validated['opening_balance'], $validated['reason']);
        $this->formOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Leave balance opening amount saved'))->success()->send();
    }

    public function viewTransactions(int $id): void
    {
        $this->authorizeTab();
        $balance = HrmLeaveBalance::query()->findOrFail($id);
        Gate::authorize('view', $balance);
        $this->viewingBalanceId = $id;
    }

    public function closeTransactions(): void
    {
        $this->viewingBalanceId = null;
    }

    public function accrue(): void
    {
        $this->authorizeTab();
        Gate::authorize('accrue', HrmLeaveBalance::class);
        $validated = $this->validate([
            'accrualYear' => ['required', 'integer', 'between:2000,2200'],
            'accrualMonth' => ['required', 'integer', 'between:1,12'],
        ]);
        $count = app(HrmLeaveBalanceService::class)->accrueMonth((int) $validated['accrualYear'], (int) $validated['accrualMonth']);
        $this->resetPage();
        Notification::make()->title(__('Monthly leave accrual completed'))->body(__('Balances updated: :count', ['count' => $count]))->success()->send();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmLeaveBalance::class);
        $year = ctype_digit($this->yearFilter)
            && (int) $this->yearFilter >= 2000
            && (int) $this->yearFilter <= 2200
                ? (int) $this->yearFilter
                : null;

        $employeeId = ctype_digit($this->employeeFilter)
            ? (int) $this->employeeFilter
            : null;

        $leaveTypeId = ctype_digit($this->typeFilter)
            ? (int) $this->typeFilter
            : null;

        $balances = HrmLeaveBalance::query()
            ->with(['employee.department', 'leaveType', 'transactions' => fn ($query) => $query->latest()->limit(5)])
            ->when($year !== null, fn ($query) => $query->where('period_year', $year))
            ->when($employeeId !== null, fn ($query) => $query->where('employee_id', $employeeId))
            ->when($leaveTypeId !== null, fn ($query) => $query->where('leave_type_id', $leaveTypeId))
            ->orderByDesc('period_year')
            ->orderBy('employee_id')
            ->paginate(15);
        $selectedBalance = $this->viewingBalanceId
            ? HrmLeaveBalance::query()
                ->with(['employee', 'leaveType', 'transactions' => fn ($query) => $query->latest()])
                ->find($this->viewingBalanceId)
            : null;

        $employees = HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get();
        $leaveTypes = HrmLeaveType::query()->where('is_paid', true)->orderBy('name')->get();

        return view('livewire.hrm.leave-balances-tab', compact('balances', 'employees', 'leaveTypes', 'selectedBalance'));
    }

    private function resetForm(): void
    {
        $this->data = ['employee_id' => '', 'leave_type_id' => '', 'period_year' => today()->year,
            'opening_balance' => 0, 'reason' => ''];
        $this->resetValidation();
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:AttendanceAndLeaveTab.Leave-balances') ?? false, 403);
    }
}
