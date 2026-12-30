<?php

namespace App\Filament\Pages\Hrm;

use App\Livewire\Hrm\AttendanceReportsTab;
use App\Livewire\Hrm\LeaveBalancesTab;
use App\Livewire\Hrm\LeaveRequestsTab;
use App\Livewire\Hrm\LeaveTypesTab;
use App\Livewire\Hrm\StaffAttendanceTab;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

class AttendanceAndLeave extends HrmTabbedPage
{
    protected static ?string $slug = 'hrm/attendance-leave';

    protected static ?string $navigationLabel = 'Attendance & Leave';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 4;

    protected static function pagePermission(): string
    {
        return 'ViewAny:AttendanceAndLeave';
    }

    protected static function tabDefinitions(): array
    {
        return [
            'staff-attendance' => static::tab('Staff Attendance', 'Employee check-in, check-out and attendance review.'),
            'attendance-reports' => static::tab('Attendance Reports', 'Daily, monthly and department attendance summaries.'),
            'leave-requests' => static::tab('Leave Requests', 'Employee leave requests and approvals.'),
            'leave-types' => static::tab('Leave Types', 'Configurable school leave types and rules.'),
            'leave-balances' => static::tab('Leave Balances', 'Earned, used, pending and remaining leave.'),
        ];
    }

    public function activeTabComponent(): ?string
    {
        return match ($this->activeTab) {
            'staff-attendance' => StaffAttendanceTab::class,
            'attendance-reports' => AttendanceReportsTab::class,
            'leave-requests' => LeaveRequestsTab::class,
            'leave-types' => LeaveTypesTab::class,
            'leave-balances' => LeaveBalancesTab::class,
            default => null,
        };
    }
}
