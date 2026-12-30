<?php

namespace App\Livewire\Hrm;

use App\Models\HrmEmployee;
use App\Models\HrmStaffAttendanceCorrection;
use App\Models\HrmStaffAttendanceRecord;
use App\Models\HrmStaffAttendanceSession;
use App\Services\HrmStaffAttendanceService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class StaffAttendanceTab extends Component
{
    use WithPagination;

    public string $dateFilter = '';

    public bool $sessionFormOpen = false;

    public array $sessionData = [];

    public bool $recordFormOpen = false;

    public ?int $sessionId = null;

    public ?int $recordId = null;

    public bool $correctionMode = false;

    public array $data = [];

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmStaffAttendanceSession::class);
        $this->dateFilter = today()->toDateString();
        $this->resetForms();
    }

    public function updatedDateFilter(): void
    {
        if ($this->dateFilter !== '' && ! strtotime($this->dateFilter)) {
            $this->dateFilter = today()->toDateString();
        }

        $this->resetPage();
    }

    public function clearDateFilter(): void
    {
        $this->dateFilter = '';
        $this->resetPage();
    }

    public function createSession(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmStaffAttendanceSession::class);
        $this->sessionData = ['name' => __('Daily attendance'), 'shift_code' => 'regular',
            'attendance_date' => $this->dateFilter ?: today()->toDateString(),
            'starts_at' => '08:00', 'ends_at' => '17:00'];
        $this->sessionFormOpen = true;
    }

    public function saveSession(): void
    {
        $this->authorizeTab();
        Gate::authorize('create', HrmStaffAttendanceSession::class);
        $validated = $this->validate([
            'sessionData.name' => ['required', 'string', 'max:160'],
            'sessionData.shift_code' => ['required', 'string', 'max:40', 'alpha_dash:ascii', Rule::unique('hr_staff_attendance_sessions', 'shift_code')->where('attendance_date', $this->sessionData['attendance_date'] ?? null)],
            'sessionData.attendance_date' => ['required', 'date', 'before_or_equal:today'],
            'sessionData.starts_at' => ['nullable', 'date_format:H:i'],
            'sessionData.ends_at' => ['nullable', 'date_format:H:i', 'after:sessionData.starts_at'],
        ])['sessionData'];
        app(HrmStaffAttendanceService::class)->createSession($validated);
        $this->sessionFormOpen = false;
        $this->resetPage();
        Notification::make()->title(__('Attendance session created'))->success()->send();
    }

    public function beginRecord(int $sessionId, ?int $recordId = null): void
    {
        $this->authorizeTab();
        $session = HrmStaffAttendanceSession::query()->findOrFail($sessionId);
        if ($recordId) {
            $record = HrmStaffAttendanceRecord::query()->findOrFail($recordId);
            abort_unless((int) $record->session_id === $sessionId, 404);
            if ($session->status === 'approved') {
                Gate::authorize('requestCorrection', $record);
            } else {
                Gate::authorize('record', $session);
                abort_unless($session->status === 'open', 403);
            }
            $this->data = [
                'employee_id' => $record->employee_id, 'status' => $record->status,
                'check_in_at' => $record->check_in_at?->format('Y-m-d\TH:i') ?? '',
                'check_out_at' => $record->check_out_at?->format('Y-m-d\TH:i') ?? '',
                'notes' => $record->notes ?? '', 'reason' => '',
            ];
            $this->correctionMode = $session->status === 'approved';
            $this->recordId = $recordId;
        } else {
            Gate::authorize('record', $session);
            $this->data = ['employee_id' => '', 'status' => 'present', 'check_in_at' => '', 'check_out_at' => '', 'notes' => '', 'reason' => ''];
            $this->correctionMode = false;
            $this->recordId = null;
        }
        $this->sessionId = $sessionId;
        $this->recordFormOpen = true;
    }

    public function saveAttendance(): void
    {
        $this->authorizeTab();
        $session = HrmStaffAttendanceSession::query()->findOrFail($this->sessionId);
        $rules = [
            'data.employee_id' => ['required', 'integer', 'exists:hr_employees,id'],
            'data.status' => ['required', Rule::in(['present', 'absent', 'late', 'half_day', 'excused', 'on_leave'])],
            'data.check_in_at' => ['nullable', 'date'], 'data.check_out_at' => ['nullable', 'date', 'after:data.check_in_at'],
            'data.notes' => ['nullable', 'string', 'max:2000'],
        ];
        if ($this->correctionMode) {
            $rules['data.reason'] = ['required', 'string', 'min:5', 'max:2000'];
        }
        $validated = $this->validate($rules)['data'];
        if ($this->correctionMode) {
            $record = HrmStaffAttendanceRecord::query()->findOrFail($this->recordId);
            app(HrmStaffAttendanceService::class)->requestCorrection($record, $validated);
            Notification::make()->title(__('Attendance correction submitted for review'))->success()->send();
        } else {
            $record = $this->recordId ? HrmStaffAttendanceRecord::query()->findOrFail($this->recordId) : null;
            app(HrmStaffAttendanceService::class)->record($session, $validated, $record);
            Notification::make()->title(__('Staff attendance recorded'))->success()->send();
        }
        $this->recordFormOpen = false;
        $this->resetPage();
    }

    public function submitSession(int $id): void
    {
        $this->authorizeTab();
        app(HrmStaffAttendanceService::class)->submitSession(HrmStaffAttendanceSession::query()->findOrFail($id));
        Notification::make()->title(__('Attendance session sent for approval'))->success()->send();
    }

    public function approveSession(int $id): void
    {
        $this->authorizeTab();
        app(HrmStaffAttendanceService::class)->approveSession(HrmStaffAttendanceSession::query()->findOrFail($id));
        Notification::make()->title(__('Attendance session approved'))->success()->send();
    }

    public function decideCorrection(int $id, bool $approve): void
    {
        $this->authorizeTab();
        Gate::authorize('decideCorrection', HrmStaffAttendanceCorrection::query()->findOrFail($id));
        app(HrmStaffAttendanceService::class)->decideCorrection(HrmStaffAttendanceCorrection::query()->findOrFail($id), $approve);
        Notification::make()->title($approve ? __('Attendance correction approved') : __('Attendance correction rejected'))->success()->send();
    }

    public function cancelForm(): void
    {
        $this->sessionFormOpen = false;
        $this->recordFormOpen = false;
        $this->resetForms();
        $this->resetValidation();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmStaffAttendanceSession::class);
        $sessions = HrmStaffAttendanceSession::query()->with(['creator', 'submitter', 'approver', 'records.employee', 'records.recorder', 'records.approver', 'records.corrections.requester'])
            ->when($this->dateFilter !== '', fn ($query) => $query->whereDate('attendance_date', $this->dateFilter))
            ->withCount('records')->orderByDesc('attendance_date')->orderByDesc('id')->paginate(8);
        $employees = HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->orderBy('first_name')->get();
        $corrections = HrmStaffAttendanceCorrection::query()->with(['attendanceRecord.employee', 'requester'])
            ->where('status', 'pending')->latest()->limit(20)->get();

        return view('livewire.hrm.staff-attendance-tab', compact('sessions', 'employees', 'corrections'));
    }

    private function resetForms(): void
    {
        $this->sessionData = ['name' => '', 'shift_code' => 'regular', 'attendance_date' => today()->toDateString(), 'starts_at' => '', 'ends_at' => ''];
        $this->data = ['employee_id' => '', 'status' => 'present', 'check_in_at' => '', 'check_out_at' => '', 'notes' => '', 'reason' => ''];
        $this->sessionId = null;
        $this->recordId = null;
        $this->correctionMode = false;
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:AttendanceAndLeaveTab.Staff-attendance') ?? false, 403);
    }
}
