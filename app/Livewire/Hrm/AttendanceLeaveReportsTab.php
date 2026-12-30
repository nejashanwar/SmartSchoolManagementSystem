<?php

namespace App\Livewire\Hrm;

class AttendanceLeaveReportsTab extends HrmReportTab
{
    protected function reportType(): string
    {
        return 'attendance_leave';
    }
}
