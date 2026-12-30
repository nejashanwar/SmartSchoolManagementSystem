<?php

namespace App\Livewire\Hrm;

use App\Models\HrmHoliday;
use App\Models\HrmLeaveType;
use App\Services\HrmLeaveService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class LeaveTypesTab extends Component
{
    use WithPagination;

    public bool $formOpen = false;

    public ?int $editingId = null;

    public array $data = [];

    public bool $holidayFormOpen = false;

    public ?int $editingHolidayId = null;

    public array $holidayData = [];

    public string $typeSearch = '';

    public string $typeStatusFilter = '';

    public string $holidaySearch = '';

    public string $holidayYearFilter = '';

    public string $holidayStatusFilter = '';

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmLeaveType::class);
        $this->resetTypeForm();
        $this->resetHolidayForm();
    }

    public function updatedTypeSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTypeStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedHolidaySearch(): void
    {
        $this->resetPage('holidayPage');
    }

    public function updatedHolidayYearFilter(): void
    {
        $this->resetPage('holidayPage');
    }

    public function updatedHolidayStatusFilter(): void
    {
        $this->resetPage('holidayPage');
    }

    public function clearTypeFilters(): void
    {
        $this->typeSearch = '';
        $this->typeStatusFilter = '';
        $this->resetPage();
    }

    public function clearHolidayFilters(): void
    {
        $this->holidaySearch = '';
        $this->holidayYearFilter = '';
        $this->holidayStatusFilter = '';
        $this->resetPage('holidayPage');
    }

    public function create(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmLeaveType::class);
        $this->editingId = null;
        $this->resetTypeForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeTab();
        $leaveType = HrmLeaveType::query()->findOrFail($id);
        Gate::authorize('update', $leaveType);
        $this->editingId = $id;
        $this->data = $leaveType->only([
            'code', 'name', 'description', 'is_paid', 'requires_document', 'exclude_weekends', 'exclude_holidays',
            'annual_entitlement_days', 'accrual_days_per_month', 'carryover_limit_days',
            'minimum_notice_days', 'maximum_consecutive_days', 'is_active',
        ]);
        $this->formOpen = true;
    }

    public function saveType(): void
    {
        $this->authorizeTab();
        $leaveType = $this->editingId ? HrmLeaveType::query()->findOrFail($this->editingId) : null;
        Gate::authorize($leaveType ? 'update' : 'create', $leaveType ?? HrmLeaveType::class);
        $validated = $this->validate([
            'data.code' => ['required', 'string', 'max:40', 'alpha_dash:ascii', Rule::unique('hr_leave_types', 'code')->ignore($leaveType?->getKey())],
            'data.name' => ['required', 'string', 'max:120', Rule::unique('hr_leave_types', 'name')->ignore($leaveType?->getKey())],
            'data.description' => ['nullable', 'string', 'max:4000'],
            'data.is_paid' => ['required', 'boolean'], 'data.requires_document' => ['required', 'boolean'],
            'data.exclude_weekends' => ['required', 'boolean'], 'data.exclude_holidays' => ['required', 'boolean'],
            'data.annual_entitlement_days' => ['nullable', 'numeric', 'between:0,366'],
            'data.accrual_days_per_month' => ['required', 'numeric', 'between:0,31'],
            'data.carryover_limit_days' => ['required', 'numeric', 'between:0,366'],
            'data.minimum_notice_days' => ['required', 'integer', 'between:0,365'],
            'data.maximum_consecutive_days' => ['nullable', 'integer', 'between:1,366'],
            'data.is_active' => ['required', 'boolean'],
        ])['data'];
        app(HrmLeaveService::class)->saveType($validated, $leaveType);
        $this->formOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Leave type saved'))->success()->send();
    }

    public function toggleTypeStatus(int $id): void
    {
        $this->authorizeTab();
        $leaveType = HrmLeaveType::query()->findOrFail($id);
        Gate::authorize('update', $leaveType);

        $leaveType->is_active = ! $leaveType->is_active;
        $leaveType->save();

        Notification::make()
            ->title($leaveType->is_active ? __('Leave type activated') : __('Leave type deactivated'))
            ->success()
            ->send();
    }

    public function createHoliday(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmHoliday::class);
        $this->editingHolidayId = null;
        $this->resetHolidayForm();
        $this->holidayFormOpen = true;
    }

    public function editHoliday(int $id): void
    {
        $this->authorizeTab();
        $holiday = HrmHoliday::query()->findOrFail($id);
        Gate::authorize('update', $holiday);
        $this->editingHolidayId = $id;
        $this->holidayData = ['name' => $holiday->name, 'holiday_date' => $holiday->holiday_date?->toDateString(), 'is_active' => $holiday->is_active];
        $this->holidayFormOpen = true;
    }

    public function saveHoliday(): void
    {
        $this->authorizeTab();
        $holiday = $this->editingHolidayId ? HrmHoliday::query()->findOrFail($this->editingHolidayId) : null;
        Gate::authorize($holiday ? 'update' : 'create', $holiday ?? HrmHoliday::class);
        $validated = $this->validate([
            'holidayData.name' => ['required', 'string', 'max:160'],
            'holidayData.holiday_date' => ['required', 'date', Rule::unique('hr_holidays', 'holiday_date')->ignore($holiday?->getKey())],
            'holidayData.is_active' => ['required', 'boolean'],
        ])['holidayData'];
        app(HrmLeaveService::class)->saveHoliday($validated, $holiday);
        $this->holidayFormOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Holiday saved'))->success()->send();
    }

    public function deleteHoliday(int $id): void
    {
        $this->authorizeTab();
        $holiday = HrmHoliday::query()->findOrFail($id);
        Gate::authorize('delete', $holiday);

        $holiday->delete();
        $this->resetPage('holidayPage');

        Notification::make()->title(__('Holiday deleted'))->success()->send();
    }

    public function cancel(): void
    {
        $this->formOpen = false;
        $this->holidayFormOpen = false;
        $this->editingId = null;
        $this->editingHolidayId = null;
        $this->resetTypeForm();
        $this->resetHolidayForm();
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmLeaveType::class);
        Gate::authorize('viewAny', HrmHoliday::class);
        $typeSearch = trim($this->typeSearch);
        $typeStatus = in_array($this->typeStatusFilter, ['0', '1'], true)
            ? $this->typeStatusFilter
            : '';

        $leaveTypes = HrmLeaveType::query()
            ->withCount('requests')
            ->when($typeSearch !== '', function ($query) use ($typeSearch): void {
                $query->where(function ($searchQuery) use ($typeSearch): void {
                    $searchQuery->where('name', 'like', '%'.$typeSearch.'%')
                        ->orWhere('code', 'like', '%'.$typeSearch.'%');
                });
            })
            ->when($typeStatus !== '', fn ($query) => $query->where('is_active', (bool) $typeStatus))
            ->orderBy('name')
            ->get();

        $holidaySearch = trim($this->holidaySearch);
        $holidayYear = ctype_digit($this->holidayYearFilter)
            && (int) $this->holidayYearFilter >= 2000
            && (int) $this->holidayYearFilter <= 2200
                ? (int) $this->holidayYearFilter
                : null;
        $holidayStatus = in_array($this->holidayStatusFilter, ['0', '1'], true)
            ? $this->holidayStatusFilter
            : '';

        $holidays = HrmHoliday::query()
            ->when($holidaySearch !== '', fn ($query) => $query->where('name', 'like', '%'.$holidaySearch.'%'))
            ->when($holidayYear !== null, fn ($query) => $query->whereYear('holiday_date', $holidayYear))
            ->when($holidayStatus !== '', fn ($query) => $query->where('is_active', (bool) $holidayStatus))
            ->orderByDesc('holiday_date')
            ->paginate(10, pageName: 'holidayPage')
            ->withQueryString();

        return view('livewire.hrm.leave-types-tab', compact('leaveTypes', 'holidays'));
    }

    private function resetTypeForm(): void
    {
        $this->data = ['code' => '', 'name' => '', 'description' => '', 'is_paid' => true, 'requires_document' => false,
            'exclude_weekends' => true, 'exclude_holidays' => true, 'annual_entitlement_days' => '',
            'accrual_days_per_month' => 0, 'carryover_limit_days' => 0, 'minimum_notice_days' => 0,
            'maximum_consecutive_days' => '', 'is_active' => true];
        $this->resetValidation();
    }

    private function resetHolidayForm(): void
    {
        $this->holidayData = ['name' => '', 'holiday_date' => '', 'is_active' => true];
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:AttendanceAndLeaveTab.Leave-types') ?? false, 403);
    }
}
