<?php

namespace App\Services;

use App\Filament\Pages\Hrm\AttendanceAndLeave;
use App\Filament\Pages\Hrm\EmployeeManagement;
use App\Filament\Pages\Hrm\RecruitmentAndContracts;
use App\Models\HrmApplication;
use App\Models\HrmContract;
use App\Models\HrmDevelopmentPlan;
use App\Models\HrmEmployee;
use App\Models\HrmEmployeeDocument;
use App\Models\HrmEmployeeSalaryAllocation;
use App\Models\HrmEmployeeTraining;
use App\Models\HrmHoliday;
use App\Models\HrmInterview;
use App\Models\HrmLeaveBalance;
use App\Models\HrmLeaveRequest;
use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollReconciliation;
use App\Models\HrmPayrollRun;
use App\Models\HrmPerformanceReview;
use App\Models\HrmStaffAttendanceRecord;
use App\Models\HrmTrainingProgram;
use App\Models\HrmVacancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

class HrmReportService
{
    private const TITLES = [
        'workforce' => 'Workforce Reports', 'recruitment' => 'Recruitment Reports',
        'attendance_leave' => 'Attendance & Leave Reports', 'payroll' => 'Payroll Reports',
        'performance_training' => 'Performance & Training Reports',
    ];

    public function build(string $type, array $filters = []): array
    {
        abort_unless(isset(self::TITLES[$type]), 404);
        Gate::authorize($type === 'payroll' ? 'View:PayrollReports' : 'View:'.match ($type) {
            'workforce' => 'HrmReportsTab.Workforce-reports', 'recruitment' => 'HrmReportsTab.Recruitment-reports',
            'attendance_leave' => 'HrmReportsTab.Attendance-leave-reports', 'performance_training' => 'HrmReportsTab.Performance-training-reports',
        });

        return match ($type) {
            'workforce' => $this->workforce($filters),
            'recruitment' => $this->recruitment($filters),
            'attendance_leave' => $this->attendanceLeave($filters),
            'payroll' => $this->payroll($filters),
            'performance_training' => $this->performanceTraining($filters),
        };
    }

    private function workforce(array $f): array
    {
        $q = HrmEmployee::query()->with(['department', 'position'])->when($f['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))->when($f['employee_id'] ?? null, fn ($q, $id) => $q->whereKey($id))->when($f['status'] ?? null, fn ($q, $s) => $q->where('employment_status', $s))->when($f['from'] ?? null, fn ($q, $date) => $q->whereDate('joined_on', '>=', $date))->when($f['to'] ?? null, fn ($q, $date) => $q->whereDate('joined_on', '<=', $date));
        $employees = $q->orderBy('first_name')->limit(5000)->get();
        $rows = $employees->map(fn ($e) => [$e->employee_number, $e->full_name, $e->department?->name, $e->position?->title, __(ucwords(str_replace('_', ' ', $e->employee_category))), __(ucwords(str_replace('_', ' ', $e->employment_status))), $e->joined_on?->format('Y-m-d')])->all();
        $summary = [['Total employees', $employees->count()], ['Active employees', $employees->where('employment_status', 'active')->count()], ['Employees on leave', $employees->where('employment_status', 'on_leave')->count()], ['Inactive/separated', max(0, $employees->count() - $employees->where('employment_status', 'active')->count() - $employees->where('employment_status', 'on_leave')->count())], ['Teaching employees', $employees->where('employee_category', 'teaching')->count()], ['Non-teaching employees', $employees->whereIn('employee_category', ['administrative', 'support_staff', 'other'])->count()]];
        $departments = $employees->groupBy(fn ($e) => $e->department?->name ?? __('Unassigned'))->map(fn ($g) => $g->count())->sortDesc()->map(fn ($count, $name) => [$name, $count])->values()->all();
        $positions = $employees->groupBy(fn ($e) => $e->position?->title ?? __('Unassigned'))->map(fn ($g) => $g->count())->sortDesc()->map(fn ($count, $name) => [$name, $count])->values()->all();
        $joins = $employees->filter(fn ($e) => $e->joined_on)->groupBy(fn ($e) => $e->joined_on->format('Y-m'))->map(fn ($g) => $g->count())->sortKeys()->map(fn ($n, $month) => [$month, $n])->values()->all();
        $sections = [['title' => __('Employees by department'), 'columns' => ['Department', 'Count'], 'rows' => $departments], ['title' => __('Employees by position'), 'columns' => ['Position', 'Count'], 'rows' => $positions], ['title' => __('Employee joining trend'), 'columns' => ['Month', 'Employees'], 'rows' => $joins]];

        return $this->payload(self::TITLES['workforce'], ['Employee number', 'Employee', 'Department', 'Position', 'Category', 'Employment status', 'Joined on'], $rows, $summary, $sections);
    }

    private function recruitment(array $f): array
    {
        $vacancies = HrmVacancy::query()->with('department')->when($f['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('opens_on', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('opens_on', '<=', $d))->limit(1500)->get();
        $apps = HrmApplication::query()->with('vacancy.department')->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('vacancy', fn ($v) => $v->where('department_id', $id)))->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('application_date', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('application_date', '<=', $d))->limit(2500)->get();
        $rows = $vacancies->map(fn ($v) => [__('Vacancy'), $v->vacancy_number, $v->title, $v->department?->name, __(str($v->status)->replace('_', ' ')->title()->toString()), $v->opens_on?->format('Y-m-d'), $v->applications()->count()])->concat($apps->map(fn ($a) => [__('Application'), $a->application_number, $a->applicant_name, $a->vacancy?->department?->name, __(str($a->status)->replace('_', ' ')->title()->toString()), $a->application_date?->format('Y-m-d'), $a->vacancy?->title]))->values()->all();
        $shortlisted = $apps->whereIn('status', ['shortlisted', 'interview', 'selected', 'hired'])->count();
        $interviews = HrmInterview::query()->with('application.vacancy.department')->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('application.vacancy', fn ($v) => $v->where('department_id', $id)))->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('starts_at', '<=', $d))->limit(1500)->get();
        $rows = collect($rows)->concat($interviews->map(fn ($i) => [__('Interview'), $i->id, $i->application?->applicant_name, $i->application?->vacancy?->department?->name, __(str($i->status)->replace('_', ' ')->title()->toString()), $i->starts_at?->format('Y-m-d'), $i->final_recommendation ? __(str($i->final_recommendation)->replace('_', ' ')->title()->toString()) : $i->location]))->values()->all();
        $summary = [['Vacancies', $vacancies->count()], ['Applications', $apps->count()], ['Shortlisted applications', $shortlisted], ['Hired outcomes', $apps->where('status', 'selected')->count()], ['Rejected applications', $apps->where('status', 'rejected')->count()], ['Interviews', $interviews->count()], ['Interview shortlist recommendations', $interviews->where('final_recommendation', 'shortlist')->count()], ['Interview rejections', $interviews->where('final_recommendation', 'reject')->count()]];

        return $this->payload(self::TITLES['recruitment'], ['Record type', 'Reference', 'Applicant / vacancy', 'Department', 'Status', 'Date', 'Details'], $rows, $summary);
    }

    private function attendanceLeave(array $f): array
    {
        $attendance = HrmStaffAttendanceRecord::query()->with('employee.department')->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('attendance_date', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('attendance_date', '<=', $d))->limit(2500)->get();
        $leaves = HrmLeaveRequest::query()->with(['employee.department', 'leaveType'])->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('starts_on', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('starts_on', '<=', $d))->limit(2500)->get();
        $rows = $attendance->map(fn ($r) => [__('Attendance'), $r->employee?->employee_number, $r->employee?->full_name, $r->employee?->department?->name, __(str($r->status)->replace('_', ' ')->title()->toString()), $r->attendance_date?->format('Y-m-d'), $r->check_in_at?->format('H:i')])->concat($leaves->map(fn ($r) => [__('Leave'), $r->employee?->employee_number, $r->employee?->full_name, $r->employee?->department?->name, __(str($r->status)->replace('_', ' ')->title()->toString()), $r->starts_on?->format('Y-m-d'), ($r->leaveType?->name ?? '').' · '.$r->number_of_days.' '.__('days')]))->values()->all();
        $summary = [['Attendance records', $attendance->count()], ['Present', $attendance->where('status', 'present')->count()], ['Absent', $attendance->where('status', 'absent')->count()], ['Late', $attendance->where('status', 'late')->count()], ['Leave requests', $leaves->count()], ['Approved leave', $leaves->where('status', 'approved')->count()], ['Rejected leave', $leaves->where('status', 'rejected')->count()], ['Pending leave', $leaves->whereIn('status', ['pending', 'submitted'])->count()], ['Leave days requested', $leaves->sum(fn ($r) => (float) $r->number_of_days)]];
        $balanceQuery = HrmLeaveBalance::query()->with(['employee.department', 'leaveType'])->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->limit(1500)->get();
        $balances = $balanceQuery->map(fn ($b) => [$b->employee?->full_name, $b->employee?->department?->name, $b->leaveType?->name, $b->period_year, $b->opening_balance, $b->earned_days, $b->used_days, $b->remaining_days])->all();
        $leaveByDepartment = $leaves->groupBy(fn ($r) => $r->employee?->department?->name ?? __('Unassigned'))->map(fn ($g) => $g->sum(fn ($r) => (float) $r->number_of_days))->map(fn ($days, $name) => [$name, $days])->values()->all();
        $attendanceByDepartment = $attendance->groupBy(fn ($r) => $r->employee?->department?->name ?? __('Unassigned'))->map(fn ($group) => [$group->count(), $group->where('status', 'present')->count(), $group->where('status', 'absent')->count(), $group->where('status', 'late')->count()])->map(fn ($counts, $name) => array_merge([$name], $counts))->values()->all();
        $sections = [['title' => __('Department attendance summary'), 'columns' => ['Department', 'Records', 'Present', 'Absent', 'Late'], 'rows' => $attendanceByDepartment], ['title' => __('Leave balances'), 'columns' => ['Employee', 'Department', 'Leave type', 'Year', 'Opening', 'Earned', 'Used', 'Remaining'], 'rows' => $balances], ['title' => __('Leave usage by department'), 'columns' => ['Department', 'Days requested'], 'rows' => $leaveByDepartment]];

        return $this->payload(self::TITLES['attendance_leave'], ['Record', 'Employee #', 'Employee', 'Department', 'Status', 'Date', 'Details'], $rows, $summary, $sections);
    }

    private function payroll(array $f): array
    {
        Gate::authorize('View:PayrollReports');
        $items = HrmPayrollItem::query()->with(['run.period', 'payments'])->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))->when($f['status'] ?? null, fn ($q, $s) => $q->where('payment_status', $s))->when($f['from'] ?? null, fn ($q, $d) => $q->whereHas('run.period', fn ($p) => $p->whereDate('ends_on', '>=', $d)))->when($f['to'] ?? null, fn ($q, $d) => $q->whereHas('run.period', fn ($p) => $p->whereDate('starts_on', '<=', $d)))->whereHas('run', fn ($q) => $q->whereNotIn('status', ['draft', 'calculated']))->limit(5000)->get();
        $rows = $items->map(function ($i) {
            $paid = (float) $i->payments->where('status', 'confirmed')->sum('amount') - (float) $i->payments->where('status', 'reversed')->sum('amount');
            $snapshot = $i->employee_snapshot ?? [];

            return [$snapshot['employee_number'] ?? $i->employee_id, $snapshot['full_name'] ?? __('Employee'), $snapshot['department'] ?? '', $i->run?->period?->name, $i->gross_salary, $i->total_deductions, $i->net_salary, max(0, $paid), __(str($i->payment_status)->replace('_', ' ')->title()->toString())];
        })->all();
        $sumGross = $items->sum(fn ($i) => (float) $i->gross_salary);
        $sumDeductions = $items->sum(fn ($i) => (float) $i->total_deductions);
        $sumNet = $items->sum(fn ($i) => (float) $i->net_salary);
        $budgetQuery = HrmEmployeeSalaryAllocation::query()->with('period')->whereIn('status', ['approved', 'posted'])->when($f['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['from'] ?? null, fn ($q, $d) => $q->whereHas('period', fn ($p) => $p->whereDate('ends_on', '>=', $d)))->when($f['to'] ?? null, fn ($q, $d) => $q->whereHas('period', fn ($p) => $p->whereDate('starts_on', '<=', $d)));
        $allocations = (clone $budgetQuery)->get();
        $reconciliations = HrmPayrollReconciliation::query()->whereIn('status', ['pending', 'discrepancy', 'unreconciled'])->count();
        $reconciliationRows = HrmPayrollReconciliation::query()->with('run.period')->when($f['from'] ?? null, fn ($q, $d) => $q->whereHas('run.period', fn ($p) => $p->whereDate('ends_on', '>=', $d)))->when($f['to'] ?? null, fn ($q, $d) => $q->whereHas('run.period', fn ($p) => $p->whereDate('starts_on', '<=', $d)))->latest()->limit(1500)->get()->map(fn ($r) => [$r->run?->run_number, $r->run?->period?->name, __(str($r->status)->replace('_', ' ')->title()->toString()), $r->approved_payroll_amount, $r->journal_amount, $r->payment_amount, $r->outstanding_amount])->all();
        $paidAmount = fn ($item) => max(0, (float) $item->payments->where('status', 'confirmed')->sum('amount') - (float) $item->payments->where('status', 'reversed')->sum('amount'));
        $paidEmployees = $items->filter(fn ($item) => $paidAmount($item) + 0.005 >= (float) $item->net_salary)->count();
        $unpaidEmployees = $items->filter(fn ($item) => $paidAmount($item) <= 0.005 && (float) $item->net_salary > 0)->count();
        $partialPayments = $items->filter(fn ($item) => $paidAmount($item) > 0.005 && $paidAmount($item) + 0.005 < (float) $item->net_salary)->count();
        $failedPayments = $items->filter(fn ($item) => $item->payments->contains('status', 'failed'))->count();
        $summary = [['Payroll employees', $items->count()], ['Gross salary', $sumGross], ['Total deductions', $sumDeductions], ['Net salary', $sumNet], ['Paid employees', $paidEmployees], ['Unpaid employees', $unpaidEmployees], ['Partial payments', $partialPayments], ['Failed payments', $failedPayments], ['Salary allocation budget', $allocations->sum(fn ($a) => (float) $a->budget_cost_amount)], ['Budget utilization percent', $allocations->sum(fn ($a) => (float) $a->budget_cost_amount) > 0 ? round($sumGross / $allocations->sum(fn ($a) => (float) $a->budget_cost_amount) * 100, 2) : 0], ['Open reconciliation items', $reconciliations]];
        $departmentCost = $items->groupBy(fn ($i) => $i->employee_snapshot['department'] ?? __('Unassigned'))->map(fn ($group) => [$group->sum(fn ($i) => (float) $i->gross_salary), $group->sum(fn ($i) => (float) $i->total_deductions), $group->sum(fn ($i) => (float) $i->net_salary)])->map(fn ($totals, $name) => array_merge([$name], $totals))->values()->all();

        return $this->payload(self::TITLES['payroll'], ['Employee #', 'Employee', 'Department', 'Payroll period', 'Gross salary', 'Deductions', 'Net salary', 'Paid amount', 'Payment status'], $rows, $summary, [['title' => __('Department payroll cost'), 'columns' => ['Department', 'Gross salary', 'Deductions', 'Net salary'], 'rows' => $departmentCost], ['title' => __('Finance reconciliation'), 'columns' => ['Run', 'Payroll period', 'Status', 'Approved payroll', 'Journal amount', 'Payment amount', 'Outstanding'], 'rows' => $reconciliationRows]]);
    }

    private function performanceTraining(array $f): array
    {
        $reviews = HrmPerformanceReview::query()->with('employee.department')->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('period_starts_on', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('period_ends_on', '<=', $d))->limit(1500)->get();
        $trainings = HrmEmployeeTraining::query()->with(['employee.department', 'trainingProgram'])->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->when($f['status'] ?? null, fn ($q, $s) => $q->where('completion_status', $s))->when($f['from'] ?? null, fn ($q, $d) => $q->whereHas('trainingProgram', fn ($p) => $p->whereDate('starts_on', '>=', $d)))->when($f['to'] ?? null, fn ($q, $d) => $q->whereHas('trainingProgram', fn ($p) => $p->whereDate('starts_on', '<=', $d)))->limit(2000)->get();
        $plans = HrmDevelopmentPlan::query()->with('employee.department')->when($f['employee_id'] ?? null, fn ($q, $id) => $q->where('employee_id', $id))->when($f['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('target_date', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('target_date', '<=', $d))->limit(1500)->get();
        $programs = HrmTrainingProgram::query()->withCount('employeeTrainings')->withCount(['employeeTrainings as completed_count' => fn ($q) => $q->where('completion_status', 'completed')])->when($f['from'] ?? null, fn ($q, $d) => $q->whereDate('starts_on', '>=', $d))->when($f['to'] ?? null, fn ($q, $d) => $q->whereDate('starts_on', '<=', $d))->limit(1000)->get();
        $rows = $reviews->map(fn ($r) => [__('Performance review'), $r->review_number, $r->employee?->full_name, $r->employee?->department?->name, __(str($r->status)->replace('_', ' ')->title()->toString()), $r->period_ends_on?->format('Y-m-d'), number_format((float) $r->percentage_score, 2).'%'])->concat($trainings->map(fn ($r) => [__('Training'), $r->trainingProgram?->code, $r->employee?->full_name, $r->employee?->department?->name, __(str($r->completion_status)->replace('_', ' ')->title()->toString()), $r->trainingProgram?->starts_on?->format('Y-m-d'), $r->assessment_result ?? '']))->concat($plans->map(fn ($r) => [__('Development plan'), $r->id, $r->employee?->full_name, $r->employee?->department?->name, __(str($r->status)->replace('_', ' ')->title()->toString()), $r->target_date?->format('Y-m-d'), $r->progress_percent.'%']))->values()->all();
        $summary = [['Performance reviews', $reviews->count()], ['Approved/acknowledged reviews', $reviews->whereIn('status', ['approved', 'acknowledged'])->count()], ['Average performance score', $reviews->count() ? round($reviews->avg(fn ($r) => (float) $r->percentage_score), 2) : 0], ['Training registrations', $trainings->count()], ['Training completed', $trainings->where('completion_status', 'completed')->count()], ['Training pending', $trainings->whereIn('completion_status', ['registered', 'attended'])->count()], ['Training program cost', $programs->sum(fn ($p) => (float) $p->budget)], ['Development plans', $plans->count()], ['Average development progress', $plans->count() ? round($plans->avg('progress_percent'), 2) : 0]];
        $trainingSummary = $programs->map(fn ($p) => [$p->code, $p->title, $p->starts_on?->format('Y-m-d'), $p->employee_trainings_count ?? $p->employeeTrainings()->count(), $p->completed_count, $p->budget, $p->currency])->all();

        return $this->payload(self::TITLES['performance_training'], ['Record', 'Reference', 'Employee', 'Department', 'Status', 'Date', 'Result / progress'], $rows, $summary, [['title' => __('Training program cost and completion'), 'columns' => ['Code', 'Training program', 'Start date', 'Participants', 'Completed', 'Budget', 'Currency'], 'rows' => $trainingSummary]]);
    }

    private function payload(string $title, array $columns, array $rows, array $summary, array $sections = []): array
    {
        return compact('title', 'columns', 'rows', 'summary', 'sections') + ['generated_at' => now()->format('Y-m-d H:i:s'), 'row_limit' => 5000];
    }

    public function dashboard(array $filters = []): array
    {
        Gate::authorize('ViewAny:HrmDashboard');
        $employees = HrmEmployee::query()->with(['department', 'position'])->when($filters['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))->when($filters['status'] ?? null, fn ($q, $s) => $q->where('employment_status', $s))->when($filters['category'] ?? null, fn ($q, $c) => $q->where('employee_category', $c))->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('joined_on', '>=', $d))->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('joined_on', '<=', $d));
        $filtered = $employees->limit(5000)->get();
        $active = $filtered->where('employment_status', 'active')->count();
        $total = $filtered->count();
        $pendingLeaves = HrmLeaveRequest::query()->whereIn('status', ['submitted', 'pending'])->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->count();
        $expiring = HrmContract::query()->where('status', 'active')->whereBetween('ends_on', [today(), today()->addDays(45)])->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->count();
        $applications = HrmApplication::query()->whereIn('status', ['submitted', 'under_review', 'shortlisted', 'interview'])->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('vacancy', fn ($v) => $v->where('department_id', $id)))->count();
        $todayAttendance = HrmStaffAttendanceRecord::query()->whereDate('attendance_date', today())->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all();
        $payrollVisible = auth()->user()?->can('View:PayrollReports') ?? false;
        $lastRun = $payrollVisible ? HrmPayrollRun::query()->with('period')->whereNotIn('status', ['draft'])->when($filters['payroll_period_id'] ?? null, fn ($q, $id) => $q->where('payroll_period_id', $id))->latest()->first() : null;
        $payrollItems = $payrollVisible && $lastRun ? $lastRun->items()->when($filters['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))->get(['gross_salary', 'total_deductions', 'net_salary', 'payment_status']) : collect();
        $payrollTotals = ['gross' => $payrollItems->sum(fn ($i) => (float) $i->gross_salary), 'deductions' => $payrollItems->sum(fn ($i) => (float) $i->total_deductions), 'net' => $payrollItems->sum(fn ($i) => (float) $i->net_salary)];
        $payments = $payrollItems->groupBy('payment_status')->map(fn ($group) => $group->count())->all();
        $alerts = collect();
        if ($pendingLeaves) {
            $alerts->push(['label' => __('Leave requests awaiting review'), 'count' => $pendingLeaves, 'href' => AttendanceAndLeave::getUrl().'?tab=leave-requests']);
        }
        if ($expiring) {
            $alerts->push(['label' => __('Contracts expiring within 45 days'), 'count' => $expiring, 'href' => RecruitmentAndContracts::getUrl().'?tab=employment-contracts']);
        }
        $expiredDocs = HrmEmployeeDocument::query()->whereNotNull('expiry_date')->whereBetween('expiry_date', [today(), today()->addDays(30)])->where('verification_status', 'verified')->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->count();
        if ($expiredDocs) {
            $alerts->push(['label' => __('Employee documents expiring within 30 days'), 'count' => $expiredDocs, 'href' => EmployeeManagement::getUrl().'?tab=employee-documents']);
        }
        $upcoming = [];
        foreach (HrmContract::with('employee')->where('status', 'active')->whereBetween('ends_on', [today(), today()->addDays(60)])->when($filters['department_id'] ?? null, fn ($q, $id) => $q->whereHas('employee', fn ($e) => $e->where('department_id', $id)))->orderBy('ends_on')->limit(15)->get() as $c) {
            $upcoming[] = ['date' => $c->ends_on?->format('Y-m-d'), 'type' => __('Contract expiry'), 'title' => ($c->employee?->full_name ?? '').' · '.$c->contract_number];
        }
        foreach (HrmTrainingProgram::whereIn('status', ['open', 'planned'])->whereBetween('starts_on', [today(), today()->addDays(60)])->orderBy('starts_on')->limit(15)->get() as $t) {
            $upcoming[] = ['date' => $t->starts_on?->format('Y-m-d'), 'type' => __('Training'), 'title' => $t->title];
        }
        foreach (HrmHoliday::where('is_active', true)->whereBetween('holiday_date', [today(), today()->addDays(60)])->orderBy('holiday_date')->limit(15)->get() as $h) {
            $upcoming[] = ['date' => $h->holiday_date?->format('Y-m-d'), 'type' => __('Holiday'), 'title' => $h->name];
        }
        foreach (HrmEmployee::query()->whereIn('employment_status', ['active', 'on_leave'])->whereNotNull('date_of_birth')->when($filters['department_id'] ?? null, fn ($q, $id) => $q->where('department_id', $id))->limit(5000)->get(['first_name', 'middle_name', 'last_name', 'date_of_birth']) as $employee) {
            $birthday = $employee->date_of_birth->setYear(today()->year);
            if ($birthday->lt(today())) {
                $birthday = $birthday->addYear();
            }if ($birthday->lte(today()->addDays(60))) {
                $upcoming[] = ['date' => $birthday->format('Y-m-d'), 'type' => __('Employee birthday'), 'title' => $employee->full_name];
            }
        }
        foreach ($filtered->filter(fn ($e) => $e->joined_on)->values() as $employee) {
            $anniversary = $employee->joined_on->setYear(today()->year);
            if ($anniversary->lt(today())) {
                $anniversary = $anniversary->addYear();
            }if ($anniversary->lte(today()->addDays(60))) {
                $upcoming[] = ['date' => $anniversary->format('Y-m-d'), 'type' => __('Work anniversary'), 'title' => $employee->full_name];
            }
        }
        usort($upcoming, fn ($a, $b) => strcmp($a['date'] ?? '', $b['date'] ?? ''));
        $byDepartment = $filtered->groupBy(fn ($e) => $e->department?->name ?? __('Unassigned'))->map(fn ($group) => $group->count())->map(fn ($count, $name) => [$name, $count])->values()->all();
        $byPosition = $filtered->groupBy(fn ($e) => $e->position?->title ?? __('Unassigned'))->map(fn ($group) => $group->count())->map(fn ($count, $name) => [$name, $count])->values()->all();
        $inactive = max(0, $total - $active - $filtered->where('employment_status', 'on_leave')->count());

        return ['metrics' => [['label' => __('Total employees'), 'value' => $total], ['label' => __('Active employees'), 'value' => $active], ['label' => __('Inactive employees'), 'value' => $inactive], ['label' => __('Teaching employees'), 'value' => $filtered->where('employee_category', 'teaching')->count()], ['label' => __('Non-teaching employees'), 'value' => $filtered->whereIn('employee_category', ['administrative', 'support_staff', 'other'])->count()], ['label' => __('Employees on leave'), 'value' => $filtered->where('employment_status', 'on_leave')->count()], ['label' => __('Pending leave requests'), 'value' => $pendingLeaves], ['label' => __('Contracts expiring'), 'value' => $expiring], ['label' => __('Recruitment applications'), 'value' => $applications]], 'departments' => $byDepartment, 'positions' => $byPosition, 'attendance' => $todayAttendance, 'charts' => ($filters['include_charts'] ?? false) ? $this->dashboardCharts($filtered, $filters, $payrollVisible) : [], 'last_run' => $lastRun, 'payroll_totals' => $payrollTotals, 'payments' => $payments, 'payroll_visible' => $payrollVisible, 'alerts' => $alerts->all(), 'upcoming' => array_slice($upcoming, 0, 20)];
    }

    /**
     * Build real database-backed chart data for the HR dashboard overview.
     */
    private function dashboardCharts($employees, array $filters, bool $payrollVisible): array
    {
        $departmentRows = $employees
            ->groupBy(fn ($employee) => $employee->department?->name ?? __('Unassigned'))
            ->map(fn ($group) => $group->count());

        $categoryNames = [
            'teaching' => __('Teaching'),
            'administrative' => __('Administrative'),
            'support_staff' => __('Support staff'),
            'other' => __('Other'),
        ];

        $categoryRows = $employees
            ->groupBy(fn ($employee) => $employee->employee_category ?: 'other')
            ->map(fn ($group) => $group->count());

        $departmentChart = [
            'labels' => $departmentRows->keys()->values()->all(),
            'datasets' => [[
                'label' => __('Employees'),
                'data' => $departmentRows->values()->map(fn ($value) => (int) $value)->all(),
                'backgroundColor' => '#172b4d',
                'borderColor' => '#172b4d',
                'borderRadius' => 7,
                'maxBarThickness' => 36,
            ]],
        ];

        if ($departmentRows->isEmpty()) {
            $departmentChart = [];
        }

        $categoryChart = [
            'labels' => $categoryRows->keys()
                ->map(fn ($key) => $categoryNames[$key] ?? __(str($key)->replace('_', ' ')->title()->toString()))
                ->values()->all(),
            'datasets' => [[
                'label' => __('Employees'),
                'data' => $categoryRows->values()->map(fn ($value) => (int) $value)->all(),
                'backgroundColor' => ['#172b4d', '#d5a83b', '#0f766e', '#94a3b8'],
                'borderColor' => '#ffffff',
                'borderWidth' => 3,
                'hoverOffset' => 8,
            ]],
        ];

        if ($categoryRows->isEmpty()) {
            $categoryChart = [];
        }

        // Use the selected date range, or the most recent 12 calendar months.
        $start = ! empty($filters['from'])
            ? CarbonImmutable::parse($filters['from'])->startOfMonth()
            : CarbonImmutable::now()->startOfMonth()->subMonths(11);

        $end = ! empty($filters['to'])
            ? CarbonImmutable::parse($filters['to'])->endOfMonth()
            : CarbonImmutable::now()->endOfMonth();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->startOfMonth(), $start->endOfMonth()];
        }

        $months = [];
        for ($month = $start->startOfMonth(); $month->lessThanOrEqualTo($end); $month = $month->addMonth()) {
            $months[$month->format('Y-m')] = $month->format('M Y');
        }

        $attendanceStatuses = [
            'present' => __('Present'),
            'absent' => __('Absent'),
            'late' => __('Late'),
            'half_day' => __('Half day'),
            'excused' => __('Excused'),
            'on_leave' => __('On leave'),
        ];

        $attendanceRows = HrmStaffAttendanceRecord::query()
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->whereHas('session', fn ($query) => $query->where('status', 'approved'))
            ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->whereHas('employee', fn ($employee) => $employee->where('department_id', $id))
            )
            ->selectRaw("DATE_FORMAT(attendance_date, '%Y-%m') as month_key, status, COUNT(*) as total")
            ->groupBy('month_key', 'status')
            ->get();

        $attendanceDatasets = [];
        $attendanceColors = [
            'present' => '#0f766e',
            'absent' => '#dc2626',
            'late' => '#d97706',
            'half_day' => '#64748b',
            'excused' => '#3b82f6',
            'on_leave' => '#8b5cf6',
        ];

        foreach ($attendanceStatuses as $status => $label) {
            $attendanceDatasets[] = [
                'label' => $label,
                'data' => collect($months)->keys()->map(function ($monthKey) use ($attendanceRows, $status) {
                    return (int) $attendanceRows
                        ->where('month_key', $monthKey)
                        ->where('status', $status)
                        ->sum('total');
                })->all(),
                'borderColor' => $attendanceColors[$status],
                'backgroundColor' => $attendanceColors[$status],
                'tension' => 0.35,
                'borderWidth' => 2.5,
                'pointRadius' => 3,
                'pointHoverRadius' => 5,
                'fill' => false,
            ];
        }

        $attendanceChart = [
            'labels' => array_values($months),
            'datasets' => $attendanceDatasets,
        ];

        if ($attendanceRows->isEmpty()) {
            $attendanceChart = [];
        }

        // Payroll cost is visible only to users authorized to view payroll reports.
        $payrollChart = ['labels' => [], 'datasets' => []];

        if ($payrollVisible) {
            $payrollRuns = HrmPayrollRun::query()
                ->with('period')
                ->whereIn('status', ['approved', 'awaiting_finance_posting', 'posted'])
                ->whereHas('period', fn ($query) => $query->whereDate('starts_on', '<=', $end->toDateString())
                    ->whereDate('ends_on', '>=', $start->toDateString())
                )
                ->when($filters['department_id'] ?? null, fn ($query, $id) => $query->whereHas('items', fn ($item) => $item->where('department_id', $id))
                )
                ->get();

            $monthlyPayroll = [];

            foreach ($payrollRuns as $run) {
                if (! $run->period?->starts_on) {
                    continue;
                }

                $monthKey = $run->period->starts_on->format('Y-m');

                if (! array_key_exists($monthKey, $months)) {
                    continue;
                }

                $cost = ! empty($filters['department_id'])
                    ? (float) $run->items()->where('department_id', $filters['department_id'])->sum('employer_cost')
                    : (float) $run->employer_cost_total;

                $monthlyPayroll[$monthKey] = ($monthlyPayroll[$monthKey] ?? 0) + $cost;
            }

            $payrollChart = [
                'labels' => array_values($months),
                'datasets' => [[
                    'label' => __('Employer payroll cost (ETB)'),
                    'data' => collect(array_keys($months))
                        ->map(fn ($key) => round($monthlyPayroll[$key] ?? 0, 2))
                        ->all(),
                    'borderColor' => '#172b4d',
                    'backgroundColor' => 'rgba(23, 43, 77, 0.12)',
                    'tension' => 0.35,
                    'borderWidth' => 3,
                    'pointRadius' => 4,
                    'pointHoverRadius' => 6,
                    'fill' => true,
                ]],
            ];

            if ($payrollRuns->isEmpty()) {
                $payrollChart = [];
            }
        }

        return [
            'departments' => $departmentChart,
            'categories' => $categoryChart,
            'attendance' => $attendanceChart,
            'payroll' => $payrollChart,
        ];
    }
}
