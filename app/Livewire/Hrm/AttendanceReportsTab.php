<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmStaffAttendanceRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class AttendanceReportsTab extends Component
{
    use WithPagination;

    public string $reportMode = 'daily';

    public string $reportDate = '';

    public string $reportMonth = '';

    public string $departmentId = '';

    public function mount(): void
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmStaffAttendanceRecord::class);
        $this->reportDate = today()->toDateString();
        $this->reportMonth = today()->format('Y-m');
    }

    public function updatedReportMode(): void
    {
        $this->resetPage();
    }

    public function updatedReportDate(): void
    {
        $this->resetPage();
    }

    public function updatedReportMonth(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentId(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reportMode = 'daily';
        $this->reportDate = today()->toDateString();
        $this->reportMonth = today()->format('Y-m');
        $this->departmentId = '';
        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeTab();
        Gate::authorize('viewAny', HrmStaffAttendanceRecord::class);
        $base = HrmStaffAttendanceRecord::query()
            ->when($this->reportMode === 'daily', fn ($query) => $query->whereDate('attendance_date', $this->reportDate))
            ->when($this->reportMode !== 'daily' && $this->reportMonth !== '', function ($query): void {
                [$year, $month] = array_map('intval', explode('-', $this->reportMonth));
                $query->whereYear('attendance_date', $year)->whereMonth('attendance_date', $month);
            })
            ->when($this->departmentId !== '', fn ($query) => $query->whereHas('employee', fn ($employee) => $employee->where('department_id', $this->departmentId)))
            ->when($this->reportMode === 'absences', fn ($query) => $query->where('status', 'absent'))
            ->when($this->reportMode === 'late', fn ($query) => $query->where('status', 'late'));
        $summary = (clone $base)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $records = (clone $base)->with(['employee.department', 'session', 'recorder', 'approver'])
            ->orderByDesc('attendance_date')->orderBy('employee_id')->paginate(20);
        $departmentQuery = HrmStaffAttendanceRecord::query()
            ->join('hr_employees', 'hr_employees.id', '=', 'hr_staff_attendance_records.employee_id')
            ->join('hr_departments', 'hr_departments.id', '=', 'hr_employees.department_id')
            ->when($this->reportMode === 'daily', fn ($query) => $query->whereDate('attendance_date', $this->reportDate))
            ->when($this->reportMode !== 'daily' && $this->reportMonth !== '', function ($query): void {
                [$year, $month] = array_map('intval', explode('-', $this->reportMonth));
                $query->whereYear('attendance_date', $year)->whereMonth('attendance_date', $month);
            })
            ->when($this->departmentId !== '', fn ($query) => $query->where('hr_departments.id', $this->departmentId));
        $departmentSummaries = (clone $departmentQuery)->select('hr_departments.name')
            ->selectRaw('count(*) as recorded, sum(case when hr_staff_attendance_records.status = ? then 1 else 0 end) as present_count', ['present'])
            ->selectRaw('sum(case when hr_staff_attendance_records.status = ? then 1 else 0 end) as absent_count', ['absent'])
            ->selectRaw('sum(case when hr_staff_attendance_records.status = ? then 1 else 0 end) as late_count', ['late'])
            ->selectRaw('sum(case when hr_staff_attendance_records.status = ? then 1 else 0 end) as leave_count', ['on_leave'])
            ->groupBy('hr_departments.id', 'hr_departments.name')->orderBy('hr_departments.name')->get();
        $departments = HrmDepartment::query()->orderBy('name')->get(['id', 'name']);

        return view('livewire.hrm.attendance-reports-tab', compact('records', 'summary', 'departments', 'departmentSummaries'));
    }

    private function authorizeTab(): void
    {
        abort_unless(auth()->user()?->can('View:AttendanceAndLeaveTab.Attendance-reports') ?? false, 403);
    }
}
