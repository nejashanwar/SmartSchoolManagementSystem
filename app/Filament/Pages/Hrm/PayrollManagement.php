<?php

namespace App\Filament\Pages\Hrm;

use App\Models\HrmPayrollPeriod;
use App\Models\HrmPayrollRun;
use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollAdjustment;
use App\Models\HrmPayrollPayment;
use App\Models\HrmPayrollReconciliation;
use App\Models\FiscalYear;
use App\Services\HrmPayrollService;
use App\Services\HrmPayrollAdjustmentService;
use App\Services\HrmPayrollPaymentService;
use App\Services\HrmPayrollReconciliationService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Livewire;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use App\Livewire\Hrm\PayrollWorkspaceTable;
use App\Livewire\Hrm\PayrollDashboardStats;

use Livewire\Attributes\On;
class PayrollManagement extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Payroll Operations Workspace';

    protected static ?string $title = 'Payroll Management';

    protected static ?string $slug = 'payroll-operations';

    protected static string|\UnitEnum|null $navigationGroup = 'Human Resource Management';

    protected static ?int $navigationSort = 1;

  

    protected static bool $shouldRegisterNavigation = false;

    public string $activeTab = 'dashboard';

    public bool $lastPayrollOperationSucceeded = false;

    public string $periodName = '';
    public ?int $fiscalYearId = null;
    public string $periodStartsOn = '';
    public string $periodEndsOn = '';
    public string $paymentDueOn = '';
    public string $prorationPolicy = 'none';
    public ?string $fixedProrationDivisor = null;

    public ?int $selectedPeriodId = null;
    public ?int $selectedRunId = null;
    public ?int $selectedItemId = null;
    public ?int $selectedAdjustmentId = null;
    public ?int $selectedPaymentId = null;
    public ?int $selectedReconciliationId = null;

    public string $approvalNotes = '';
    public string $adjustmentType = 'earning';
    public string $adjustmentAmount = '';
    public string $adjustmentReason = '';
    public ?int $adjustmentTargetPeriodId = null;

    public string $paymentAmount = '';
    public string $paymentMethod = 'bank_transfer';
    public string $paymentDate = '';
    public string $providerReference = '';
    public string $paymentNotes = '';
    public string $failureReason = '';

    public string $reconciliationReason = '';
    public string $resolutionReason = '';

    public function mount(): void
    {
        $this->paymentDate = now()->toDateString();
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        return collect([
            'ViewAny:HrmPayrollPeriod',
            'ViewAny:HrmPayrollRun',
            'ViewAny:HrmPayrollPayment',
            'ViewAny:HrmPayrollAdjustment',
            'ViewAny:HrmPayrollReconciliation',
            'ViewAny:HrmPayrollBudget',
        ])->contains(fn (string $permission) => $user->can($permission));
    }

    public function selectTab(string $tab): void
    {
        $allowed = [
            'dashboard',
            'periods',
            'processing',
            'approvals',
            'adjustments',
            'payments',
            'reconciliation',
            'payslips',
        ];

        if (in_array($tab, $allowed, true)) {
            $this->activeTab = $tab;
        }
    }

    protected function notifySuccess(string $message): void
    {
        $this->lastPayrollOperationSucceeded = true;

        Notification::make()->title($message)->success()->send();
    }

    protected function notifyFailure(Throwable $exception): void
    {
        $this->lastPayrollOperationSucceeded = false;

        report($exception);

        Notification::make()
            ->title('Payroll operation failed')
            ->body($exception instanceof ValidationException
                ? collect($exception->errors())->flatten()->first()
                : $exception->getMessage())
            ->danger()
            ->persistent()
            ->send();
    }

    public function getPeriods()
    {
        return HrmPayrollPeriod::query()
            ->with('budget')
            ->orderByDesc('starts_on')
            ->limit(100)
            ->get();
    }

    public function getRuns()
    {
        return HrmPayrollRun::query()
            ->with(['period', 'journalEntry'])
            ->withCount('items')
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    public function getItems()
    {
        return HrmPayrollItem::query()
            ->with(['run.period', 'payments'])
            ->orderByDesc('id')
            ->limit(300)
            ->get();
    }

    public function getAdjustments()
    {
        return HrmPayrollAdjustment::query()
            ->with(['payrollRun.period', 'payrollItem', 'applyToPeriod'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    public function getPayments()
    {
        return HrmPayrollPayment::query()
            ->with(['payrollItem.run.period'])
            ->orderByDesc('id')
            ->limit(150)
            ->get();
    }

    public function getReconciliations()
    {
        return HrmPayrollReconciliation::query()
            ->with(['payrollRun.period', 'journalEntry'])
            ->orderByDesc('id')
            ->limit(100)
            ->get();
    }

    public function getFiscalYears()
    {
        return FiscalYear::query()
            ->orderByDesc('starts_on')
            ->get();
    }

    public function getDashboardStats(): array
    {
        return [
            'periods' => HrmPayrollPeriod::count(),
            'draft_periods' => HrmPayrollPeriod::where('status', 'draft')->count(),
            'runs' => HrmPayrollRun::count(),
            'awaiting_approval' => HrmPayrollRun::whereIn('status', [
                'calculated',
                'hr_review',
                'finance_verification',
                'management_approval',
            ])->count(),
            'posted_runs' => HrmPayrollRun::where('status', 'posted')->count(),
            'employees' => HrmPayrollItem::whereHas('run', fn ($q) => $q->where('status', 'posted'))->count(),
            'pending_payments' => HrmPayrollPayment::whereIn('status', ['pending', 'processing'])->count(),
            'pending_adjustments' => HrmPayrollAdjustment::whereIn('status', [
                'submitted', 'hr_review', 'finance_review',
            ])->count(),
            'unresolved_reconciliations' => HrmPayrollReconciliation::whereIn('status', [
                'pending', 'partially_matched', 'mismatch',
            ])->count(),
        ];
    }

    public function createPeriod(): void
    {
        try {
            Gate::authorize('Create:HrmPayrollPeriod');

            $data = $this->validate([
                'periodName' => ['required', 'string', 'max:150'],
                'fiscalYearId' => ['required', 'integer', 'exists:fiscal_years,id'],
                'periodStartsOn' => ['required', 'date'],
                'periodEndsOn' => ['required', 'date', 'after_or_equal:periodStartsOn'],
                'paymentDueOn' => ['nullable', 'date'],
                'prorationPolicy' => ['required', 'in:none,calendar_days,working_days,fixed_divisor'],
                'fixedProrationDivisor' => ['nullable', 'numeric', 'gt:0'],
            ]);

            app(HrmPayrollService::class)->savePeriod([
                'name' => $data['periodName'],
                'fiscal_year_id' => $data['fiscalYearId'],
                'starts_on' => $data['periodStartsOn'],
                'ends_on' => $data['periodEndsOn'],
                'payment_due_on' => $data['paymentDueOn'] ?: null,
                'proration_policy' => $data['prorationPolicy'],
                'fixed_proration_divisor' => $data['fixedProrationDivisor'] ?: null,
                'proration_config' => [],
            ]);

            $this->reset([
                'periodName',
                'fiscalYearId',
                'periodStartsOn',
                'periodEndsOn',
                'paymentDueOn',
                'fixedProrationDivisor',
            ]);

            $this->prorationPolicy = 'none';
            $this->notifySuccess('Payroll period draft created.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function calculateSelectedPayroll(): void
    {
        try {
            Gate::authorize('Process:HrmPayrollRun');

            $this->validate([
                'selectedPeriodId' => ['required', 'integer', 'exists:hr_payroll_periods,id'],
            ]);

            $run = app(HrmPayrollService::class)->calculatePayroll(
                HrmPayrollPeriod::findOrFail($this->selectedPeriodId)
            );

            $this->selectedRunId = $run->id;
            $this->activeTab = 'processing';

            $this->notifySuccess('Payroll calculated: '.$run->run_number);
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function advanceSelectedRun(string $action): void
    {
        try {
            $this->validate([
                'selectedRunId' => ['required', 'integer', 'exists:hr_payroll_runs,id'],
            ]);

            $run = app(HrmPayrollService::class)->advanceRun(
                HrmPayrollRun::findOrFail($this->selectedRunId),
                $action,
                $this->approvalNotes ?: null
            );

            $this->approvalNotes = '';
            $this->notifySuccess('Payroll approval stage updated: '.$run->status);
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function createFinanceJournalForRun(int $runId): void
    {
        try {
            $journal = app(HrmPayrollService::class)->createFinanceJournal(
                HrmPayrollRun::findOrFail($runId)
            );

            $this->notifySuccess('Finance draft journal created: '.$journal->reference);
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function synchronizeFinanceStatus(int $runId): void
    {
        try {
            $run = app(HrmPayrollService::class)->syncFinanceStatus(
                HrmPayrollRun::findOrFail($runId)
            );

            $this->notifySuccess('Payroll Finance status: '.$run->status);
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function requestAdjustment(): void
    {
        try {
            $this->validate([
                'selectedRunId' => ['required', 'integer', 'exists:hr_payroll_runs,id'],
                'selectedItemId' => ['required', 'integer', 'exists:hr_payroll_items,id'],
                'adjustmentTargetPeriodId' => ['required', 'integer', 'exists:hr_payroll_periods,id'],
                'adjustmentType' => ['required', 'in:earning,arrears,deduction,recovery,correction,reversal'],
                'adjustmentAmount' => ['required', 'numeric', 'not_in:0'],
                'adjustmentReason' => ['required', 'string', 'min:5'],
            ]);

            app(HrmPayrollAdjustmentService::class)->request(
                HrmPayrollRun::findOrFail($this->selectedRunId),
                HrmPayrollItem::findOrFail($this->selectedItemId),
                [
                    'apply_to_period_id' => $this->adjustmentTargetPeriodId,
                    'adjustment_type' => $this->adjustmentType,
                    'amount' => $this->adjustmentAmount,
                    'reason' => $this->adjustmentReason,
                ]
            );

            $this->reset([
                'adjustmentAmount',
                'adjustmentReason',
                'adjustmentTargetPeriodId',
            ]);

            $this->notifySuccess('Payroll adjustment submitted for review.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function advanceAdjustment(int $adjustmentId, string $action): void
    {
        try {
            app(HrmPayrollAdjustmentService::class)->advance(
                HrmPayrollAdjustment::findOrFail($adjustmentId),
                $action
            );

            $this->notifySuccess('Payroll adjustment workflow updated.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function rejectAdjustment(int $adjustmentId): void
    {
        try {
            $this->validate([
                'resolutionReason' => ['required', 'string', 'min:5'],
            ]);

            app(HrmPayrollAdjustmentService::class)->reject(
                HrmPayrollAdjustment::findOrFail($adjustmentId),
                $this->resolutionReason
            );

            $this->resolutionReason = '';
            $this->notifySuccess('Payroll adjustment rejected.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function requestEmployeePayment(): void
    {
        try {
            $this->validate([
                'selectedItemId' => ['required', 'integer', 'exists:hr_payroll_items,id'],
                'paymentAmount' => ['required', 'numeric', 'gt:0'],
                'paymentMethod' => ['required', 'in:cash,bank_transfer,mobile_money,other'],
                'paymentDate' => ['required', 'date'],
                'providerReference' => ['nullable', 'string', 'max:150'],
                'paymentNotes' => ['nullable', 'string', 'max:1000'],
            ]);

            app(HrmPayrollPaymentService::class)->requestPayment(
                HrmPayrollItem::findOrFail($this->selectedItemId),
                [
                    'amount' => $this->paymentAmount,
                    'payment_method' => $this->paymentMethod,
                    'payment_date' => $this->paymentDate,
                    'provider_reference' => $this->providerReference ?: null,
                    'notes' => $this->paymentNotes ?: null,
                ]
            );

            $this->reset([
                'paymentAmount',
                'providerReference',
                'paymentNotes',
            ]);

            $this->notifySuccess('Employee salary payment request created.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function confirmPayment(int $paymentId): void
    {
        try {
            app(HrmPayrollPaymentService::class)->updateStatus(
                HrmPayrollPayment::findOrFail($paymentId),
                'confirmed',
                ['provider_reference' => $this->providerReference ?: null]
            );

            $this->providerReference = '';
            $this->notifySuccess('Employee payment confirmed.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function failPayment(int $paymentId): void
    {
        try {
            $this->validate([
                'failureReason' => ['required', 'string', 'min:5'],
            ]);

            app(HrmPayrollPaymentService::class)->updateStatus(
                HrmPayrollPayment::findOrFail($paymentId),
                'failed',
                ['failure_reason' => $this->failureReason]
            );

            $this->failureReason = '';
            $this->notifySuccess('Payment marked as failed.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function reconcileRun(int $runId): void
    {
        try {
            app(HrmPayrollReconciliationService::class)->reconcile(
                HrmPayrollRun::findOrFail($runId),
                $this->reconciliationReason ?: null
            );

            $this->reconciliationReason = '';
            $this->notifySuccess('Payroll reconciliation completed.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function resolveReconciliation(int $reconciliationId): void
    {
        try {
            $this->validate([
                'resolutionReason' => ['required', 'string', 'min:5'],
            ]);

            app(HrmPayrollReconciliationService::class)->resolve(
                HrmPayrollReconciliation::findOrFail($reconciliationId),
                $this->resolutionReason
            );

            $this->resolutionReason = '';
            $this->notifySuccess('Payroll reconciliation issue resolved.');
        } catch (Throwable $exception) {
            $this->notifyFailure($exception);
        }
    }

    public function showPayslip(int $itemId): void
    {
        Gate::authorize('View:HrmPayrollRun');

        $this->selectedItemId = $itemId;
        $this->activeTab = 'payslips';
    }
public function handlePayrollTableAction(
    string $action,
    int $recordId,
    ?string $reason = null,
): void
{
    try {
        switch ($action) {
            case 'create_finance_journal':
                $this->createFinanceJournalForRun($recordId);
                break;

            case 'synchronize_finance':
                $this->synchronizeFinanceStatus($recordId);
                break;

            case 'select_run':
                $this->selectedRunId = $recordId;
                $this->activeTab = 'approvals';
                break;

            case 'advance_adjustment':
                $adjustment = HrmPayrollAdjustment::findOrFail($recordId);

                $nextAction = match ($adjustment->status) {
                    'submitted' => 'hr_review',
                    'hr_review' => 'finance_review',
                    'finance_review' => 'approve',
                    default => null,
                };

                if ($nextAction !== null) {
                    $this->advanceAdjustment($recordId, $nextAction);
                }

                break;

            case 'confirm_payment':
                $this->confirmPayment($recordId);
                break;

            case 'select_payment':
                $this->selectedPaymentId = $recordId;
                $this->activeTab = 'payments';
                break;

            case 'resolve_reconciliation':
          $this->resolutionReason = $reason ?? '';
    $this->resolveReconciliation($recordId);
    break;
case 'fail_payment':
    $this->failureReason = $reason ?? '';
    $this->failPayment($recordId);
    break;
            case 'view_payslip':
                $this->showPayslip($recordId);
                break;
        }
    } catch (Throwable $exception) {
        $this->notifyFailure($exception);
    }
}

public function content(Schema $schema): Schema
{
    return $schema->components([
        View::make('filament.pages.hrm.payroll-tab-loading')
            ->columnSpanFull(),

        Tabs::make('Payroll Management')
            ->persistTabInQueryString('payroll-management-tab')
            ->tabs([
                'dashboard' => Tab::make('Payroll Dashboard')
                    ->icon('heroicon-o-squares-2x2')
                    ->schema([
                        Livewire::make(PayrollDashboardStats::class, [
                            'stats' => $this->getDashboardStats(),
                        ])->columnSpanFull(),

                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'dashboard',
                        ])->key('payroll-workspace-table-dashboard')->columnSpanFull(),
                    ]),

                'periods' => Tab::make('Payroll Periods')
                    ->icon('heroicon-o-calendar-days')
                    ->schema([
                        Actions::make([
                            Action::make('createPayrollPeriod')
                                ->label('Create Payroll Period')
                                ->icon('heroicon-o-plus')
                                ->color('primary')
                                ->slideOver()
                                ->modalHeading('Create Payroll Period')
                                ->modalSubmitActionLabel('Save Payroll Period')
                                ->schema([
                                    Section::make('Payroll Period Details')
                                        ->columns(2)
                                        ->schema([
                                            TextInput::make('periodName')
                                                ->label('Period Name')
                                                ->placeholder('Fakkeenya: January 2027 Payroll')
                                                ->helperText('Maqaa yeroo kaffaltii mindaa galchi.')
                                                ->required()
                                                ->validationMessages(['required' => 'Maqaa Payroll Period galchuun dirqama.'])
                                                ->maxLength(150),

                                            Select::make('fiscalYearId')
                                                ->label('Fiscal Year')
                                                ->placeholder('Fiscal Year filadhu')
                                                ->helperText('Fiscal Year yeroo kaffaltiin kun itti ramadamu filadhu.')
                                                ->options(fn () => $this->getFiscalYears()
                                                    ->pluck('name', 'id')->all())
                                                ->searchable()
                                                ->required()
                                                ->validationMessages(['required' => 'Fiscal Year filachuun dirqama.']),

                                            DatePicker::make('periodStartsOn')
                                                ->label('Start Date')
                                                ->helperText('Guyyaa jalqaba yeroo payroll kanaa filadhu.')
                                                ->required()
                                                ->validationMessages(['required' => 'Guyyaa jalqabaa filachuun dirqama.']),

                                            DatePicker::make('periodEndsOn')
                                                ->label('End Date')
                                                ->helperText('Guyyaa dhumaa yeroo payroll kanaa filadhu.')
                                                ->required()
                                                ->validationMessages(['required' => 'Guyyaa xumuraa filachuun dirqama.']),

                                            DatePicker::make('paymentDueOn')
                                                ->label('Payment Due Date')
                                                ->helperText('Guyyaa kaffaltiin mindaa hojjettootaaf raawwatamuu qabu filadhu.'),

                                            Select::make('prorationPolicy')
                                                ->label('Proration Policy')
                                                ->placeholder('Proration policy filadhu')
                                                ->helperText('Mindaawwan yeroo guutuu hin hojjetamne akkamitti akka qoodaman murteessi.')
                                                ->options([
                                                    'none' => 'No Proration',
                                                    'calendar_days' => 'Calendar Days',
                                                    'working_days' => 'Working Days',
                                                    'fixed_divisor' => 'Fixed Divisor',
                                                ])
                                                ->default('none')
                                                ->live()
                                                ->required()
                                                ->validationMessages(['required' => 'Proration Policy filachuun dirqama.']),

                                            TextInput::make('fixedProrationDivisor')
                                                ->label('Fixed Proration Divisor')
                                                ->placeholder('Fakkeenya: 30')
                                                ->helperText('Lakkoofsa guyyaa qoodinsa mindaa keessatti fayyadamu galchi. Fixed Divisor yeroo filatamu qofa barbaachisa.')
                                                ->numeric()
                                                ->minValue(0.01)
                                                ->visible(fn ($get) =>
                                                    $get('prorationPolicy') === 'fixed_divisor'
                                                ),
                                        ]),
                                ])
                                ->action(function (array $data, Action $action): void {
                                    $this->periodName = $data['periodName'];
                                    $this->fiscalYearId = (int) $data['fiscalYearId'];
                                    $this->periodStartsOn = $data['periodStartsOn'];
                                    $this->periodEndsOn = $data['periodEndsOn'];
                                    $this->paymentDueOn = $data['paymentDueOn'] ?? '';
                                    $this->prorationPolicy = $data['prorationPolicy'];
                                    $this->fixedProrationDivisor =
                                        $data['fixedProrationDivisor'] ?? null;

                                    $this->createPeriod();

                                    // Keep the slide-over open if saving failed.
                                    if (filled($this->periodName)) {
                                        $action->halt();
                                    }
                                }),
                        ])->columnSpanFull(),

                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'periods',
                        ])->key('payroll-workspace-table-periods')->columnSpanFull(),
                    ]),

                'processing' => Tab::make('Payroll Processing')
                    ->icon('heroicon-o-calculator')
                    ->schema([
                        Actions::make([
                            Action::make('calculatePayroll')
                                ->label('Calculate Payroll')
                                ->icon('heroicon-o-calculator')
                                ->color('success')
                                ->slideOver()
                                ->modalHeading('Calculate Payroll')
                                ->modalSubmitActionLabel('Calculate Payroll')
                                ->schema([
                                    Section::make('Payroll Calculation Details')
                                        ->schema([
                                            Select::make('selectedPeriodId')
                                                ->label('Payroll Period')
                                                ->placeholder('Payroll Period filadhu')
                                                ->helperText('Payroll Period mindaan hojjettootaa itti shallagamu filadhu.')
                                                ->options(fn () => $this->getPeriods()
                                                    ->pluck('name', 'id')->all())
                                                ->searchable()
                                                ->required()
                                                ->validationMessages(['required' => 'Payroll Period filachuun dirqama.']),
                                        ]),
                                ])
                                ->action(function (array $data, Action $action): void {
                                    $this->lastPayrollOperationSucceeded = false;
                                    $this->selectedPeriodId = (int) $data['selectedPeriodId'];

                                    $this->calculateSelectedPayroll();

                                    if (! $this->lastPayrollOperationSucceeded) {
                                        $action->halt();
                                    }
                                }),
                        ])->columnSpanFull(),

                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'processing',
                        ])->key('payroll-workspace-table-processing')->columnSpanFull(),
                    ]),

                'approvals' => Tab::make('Payroll Approvals')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->schema([
                        Actions::make([
                            Action::make('advancePayrollApproval')
                                ->label('Advance Approval')
                                ->icon('heroicon-o-check-circle')
                                ->color('success')
                                ->slideOver()
                                ->modalHeading('Payroll Approval Workflow')
                                ->modalSubmitActionLabel('Advance Approval')
                                ->schema([
                                    Section::make('Approval Details')
                                        ->columns(2)
                                        ->schema([
                                            Select::make('selectedRunId')
                                                ->label('Selected Payroll Run')
                                                ->placeholder('Payroll Run filadhu')
                                                ->helperText('Payroll Run hojii approval kana irratti raawwatamu filadhu.')
                                                ->options(fn () => $this->getRuns()
                                                    ->pluck('run_number', 'id')->all())
                                                ->searchable()
                                                ->required()
                                                ->validationMessages(['required' => 'Payroll Run filachuun dirqama.']),

                                            Textarea::make('approvalNotes')
                                                ->label('Approval Notes')
                                                ->placeholder('Yaada approval asitti barreessi...')
                                                ->helperText("Yaada ykn ibsa dabalataa waa'ee approval kanaa galchi.")
                                                ->rows(3)
                                                ->columnSpanFull(),
                                        ]),
                                ])
                                ->action(function (array $data, Action $action): void {
                                    $this->lastPayrollOperationSucceeded = false;
                                    $this->selectedRunId = (int) $data['selectedRunId'];
                                    $this->approvalNotes = $data['approvalNotes'] ?? '';

                                    $run = HrmPayrollRun::find($this->selectedRunId);

                                    if (! $run) {
                                        $this->notifyFailure(
                                            new \RuntimeException('Select a valid payroll run.')
                                        );
                                        $action->halt();
                                        return;
                                    }

                                    $nextAction = match ($run->status) {
                                        'calculated' => 'hr_review',
                                        'hr_review' => 'finance_verify',
                                        'finance_verification' => 'management_review',
                                        'management_approval' => 'management_approve',
                                        default => null,
                                    };

                                    if ($nextAction) {
                                        $this->advanceSelectedRun($nextAction);
                                    } else {
                                        $this->notifyFailure(
                                            new \RuntimeException(
                                                'This payroll run has no next approval action.'
                                            )
                                        );
                                    }

                                    if (! $this->lastPayrollOperationSucceeded) {
                                        $action->halt();
                                    }
                                }),
                        ])->columnSpanFull(),

                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'approvals',
                        ])->key('payroll-workspace-table-approvals')->columnSpanFull(),
                    ]),

                'adjustments' => Tab::make('Payroll Adjustments')
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->schema([
                        Actions::make([
                            Action::make('requestPayrollAdjustment')
                                ->label('Request Payroll Adjustment')
                                ->icon('heroicon-o-plus')
                                ->color('primary')
                                ->slideOver()
                                ->modalHeading('Request Payroll Adjustment')
                                ->modalSubmitActionLabel('Submit Adjustment Request')
                                ->schema([
                                    Section::make('Adjustment Details')
                                        ->columns(2)
                                        ->schema([
                                            Select::make('selectedRunId')
                                                ->label('Payroll Run')
                                                ->options(fn () => $this->getRuns()
                                                    ->pluck('run_number', 'id')->all())
                                                ->searchable()
                                                ->required(),

                                            Select::make('selectedItemId')
                                                ->label('Employee Payroll Item')
                                                ->placeholder('Employee payroll item filadhu')
                                                ->helperText("Hojjetaa fi payroll record sirrii ta'e filadhu.")
                                                ->options(fn () => $this->getItems()
                                                    ->mapWithKeys(fn ($item) => [
                                                        $item->id => data_get(
                                                            $item->employee_snapshot,
                                                            'full_name',
                                                            'Employee'
                                                        ).' — '.($item->run?->run_number ?? ''),
                                                    ])->all())
                                                ->searchable()
                                                ->required()
                                                ->validationMessages(['required' => 'Employee Payroll Item filachuun dirqama.']),

                                            Select::make('adjustmentTargetPeriodId')
                                                ->label('Apply To Period')
                                                ->placeholder('Yeroo itti hojii irra oolu filadhu')
                                                ->helperText('Adjustment kun yeroo payroll kami irratti akka hojii irra oolu filadhu.')
                                                ->options(fn () => $this->getPeriods()
                                                    ->pluck('name', 'id')->all())
                                                ->searchable()
                                                ->required()
                                                ->validationMessages(['required' => 'Apply To Period filachuun dirqama.']),

                                            Select::make('adjustmentType')
                                                ->label('Adjustment Type')
                                                ->placeholder('Adjustment Type filadhu')
                                                ->helperText('Gosa sirreeffama mindaa barbaachisu filadhu.')
                                                ->options([
                                                    'earning' => 'Earning',
                                                    'arrears' => 'Arrears',
                                                    'deduction' => 'Deduction',
                                                    'recovery' => 'Recovery',
                                                    'correction' => 'Correction',
                                                    'reversal' => 'Reversal',
                                                ])
                                                ->required()
                                                ->validationMessages(['required' => 'Adjustment Type filachuun dirqama.']),

                                            TextInput::make('adjustmentAmount')
                                                ->label('Amount')
                                                ->placeholder('Fakkeenya: 500.00')
                                                ->helperText("Hanga maallaqaa sirreeffamuu qabu ETB keessatti galchi. Gatiin zeeroo ol ta'uu qaba.")
                                                ->numeric()
                                                ->minValue(0.01)
                                                ->required()
                                                ->validationMessages(['required' => "Amount sirrii galchi; 0.01 gadi ta'uu hin danda'u."]),

                                            Textarea::make('adjustmentReason')
                                                ->label('Reason')
                                                ->placeholder('Sababa adjustment kanaa barreessi...')
                                                ->helperText('Sababa sirreeffama kanaa ifatti ibsi. Ragaa ykn odeeffannoo deeggaru dabaluu dandeessa.')
                                                ->rows(3)
                                                ->required()
                                                ->validationMessages(['required' => 'Sababa adjustment galchuun dirqama.'])
                                                ->columnSpanFull(),
                                        ]),
                                ])
                                ->action(function (array $data, Action $action): void {
                                    $this->lastPayrollOperationSucceeded = false;

                                    $this->selectedRunId = (int) $data['selectedRunId'];
                                    $this->selectedItemId = (int) $data['selectedItemId'];
                                    $this->adjustmentTargetPeriodId =
                                        (int) $data['adjustmentTargetPeriodId'];
                                    $this->adjustmentType = $data['adjustmentType'];
                                    $this->adjustmentAmount = (string) $data['adjustmentAmount'];
                                    $this->adjustmentReason = $data['adjustmentReason'];

                                    $this->requestAdjustment();

                                    if (! $this->lastPayrollOperationSucceeded) {
                                        $action->halt();
                                    }
                                }),
                        ])->columnSpanFull(),

                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'adjustments',
                        ])->key('payroll-workspace-table-adjustments')->columnSpanFull(),
                    ]),

                'payments' => Tab::make('Salary Payments')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        Actions::make([
                            Action::make('requestSalaryPayment')
                                ->label('Register Salary Payment')
                                ->icon('heroicon-o-plus')
                                ->color('success')
                                ->slideOver()
                                ->modalHeading('Register Employee Salary Payment')
                                ->modalSubmitActionLabel('Register Payment')
                                ->schema([
                                    Section::make('Salary Payment Details')
                                        ->columns(2)
                                        ->schema([
                                            Select::make('selectedItemId')
                                                ->label('Employee Payroll Item')
                                                ->options(fn () => $this->getItems()
                                                    ->mapWithKeys(fn ($item) => [
                                                        $item->id => data_get(
                                                            $item->employee_snapshot,
                                                            'full_name',
                                                            'Employee'
                                                        ).' — ETB '.number_format(
                                                            (float) $item->outstanding_amount,
                                                            2
                                                        ),
                                                    ])->all())
                                                ->searchable()
                                                ->required(),

                                            TextInput::make('paymentAmount')
                                                ->label('Payment Amount (ETB)')
                                                ->placeholder('Fakkeenya: 2500.00')
                                                ->helperText("Hanga mindaa kaffalamu ETB keessatti galchi. Hanga kaffaltii sirrii ta'e qofa galchi.")
                                                ->numeric()
                                                ->minValue(0.01)
                                                ->required()
                                                ->validationMessages(['required' => 'Payment Amount sirrii galchi.']),

                                            Select::make('paymentMethod')
                                                ->label('Payment Method')
                                                ->placeholder('Payment Method filadhu')
                                                ->helperText('Mala kaffaltiin itti raawwatamu filadhu.')
                                                ->options([
                                                    'bank_transfer' => 'Bank Transfer',
                                                    'mobile_money' => 'Mobile Money',
                                                    'cash' => 'Cash',
                                                    'other' => 'Other',
                                                ])
                                                ->required()
                                                ->validationMessages(['required' => 'Payment Method filachuun dirqama.']),

                                            DatePicker::make('paymentDate')
                                                ->label('Payment Date')
                                                ->helperText('Guyyaa kaffaltiin dhugumaan itti raawwatame filadhu.')
                                                ->required()
                                                ->validationMessages(['required' => 'Payment Date filachuun dirqama.']),

                                            TextInput::make('providerReference')
                                                ->label('Provider Reference')
                                                ->placeholder('Fakkeenya: BANK-REF-001')
                                                ->helperText('Lakkoofsa ragaa baankii ykn mobile money galchi yoo jiraate.')
                                                ->maxLength(150),

                                            Textarea::make('paymentNotes')
                                                ->label('Payment Notes')
                                                ->placeholder('Yaada kaffaltii asitti barreessi...')
                                                ->helperText("Odeeffannoo dabalataa waa'ee kaffaltii kanaa galchi.")
                                                ->rows(2)
                                                ->columnSpanFull(),
                                        ]),
                                ])
                                ->action(function (array $data, Action $action): void {
                                    $this->lastPayrollOperationSucceeded = false;

                                    $this->selectedItemId = (int) $data['selectedItemId'];
                                    $this->paymentAmount = (string) $data['paymentAmount'];
                                    $this->paymentMethod = $data['paymentMethod'];
                                    $this->paymentDate = $data['paymentDate'];
                                    $this->providerReference = $data['providerReference'] ?? '';
                                    $this->paymentNotes = $data['paymentNotes'] ?? '';

                                    $this->requestEmployeePayment();

                                    if (! $this->lastPayrollOperationSucceeded) {
                                        $action->halt();
                                    }
                                }),
                        ])->columnSpanFull(),

                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'payments',
                        ])->key('payroll-workspace-table-payments')->columnSpanFull(),
                    ]),

                'reconciliation' => Tab::make('Payroll Reconciliation')
                    ->icon('heroicon-o-scale')
                    ->schema([
                        Actions::make([
                            Action::make('reconcilePayrollRun')
                                ->label('Reconcile Payroll Run')
                                ->icon('heroicon-o-scale')
                                ->color('primary')
                                ->slideOver()
                                ->modalHeading('Reconcile Payroll Run')
                                ->modalSubmitActionLabel('Run Reconciliation')
                                ->schema([
                                    Section::make('Reconciliation Details')
                                        ->schema([
                                            Select::make('selectedRunId')
                                                ->label('Posted / Closed Payroll Run')
                                                ->options(fn () => $this->getRuns()
                                                    ->whereIn('status', ['posted', 'closed'])
                                                    ->pluck('run_number', 'id')->all())
                                                ->searchable()
                                                ->required(),

                                            Textarea::make('reconciliationReason')
                                                ->label('Reconciliation Notes')
                                                ->placeholder('Ibsa reconciliation asitti barreessi...')
                                                ->helperText('Sababa ykn ibsa dabalataa reconciliation kanaaf barbaachisu galchi.')
                                                ->rows(3),
                                        ]),
                                ])
                                ->action(function (array $data, Action $action): void {
                                    $this->lastPayrollOperationSucceeded = false;

                                    $this->selectedRunId = (int) $data['selectedRunId'];
                                    $this->reconciliationReason =
                                        $data['reconciliationReason'] ?? '';

                                    $this->reconcileRun($this->selectedRunId);

                                    if (! $this->lastPayrollOperationSucceeded) {
                                        $action->halt();
                                    }
                                }),
                        ])->columnSpanFull(),

                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'reconciliation',
                        ])->key('payroll-workspace-table-reconciliation')->columnSpanFull(),
                    ]),

                'payslips' => Tab::make('Employee Payslips')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Livewire::make(PayrollWorkspaceTable::class, [
                            'type' => 'payslips',
                        ])->key('payroll-workspace-table-payslips')->columnSpanFull(),
                    ]),
            ])
            ->extraAttributes([
                'class' => 'payroll-workspace',
            ])
            ->livewireProperty('activeTab')
            ->columnSpanFull(),
    ]);
}
    public function getSelectedPayslip()
    {
        if (! $this->selectedItemId) {
            return null;
        }

        return HrmPayrollItem::query()
            ->with(['run.period', 'components'])
            ->find($this->selectedItemId);
    }
}
