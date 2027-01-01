<?php

namespace App\Livewire\Hrm;

use App\Models\HrmPayrollPeriod;
use App\Models\HrmPayrollRun;
use App\Models\HrmPayrollAdjustment;
use App\Models\HrmPayrollPayment;
use App\Models\HrmPayrollReconciliation;
use App\Models\HrmPayrollItem;
use App\Models\HrmEmployee;
use App\Models\HrmDepartment;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\TableComponent;
use Illuminate\Database\Eloquent\Builder;

use Filament\Forms\Components\Textarea;
class PayrollWorkspaceTable extends TableComponent
{
    public string $type = 'periods';

    protected function getTableQuery(): Builder
    {
        return match ($this->type) {
            'dashboard' => HrmPayrollRun::query()
                ->with(['period', 'journalEntry'])
                ->withCount('items')
                ->orderByDesc('id')
                ->limit(10),

            'periods' => HrmPayrollPeriod::query()
                ->with('budget')
                ->orderByDesc('starts_on'),

            'processing', 'approvals' => HrmPayrollRun::query()
                ->with(['period', 'journalEntry'])
                ->withCount('items')
                ->orderByDesc('id'),

            'adjustments' => HrmPayrollAdjustment::query()
                ->with([
                    'payrollRun.period',
                    'payrollItem',
                    'applyToPeriod',
                ])
                ->orderByDesc('id'),

            'payments' => HrmPayrollPayment::query()
                ->with(['payrollItem.run.period'])
                ->orderByDesc('id'),

            'reconciliation' => HrmPayrollReconciliation::query()
                ->with(['payrollRun.period', 'journalEntry'])
                ->orderByDesc('id'),

            'payslips' => HrmPayrollItem::query()
                ->with(['run.period'])
                ->orderByDesc('id'),

            default => HrmPayrollPeriod::query()->whereRaw('1 = 0'),
        };
    }

    protected function getColumns(): array
    {
        return match ($this->type) {
            'dashboard' => [
                TextColumn::make('run_number')
                    ->label('Payroll Run')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('period.name')
                    ->label('Payroll Period')
                    ->searchable(),

                TextColumn::make('employee_count')
                    ->label('Employees')
                    ->numeric(),

                TextColumn::make('gross_total')
                    ->label('Gross Total')
                    ->money('ETB'),

                TextColumn::make('net_total')
                    ->label('Net Total')
                    ->money('ETB'),

                TextColumn::make('status')
                    ->badge(),
            ],

            'periods' => [
                TextColumn::make('code')
                    ->label('Period Code')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Period Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('starts_on')
                    ->label('Start Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('ends_on')
                    ->label('End Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('budget.status')
                    ->label('Budget Status')
                    ->badge(),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
            ],

            'processing' => [
                TextColumn::make('run_number')
                    ->label('Payroll Run')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('period.name')
                    ->label('Payroll Period')
                    ->searchable(),

                TextColumn::make('employee_count')
                    ->label('Employees')
                    ->numeric(),

                TextColumn::make('gross_total')
                    ->label('Gross Total')
                    ->money('ETB'),

                TextColumn::make('deduction_total')
                    ->label('Deductions')
                    ->money('ETB'),

                TextColumn::make('net_total')
                    ->label('Net Total')
                    ->money('ETB'),

                TextColumn::make('status')
                    ->badge(),

                TextColumn::make('journalEntry.status')
                    ->label('Finance Journal')
                    ->badge(),
            ],

            'approvals' => [
                TextColumn::make('run_number')
                    ->label('Payroll Run')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('period.name')
                    ->label('Payroll Period'),

                TextColumn::make('net_total')
                    ->label('Net Total')
                    ->money('ETB'),

                TextColumn::make('status')
                    ->badge(),
            ],

            'adjustments' => [
                TextColumn::make('adjustment_type')
                    ->label('Adjustment Type')
                    ->badge(),

                TextColumn::make('amount')
                    ->money('ETB'),

                TextColumn::make('payrollRun.run_number')
                    ->label('Payroll Run')
                    ->searchable(),

                TextColumn::make('applyToPeriod.name')
                    ->label('Apply To Period'),

                TextColumn::make('reason')
                    ->wrap(),

                TextColumn::make('status')
                    ->badge(),
            ],

            'payments' => [
                TextColumn::make('reference_number')
                    ->label('Payment Reference')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('payrollItem.employee_snapshot')
                    ->label('Employee')
                    ->state(fn ($record) => data_get(
                        $record->payrollItem?->employee_snapshot,
                        'full_name'
                    ))
                    ->searchable(),

                TextColumn::make('payment_date')
                    ->date()
                    ->sortable(),

                TextColumn::make('payment_method')
                    ->badge(),

                TextColumn::make('amount')
                    ->money('ETB'),

                TextColumn::make('status')
                    ->badge(),
            ],

            'reconciliation' => [
                TextColumn::make('payrollRun.run_number')
                    ->label('Payroll Run')
                    ->searchable(),

                TextColumn::make('approved_payroll_amount')
                    ->label('Approved Payroll')
                    ->money('ETB'),

                TextColumn::make('journal_amount')
                    ->label('Journal Amount')
                    ->money('ETB'),

                TextColumn::make('payment_amount')
                    ->label('Payment Amount')
                    ->money('ETB'),

                TextColumn::make('outstanding_amount')
                    ->label('Outstanding')
                    ->money('ETB'),

                TextColumn::make('status')
                    ->badge(),
            ],

            'payslips' => [
                TextColumn::make('employee_snapshot')
                    ->label('Employee')
                    ->state(fn ($record) => data_get(
                        $record->employee_snapshot,
                        'full_name'
                    ))
                    ->searchable(),

                TextColumn::make('run.run_number')
                    ->label('Payroll Run')
                    ->searchable(),

                TextColumn::make('run.period.name')
                    ->label('Payroll Period'),

                TextColumn::make('net_salary')
                    ->label('Net Salary')
                    ->money('ETB'),

                TextColumn::make('payment_status')
                    ->label('Payment Status')
                    ->badge(),
            ],

            default => [],
        };
    }
protected function getRecordActions(): array
{
    return match ($this->type) {
        'processing' => [
            Action::make('createFinanceJournal')
                ->label('Create Finance Journal')
                ->icon('heroicon-o-document-plus')
                ->color('success')
                ->visible(fn ($record) => $record->status === 'approved')
                ->action(fn ($record) => $this->dispatch(
                    'payroll-table-action',
                    action: 'create_finance_journal',
                    recordId: $record->id,
                )),

            Action::make('synchronizeFinance')
                ->label('Synchronize Finance Status')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn ($record) => $record->status === 'awaiting_finance_posting')
                ->action(fn ($record) => $this->dispatch(
                    'payroll-table-action',
                    action: 'synchronize_finance',
                    recordId: $record->id,
                )),
        ],

        'approvals' => [
            Action::make('selectRun')
                ->label('Select Payroll Run')
                ->icon('heroicon-o-check-circle')
                ->action(fn ($record) => $this->dispatch(
                    'payroll-table-action',
                    action: 'select_run',
                    recordId: $record->id,
                )),
        ],

        'adjustments' => [
            Action::make('advanceAdjustment')
                ->label(fn ($record) => match ($record->status) {
                    'submitted' => 'Send to HR Review',
                    'hr_review' => 'Send to Finance Review',
                    'finance_review' => 'Approve Adjustment',
                    default => 'Advance Adjustment',
                })
                ->icon('heroicon-o-arrow-right-circle')
                ->color('success')
                ->visible(fn ($record) => in_array(
                    $record->status,
                    ['submitted', 'hr_review', 'finance_review'],
                    true
                ))
                ->action(fn ($record) => $this->dispatch(
                    'payroll-table-action',
                    action: 'advance_adjustment',
                    recordId: $record->id,
                )),
        ],

        'payments' => [
            Action::make('confirmPayment')
                ->label('Confirm Payment')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn ($record) => in_array(
                    $record->status,
                    ['pending', 'processing'],
                    true
                ))
                ->action(fn ($record) => $this->dispatch(
                    'payroll-table-action',
                    action: 'confirm_payment',
                    recordId: $record->id,
                )),

            Action::make('failPayment')
                ->label('Fail Payment')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn ($record) => in_array(
                    $record->status,
                    ['pending', 'processing'],
                    true
                ))
                ->schema([
                    Textarea::make('failureReason')
                        ->label('Failure Reason')
                                                ->placeholder('Sababa payment failure asitti barreessi...')
                                                ->helperText("Sababa kaffaltiin kun fashalaa'e ifatti ibsi.")
                        ->required()
                                                ->validationMessages(['required' => 'Sababa payment failure galchuun dirqama.'])
                        ->maxLength(1000),
                ])
                ->action(fn ($record, array $data) => $this->dispatch(
                    'payroll-table-action',
                    action: 'fail_payment',
                    recordId: $record->id,
                    reason: $data['failureReason'],
                )),

            Action::make('selectPayment')
                ->label('Select Payment')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn ($record) => in_array(
                    $record->status,
                    ['pending', 'processing'],
                    true
                ))
                ->action(fn ($record) => $this->dispatch(
                    'payroll-table-action',
                    action: 'select_payment',
                    recordId: $record->id,
                )),
        ],

        'reconciliation' => [
            Action::make('resolveReconciliation')
                ->label('Resolve Reconciliation')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->visible(fn ($record) => $record->status === 'mismatch')
                ->schema([
                    Textarea::make('resolutionReason')
                        ->label('Resolution Reason')
                                                ->placeholder('Ibsa furmaata reconciliation asitti barreessi...')
                                                ->helperText('Rakkoo reconciliation akkamitti akka furte ibsi.')
                        ->required()
                                                ->validationMessages(['required' => 'Sababa resolution galchuun dirqama.'])
                        ->maxLength(1000),
                ])
                ->action(fn ($record, array $data) => $this->dispatch(
                    'payroll-table-action',
                    action: 'resolve_reconciliation',
                    recordId: $record->id,
                    reason: $data['resolutionReason'],
                )),
        ],

        'payslips' => [
            Action::make('viewPayslip')
                ->label('View Payslip')
                ->icon('heroicon-o-eye')
                ->action(fn ($record) => $this->dispatch(
                    'payroll-table-action',
                    action: 'view_payslip',
                    recordId: $record->id,
                )),
        ],

        default => [],
    };
}

    protected function getFilters(): array
    {
        $periodOptions = HrmPayrollPeriod::query()
            ->orderByDesc('starts_on')
            ->pluck('name', 'id')
            ->all();
    
        $employeeOptions = HrmEmployee::query()
            ->orderBy('first_name')
            ->get()
            ->mapWithKeys(fn ($employee) => [
                $employee->id => $employee->employee_number . ' - ' . $employee->full_name,
            ])
            ->all();
    
        $departmentOptions = HrmDepartment::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    
        $relationFilter = function (
            string $name,
            string $label,
            array $options,
            string $relationPath
        ): SelectFilter {
            return SelectFilter::make($name)
                ->label($label)
                ->options($options)
                ->searchable()
                ->query(function (Builder $query, array $data) use ($relationPath): Builder {
                    $value = $data['value'] ?? null;
    
                    if (blank($value)) {
                        return $query;
                    }
    
                    return $query->whereHas(
                        $relationPath,
                        fn (Builder $relatedQuery) => $relatedQuery->whereKey($value)
                    );
                });
        };
    
        $periodFilter = fn (string $relationPath) => $relationFilter(
            'payroll_period_id',
            'Payroll Period',
            $periodOptions,
            $relationPath
        );
    
        $employeeFilter = fn (string $relationPath) => $relationFilter(
            'employee_id',
            'Employee',
            $employeeOptions,
            $relationPath
        );
    
        $departmentFilter = fn (string $relationPath) => $relationFilter(
            'department_id',
            'Department',
            $departmentOptions,
            $relationPath
        );
    
        return match ($this->type) {
            'periods' => [
                SelectFilter::make('status')
                    ->label('Period Status')
                    ->options([
                        'draft' => 'Draft',
                        'active' => 'Active',
                        'closed' => 'Closed',
                    ]),
            ],
    
            'dashboard', 'processing', 'approvals' => [
                $periodFilter('period'),
                $employeeFilter('items.employee'),
                $departmentFilter('items.department'),
    
                SelectFilter::make('status')
                    ->label('Payroll Run Status')
                    ->options([
                        'calculated' => 'Calculated',
                        'hr_review' => 'HR Review',
                        'finance_verification' => 'Finance Verification',
                        'management_approval' => 'Management Approval',
                        'approved' => 'Approved',
                        'awaiting_finance_posting' => 'Awaiting Finance Posting',
                        'posted' => 'Posted',
                        'closed' => 'Closed',
                        'rejected' => 'Rejected',
                    ]),
            ],
    
            'adjustments' => [
                $periodFilter('applyToPeriod'),
                $employeeFilter('employee'),
                $departmentFilter('employee.department'),
    
                SelectFilter::make('status')
                    ->label('Adjustment Status')
                    ->options([
                        'submitted' => 'Submitted',
                        'hr_review' => 'HR Review',
                        'finance_review' => 'Finance Review',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),
    
                SelectFilter::make('adjustment_type')
                    ->label('Adjustment Type')
                    ->options([
                        'earning' => 'Earning',
                        'arrears' => 'Arrears',
                        'deduction' => 'Deduction',
                        'recovery' => 'Recovery',
                        'correction' => 'Correction',
                        'reversal' => 'Reversal',
                    ]),
            ],
    
            'payments' => [
                $periodFilter('payrollItem.run.period'),
                $employeeFilter('payrollItem.employee'),
                $departmentFilter('payrollItem.department'),
    
                SelectFilter::make('status')
                    ->label('Payment Status')
                    ->options([
                        'pending' => 'Pending',
                        'processing' => 'Processing',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                        'cancelled' => 'Cancelled',
                    ]),
    
                SelectFilter::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'bank_transfer' => 'Bank Transfer',
                        'mobile_money' => 'Mobile Money',
                        'cash' => 'Cash',
                        'other' => 'Other',
                    ]),
            ],
    
            'reconciliation' => [
                $periodFilter('payrollRun.period'),
                $employeeFilter('payrollRun.items.employee'),
                $departmentFilter('payrollRun.items.department'),
    
                SelectFilter::make('status')
                    ->label('Reconciliation Status')
                    ->options([
                        'pending' => 'Pending',
                        'partially_matched' => 'Partially Matched',
                        'matched' => 'Matched',
                        'mismatch' => 'Mismatch',
                        'resolved' => 'Resolved',
                    ]),
            ],
    
            'payslips' => [
                $periodFilter('run.period'),
                $employeeFilter('employee'),
                $departmentFilter('department'),
    
                SelectFilter::make('payment_status')
                    ->label('Payslip Payment Status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partially_paid' => 'Partially Paid',
                        'paid' => 'Paid',
                    ]),
            ],
    
            default => [],
        };
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns($this->getColumns())
            ->recordActions($this->getRecordActions())
            ->filters($this->getFilters())
            ->filtersTriggerAction(
                fn (Action $action) => $action->label('Filter Payroll Records')
            )
            ->defaultSort('id', 'desc')
            ->paginated([10, 25, 50]);
    }
}
