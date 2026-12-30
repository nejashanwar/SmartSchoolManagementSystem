<?php

namespace App\Livewire\Hrm;

class PayrollReportsTab extends HrmReportTab
{
    protected function reportType(): string
    {
        return 'payroll';
    }
}
