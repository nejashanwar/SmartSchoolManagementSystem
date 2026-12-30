<?php

namespace App\Livewire\Hrm;

use App\Models\AuditEvent;
use App\Models\HrmEmployee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class EmployeeHistoryTab extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $employeeId = null;

    public string $statusFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function mount(): void
    {
        $this->authorizeHistory();
    }

    public function updated(string $property): void
    {
        if (in_array($property, [
            'search',
            'employeeId',
            'statusFilter',
            'dateFrom',
            'dateTo',
        ], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset([
            'search',
            'employeeId',
            'statusFilter',
            'dateFrom',
            'dateTo',
        ]);

        $this->resetPage();
    }

    public function render()
    {
        $this->authorizeHistory();

        $term = trim($this->search);

        $employees = HrmEmployee::query()
            ->when($term !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $nested) use ($term): void {
                    $nested->where('employee_number', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('middle_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%");
                });
            })
            ->orderBy('first_name')
            ->get([
                'id',
                'employee_number',
                'first_name',
                'middle_name',
                'last_name',
            ]);

        $matchingEmployeeIds = null;

        if ($term !== '') {
            $matchingEmployeeIds = $employees->pluck('id');
        }

        $history = AuditEvent::query()
            ->with('causer')
            ->where('subject_type', (new HrmEmployee)->getMorphClass())
            ->where('event', 'like', 'hrm.employee.%')
            ->when(
                $this->employeeId,
                fn (Builder $query) => $query->where('subject_id', $this->employeeId)
            )
            ->when(
                $matchingEmployeeIds !== null,
                function (Builder $query) use ($matchingEmployeeIds): void {
                    if ($matchingEmployeeIds->isEmpty()) {
                        $query->whereRaw('1 = 0');

                        return;
                    }

                    $query->whereIn('subject_id', $matchingEmployeeIds);
                }
            )
            ->when(
                $this->statusFilter !== '',
                fn (Builder $query) => $query->where('status', $this->statusFilter)
            )
            ->when(
                $this->dateFrom !== '',
                fn (Builder $query) => $query->whereDate('created_at', '>=', $this->dateFrom)
            )
            ->when(
                $this->dateTo !== '',
                fn (Builder $query) => $query->whereDate('created_at', '<=', $this->dateTo)
            )
            ->latest()
            ->paginate(15);

        $employeeIdsOnPage = $history->getCollection()
            ->pluck('subject_id')
            ->filter()
            ->unique()
            ->values();

        $employeesById = HrmEmployee::query()
            ->whereIn('id', $employeeIdsOnPage)
            ->get()
            ->keyBy('id');

        $historyRows = [];

        foreach ($history as $event) {
            $previous = $event->properties['previous'] ?? [];
            $current = $event->properties['current'] ?? [];

            $previous = is_array($previous) ? $previous : [];
            $current = is_array($current) ? $current : [];

            $fieldNames = array_unique(array_merge(
                array_keys($previous),
                array_keys($current),
            ));

            $employee = $employeesById->get($event->subject_id);

            $employeeName = $employee
                ? trim(implode(' ', array_filter([
                    $employee->first_name,
                    $employee->middle_name,
                    $employee->last_name,
                ])))
                : __('Employee record unavailable');

            $action = Str::headline(
                str_replace('hrm.employee.', '', $event->event)
            );

            if (empty($fieldNames)) {
                $historyRows[] = [
                    'date' => $event->created_at,
                    'employee' => $employeeName,
                    'employee_number' => $employee?->employee_number ?? '—',
                    'action' => $action,
                    'actor' => $event->causer?->name ?? __('System'),
                    'field' => __('Event details'),
                    'before' => '—',
                    'after' => '—',
                    'status' => $event->status ?? '—',
                ];

                continue;
            }

            foreach ($fieldNames as $field) {
                $historyRows[] = [
                    'date' => $event->created_at,
                    'employee' => $employeeName,
                    'employee_number' => $employee?->employee_number ?? '—',
                    'action' => $action,
                    'actor' => $event->causer?->name ?? __('System'),
                    'field' => Str::headline((string) $field),
                    'before' => $this->formatHistoryValue($previous[$field] ?? null),
                    'after' => $this->formatHistoryValue($current[$field] ?? null),
                    'status' => $event->status ?? '—',
                ];
            }
        }

        return view('livewire.hrm.employee-history-tab', [
            'employees' => $employees,
            'history' => $history,
            'historyRows' => $historyRows,
        ]);
    }

    private function formatHistoryValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? __('Yes') : __('No');
        }

        if (is_array($value) || is_object($value)) {
            return json_encode(
                $value,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ) ?: '—';
        }

        return (string) $value;
    }

    private function authorizeHistory(): void
    {
        abort_unless(
            auth()->user()?->can('View:EmployeeManagementTab.Employee-history') ?? false,
            403
        );

        abort_unless(
            auth()->user()?->can('ViewAny:HrmEmployeeHistory') ?? false,
            403
        );
    }
}
