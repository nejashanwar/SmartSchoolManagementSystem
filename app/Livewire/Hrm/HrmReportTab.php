<?php

namespace App\Livewire\Hrm;

use App\Models\HrmDepartment;
use App\Models\HrmEmployee;
use App\Services\HrmReportExportService;
use App\Services\HrmReportService;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

abstract class HrmReportTab extends Component
{
    public string $from = '';

    public string $to = '';

    public ?int $departmentId = null;

    public ?int $employeeId = null;

    public string $status = '';

    abstract protected function reportType(): string;

    public function updatedDepartmentId(): void
    {
        $this->employeeId = null;
    }

    public function clearFilters(): void
    {
        $this->reset(['from', 'to', 'departmentId', 'employeeId', 'status']);
    }

    protected function filters(): array
    {
        return ['from' => $this->from ?: null, 'to' => $this->to ?: null, 'department_id' => $this->departmentId, 'employee_id' => $this->employeeId, 'status' => $this->status ?: null];
    }

    public function exportExcel()
    {
        Gate::authorize($this->reportType() === 'payroll' ? 'Export:PayrollReports' : 'Export:HrmReports');
        $data = app(HrmReportService::class)->build($this->reportType(), $this->filters());

        return app(HrmReportExportService::class)->downloadExcel($data);
    }

    public function exportPdf()
    {
        Gate::authorize($this->reportType() === 'payroll' ? 'Export:PayrollReports' : 'Export:HrmReports');
        $data = app(HrmReportService::class)->build($this->reportType(), $this->filters());

        return app(HrmReportExportService::class)->downloadPdf($data);
    }

    public function render()
    {
        $data = app(HrmReportService::class)->build($this->reportType(), $this->filters());

        return view('livewire.hrm.reports-tab', [
            'report' => $data,
            'reportCharts' => $this->buildCharts($data),
            'displayRows' => array_slice($data['rows'], 0, 200),
            'departments' => HrmDepartment::where('status', 'active')->orderBy('name')->get(),
            'employees' => HrmEmployee::query()
                ->when($this->departmentId, fn ($query) => $query->where('department_id', $this->departmentId))
                ->orderBy('first_name')
                ->limit(1000)
                ->get(),
            'isPayroll' => $this->reportType() === 'payroll',
            'canExport' => auth()->user()?->can($this->reportType() === 'payroll' ? 'Export:PayrollReports' : 'Export:HrmReports') ?? false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<array{title: string, description: string, type: string, data: array{labels: list<string>, datasets: list<array<string, mixed>>}}>
     */
    private function buildCharts(array $report): array
    {
        $summary = array_column($report['summary'], 1, 0);
        $sections = $report['sections'] ?? [];

        return match ($this->reportType()) {
            'workforce' => [
                $this->sectionChart($sections[0] ?? [], __('Employees by department'), __('Employee count by department.'), 'bar', [
                    ['label' => __('Employees'), 'column' => 1, 'color' => '#2563eb'],
                ]),
                $this->sectionChart($sections[2] ?? [], __('Employee joining trend'), __('Employee join dates grouped by month.'), 'line', [
                    ['label' => __('New employees'), 'column' => 1, 'color' => '#10b981'],
                ]),
                $this->summaryChart(__('Workforce composition'), __('Teaching and non-teaching employee distribution.'), 'doughnut', [
                    __('Teaching employees') => (float) ($summary['Teaching employees'] ?? 0),
                    __('Non-teaching employees') => (float) ($summary['Non-teaching employees'] ?? 0),
                ]),
            ],
            'recruitment' => [
                $this->summaryChart(__('Recruitment activity'), __('Vacancies, applications and interview activity.'), 'bar', [
                    __('Vacancies') => (float) ($summary['Vacancies'] ?? 0),
                    __('Applications') => (float) ($summary['Applications'] ?? 0),
                    __('Interviews') => (float) ($summary['Interviews'] ?? 0),
                ]),
                $this->summaryChart(__('Application outcomes'), __('Hired, rejected and remaining application outcomes.'), 'doughnut', [
                    __('Hired') => (float) ($summary['Hired outcomes'] ?? 0),
                    __('Rejected') => (float) ($summary['Rejected applications'] ?? 0),
                    __('Other applications') => max(0, (float) ($summary['Applications'] ?? 0) - (float) ($summary['Hired outcomes'] ?? 0) - (float) ($summary['Rejected applications'] ?? 0)),
                ]),
            ],
            'attendance_leave' => [
                $this->sectionChart($sections[0] ?? [], __('Department attendance summary'), __('Present, absent and late records by department.'), 'bar', [
                    ['label' => __('Present'), 'column' => 2, 'color' => '#10b981'],
                    ['label' => __('Absent'), 'column' => 3, 'color' => '#f43f5e'],
                    ['label' => __('Late'), 'column' => 4, 'color' => '#f59e0b'],
                ]),
                $this->summaryChart(__('Attendance distribution'), __('Attendance records by status.'), 'doughnut', [
                    __('Present') => (float) ($summary['Present'] ?? 0),
                    __('Absent') => (float) ($summary['Absent'] ?? 0),
                    __('Late') => (float) ($summary['Late'] ?? 0),
                    __('Other attendance statuses') => max(0, (float) ($summary['Attendance records'] ?? 0) - (float) ($summary['Present'] ?? 0) - (float) ($summary['Absent'] ?? 0) - (float) ($summary['Late'] ?? 0)),
                ]),
            ],
            'payroll' => [
                $this->sectionChart($sections[0] ?? [], __('Department payroll cost'), __('Gross salary, deductions and net salary by department.'), 'bar', [
                    ['label' => __('Gross salary'), 'column' => 1, 'color' => '#2563eb'],
                    ['label' => __('Deductions'), 'column' => 2, 'color' => '#f59e0b'],
                    ['label' => __('Net salary'), 'column' => 3, 'color' => '#10b981'],
                ]),
                $this->summaryChart(__('Salary payment distribution'), __('Paid, partially paid and unpaid payroll employees.'), 'doughnut', [
                    __('Paid employees') => (float) ($summary['Paid employees'] ?? 0),
                    __('Partial payments') => (float) ($summary['Partial payments'] ?? 0),
                    __('Unpaid employees') => (float) ($summary['Unpaid employees'] ?? 0),
                    __('Other payment statuses') => max(0, (float) ($summary['Payroll employees'] ?? 0) - (float) ($summary['Paid employees'] ?? 0) - (float) ($summary['Partial payments'] ?? 0) - (float) ($summary['Unpaid employees'] ?? 0)),
                ]),
            ],
            'performance_training' => [
                $this->sectionChart($sections[0] ?? [], __('Training program cost and completion'), __('Participants and completions by training program.'), 'bar', [
                    ['label' => __('Participants'), 'column' => 3, 'color' => '#2563eb'],
                    ['label' => __('Completed'), 'column' => 4, 'color' => '#10b981'],
                ], 1),
                $this->summaryChart(__('Training completion distribution'), __('Completed, pending and other training registrations.'), 'doughnut', [
                    __('Completed') => (float) ($summary['Training completed'] ?? 0),
                    __('Pending') => (float) ($summary['Training pending'] ?? 0),
                    __('Other registrations') => max(0, (float) ($summary['Training registrations'] ?? 0) - (float) ($summary['Training completed'] ?? 0) - (float) ($summary['Training pending'] ?? 0)),
                ]),
            ],
        };
    }

    /**
     * @param  array{rows?: list<list<mixed>>}  $section
     * @param  list<array{label: string, column: int, color: string}>  $series
     * @return array{title: string, description: string, type: string, data: array{labels: list<string>, datasets: list<array<string, mixed>>}}
     */
    private function sectionChart(array $section, string $title, string $description, string $type, array $series, int $labelColumn = 0): array
    {
        $rows = array_slice($section['rows'] ?? [], 0, 12);
        $labels = array_map(fn (array $row): string => (string) ($row[$labelColumn] ?? ''), $rows);
        $datasets = array_map(fn (array $dataset): array => [
            'label' => $dataset['label'],
            'values' => array_map(fn (array $row): float => (float) ($row[$dataset['column']] ?? 0), $rows),
            'color' => $dataset['color'],
        ], $series);

        return $this->chart($title, $description, $type, $labels, $datasets);
    }

    /**
     * @param  array<string, int|float>  $values
     * @return array{title: string, description: string, type: string, data: array{labels: list<string>, datasets: list<array<string, mixed>>}}
     */
    private function summaryChart(string $title, string $description, string $type, array $values): array
    {
        $datasets = [[
            'label' => $title,
            'values' => array_values($values),
            'color' => '#2563eb',
        ]];

        return $this->chart($title, $description, $type, array_keys($values), $datasets);
    }

    /**
     * @param  list<string>  $labels
     * @param  list<array{label: string, values: list<float>, color: string}>  $series
     * @return array{title: string, description: string, type: string, data: array{labels: list<string>, datasets: list<array<string, mixed>>}}
     */
    private function chart(string $title, string $description, string $type, array $labels, array $series): array
    {
        $visibleIndexes = [];

        foreach ($labels as $index => $label) {
            foreach ($series as $dataset) {
                if (($dataset['values'][$index] ?? 0) > 0) {
                    $visibleIndexes[] = $index;

                    break;
                }
            }
        }

        $chartColors = ['#2563eb', '#10b981', '#f59e0b', '#f43f5e', '#8b5cf6', '#06b6d4'];
        $datasets = array_map(function (array $dataset) use ($type, $visibleIndexes, $chartColors): array {
            $values = array_values(array_intersect_key($dataset['values'], array_flip($visibleIndexes)));
            $colors = array_map(fn (int $visibleIndex): string => $chartColors[$visibleIndex % count($chartColors)], $visibleIndexes);

            return [
                'label' => $dataset['label'],
                'data' => $values,
                'backgroundColor' => $type === 'doughnut' ? $colors : $dataset['color'],
                'borderColor' => $type === 'doughnut' ? '#ffffff' : $dataset['color'],
                'borderWidth' => $type === 'doughnut' ? 3 : 0,
                'fill' => false,
                'tension' => $type === 'line' ? 0.35 : 0,
            ];
        }, $series);

        return [
            'title' => $title,
            'description' => $description,
            'type' => $type,
            'data' => [
                'labels' => array_values(array_intersect_key($labels, array_flip($visibleIndexes))),
                'datasets' => $datasets,
            ],
        ];
    }
}
