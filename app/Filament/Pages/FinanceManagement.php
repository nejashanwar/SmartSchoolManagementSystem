<?php

namespace App\Filament\Pages;

use App\Models\ChartOfAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\User;
use App\Services\BalanceSheetService;
use App\Services\CashFlowStatementService;
use App\Services\ChartOfAccountService;
use App\Services\FiscalYearService;
use App\Services\GeneralLedgerService;
use App\Services\IncomeStatementService;
use App\Services\JournalEntryService;
use App\Services\TrialBalanceService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class FinanceManagement extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.finance-management';

    protected static ?string $slug = 'finance-management';

    protected static string|UnitEnum|null $navigationGroup = 'Finance Management';

    protected static ?string $navigationLabel = 'Finance Management';

    protected static ?int $navigationSort = 1;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    public string $activeTab = 'overview';

    public array $fiscalYearData = [];

    public ?int $editingFiscalYearId = null;

    public array $accountData = [];

    public ?int $editingAccountId = null;

    public bool $accountFormOpen = false;

    public string $accountSearch = '';

    public string $accountTypeFilter = '';

    public string $accountSubtypeFilter = '';

    public string $accountStatusFilter = '';
    public int $accountPerPage = 10;

    public ?int $viewingAccountId = null;

    public string $journalSearch = '';

    public string $journalStatusFilter = '';

    public int $journalEntryPerPage = 10;

    public string $trialBalanceSearch = '';

    public string $trialBalanceAccountTypeFilter = '';

    public int $trialBalancePerPage = 10;

    public array $journalData = [];

    public array $transferData = [];

    public ?int $editingJournalEntryId = null;

    public ?int $reversingJournalEntryId = null;

    public array $reversalData = [
        'entry_date' => '',
        'reason' => '',
    ];

    public string $reportFromDate = '';

    public string $reportToDate = '';

    public string $reportAsOfDate = '';

    public ?int $selectedFiscalYearId = null;

    public ?int $selectedAccountId = null;

    public string $reportType = 'trial_balance';

    public array $reportData = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:FinanceManagement') ?? false;
    }

    public function mount(): void
    {
        $today = now()->toDateString();

        $this->fiscalYearData = [
            'name' => '',
            'starts_on' => $today,
            'ends_on' => $today,
            'notes' => '',
        ];

        $this->accountData = [
            'code' => '',
            'name' => '',
            'account_type' => 'asset',
            'account_subtype' => '',
            'parent_id' => null,
            'is_group' => false,
            'is_active' => true,
            'is_cash_account' => false,
            'cash_flow_category' => null,
            'description' => '',
        ];

        $this->journalData = [
            'fiscal_year_id' => null,
            'entry_date' => $today,
            'description' => '',
            'reference' => '',
            'lines' => [
                ['chart_of_account_id' => '', 'description' => '', 'debit' => '0.00', 'credit' => '0.00'],
                ['chart_of_account_id' => '', 'description' => '', 'debit' => '0.00', 'credit' => '0.00'],
            ],
        ];

        $this->transferData = [
            'fiscal_year_id' => null,
            'entry_date' => $today,
            'from_account_id' => '',
            'to_account_id' => '',
            'amount' => '',
            'description' => '',
        ];

        $this->reversalData = [
            'entry_date' => $today,
            'reason' => '',
        ];

        $this->reportFromDate = $today;
        $this->reportToDate = $today;
        $this->reportAsOfDate = $today;
    }

    public function setTab(string $tab): void
    {
        $allowed = [
            'overview',
            'fiscal-years',
            'accounts',
            'journal-entries',
            'general-ledger',
            'trial-balance',
            'income-statement',
            'balance-sheet',
            'cash-flow',
            'financial-reports',
        ];

        if (! in_array($tab, $allowed, true)) {
            return;
        }

        $this->activeTab = $tab;
        $this->resetValidation();
    }

    private function requirePermission(string $permission): void
    {
        abort_unless(auth()->user()?->can($permission) ?? false, 403);
    }

    private function actor(): User
    {
        return auth()->user();
    }

    public function fiscalYears(): Collection
    {
        $this->requirePermission('ViewAny:FiscalYear');

        return FiscalYear::query()
            ->with(['creator', 'closer'])
            ->withCount('journalEntries')
            ->orderByDesc('starts_on')
            ->get();
    }

    private function requireAnyPermission(array $permissions): void
    {
        $user = auth()->user();

        foreach ($permissions as $permission) {
            if ($user?->can($permission)) {
                return;
            }
        }

        abort(403);
    }

    public function openFiscalYears(): Collection
    {
        $this->requireAnyPermission([
            'ViewAny:FiscalYear',
            'ViewAny:JournalEntry',
            'ViewAny:FinanceReport',
        ]);

        return FiscalYear::query()
            ->where('status', FiscalYear::STATUS_OPEN)
            ->orderByDesc('starts_on')
            ->get();
    }

    public function allFiscalYearsForReports(): Collection
    {
        $this->requirePermission('ViewAny:FinanceReport');

        return FiscalYear::query()
            ->orderByDesc('starts_on')
            ->get();
    }

    public function accounts(): LengthAwarePaginator
    {
        $this->requirePermission('ViewAny:ChartOfAccount');

        $perPage = in_array($this->accountPerPage, [10, 25, 50, 100], true)
            ? $this->accountPerPage
            : 10;

        return ChartOfAccount::query()
            ->with('parent')
            ->withCount(['journalEntryLines', 'children'])
            ->when(trim($this->accountSearch) !== '', function ($query) {
                $search = trim($this->accountSearch);

                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('account_subtype', 'like', "%{$search}%");
                });
            })
            ->when($this->accountTypeFilter !== '', fn ($query) =>
                $query->where('account_type', $this->accountTypeFilter)
            )
            ->when($this->accountSubtypeFilter !== '', fn ($query) =>
                $query->where('account_subtype', $this->accountSubtypeFilter)
            )
            ->when($this->accountStatusFilter !== '', fn ($query) =>
                $query->where('is_active', $this->accountStatusFilter === 'active')
            )
            ->orderBy('code')
            ->paginate($perPage, ['*'], 'accountsPage');
    }

    public function accountSubtypeOptions(): array
    {
        $options = [
            'asset' => [
                'Current Assets',
                'Cash and Cash Equivalents',
                'Accounts Receivable',
                'Inventory',
                'Prepaid Expenses',
                'Non-current Assets',
                'Property, Plant and Equipment',
                'Accumulated Depreciation',
                'Intangible Assets',
                'Other Assets',
            ],
            'liability' => [
                'Current Liabilities',
                'Accounts Payable',
                'Student Fee Credit',
                'Accrued Expenses',
                'Short-term Loans',
                'Non-current Liabilities',
                'Long-term Loans',
                'Other Liabilities',
            ],
            'equity' => [
                'Opening Capital',
                'Accumulated Fund Balance',
                'Retained Earnings',
                'Current Year Surplus or Deficit',
                'Other Equity',
            ],
            'revenue' => [
                'Tuition Fee Revenue',
                'Registration Fee Revenue',
                'Other Operating Revenue',
                'Non-operating Revenue',
                'Donations and Grants',
                'Other Income',
            ],
            'expense' => [
                'Direct Expenses',
                'Administrative Expenses',
                'Salaries and Wages',
                'Learning Materials Expense',
                'Utilities Expense',
                'Repairs and Maintenance',
                'Depreciation Expense',
                'Finance Costs',
                'Other Operating Expenses',
            ],
        ];

        $integrationOptions = [
            'asset' => [
                'accounts_receivable' => 'Accounts Receivable (Control Account)',
                'inventory_asset' => 'Inventory Asset',
            ],
            'liability' => [
                'student_fee_credit' => 'Student Fee Credit',
                'deferred_grant' => 'Deferred Grant Liability',
                'loan_payable' => 'Loan Payable',
                'goods_received_not_invoiced' => 'Goods Received Not Invoiced (GRNI)',
                'accounts_payable' => 'Accounts Payable (Supplier Liability)',
            ],
            'revenue' => [
                'tuition_fee_revenue' => 'Tuition Fee Revenue',
                'registration_fee_revenue' => 'Registration Fee Revenue',
                'rental_income' => 'Rental Income',
                'learning_materials_revenue' => 'Learning Materials Revenue',
                'transport_revenue' => 'Transport Revenue',
                'other_student_fees_revenue' => 'Other Student Fees Revenue',
                'grant_income' => 'Grant Income',
            ],
            'expense' => [
                'interest_expense' => 'Interest Expense',
            ],
        ];

        $type = $this->accountData['account_type'] ?? 'asset';

        $existing = ChartOfAccount::query()
            ->where('account_type', $type)
            ->whereNotNull('account_subtype')
            ->distinct()
            ->orderBy('account_subtype')
            ->pluck('account_subtype')
            ->all();

        // Keep existing standard and custom subtype values unchanged.
        $result = [];

        foreach ($options[$type] ?? [] as $subtype) {
            $result[$subtype] = $subtype;
        }

        foreach ($existing as $subtype) {
            $result[$subtype] = $subtype;
        }

        // Integration subtypes use stable machine keys in the database.
        foreach ($integrationOptions[$type] ?? [] as $value => $label) {
            $result[$value] = $label;
        }

        asort($result, SORT_NATURAL | SORT_FLAG_CASE);

        return $result;
    }

    public function allAccountSubtypeOptions(): array
    {
        return ChartOfAccount::query()
            ->whereNotNull('account_subtype')
            ->distinct()
            ->orderBy('account_subtype')
            ->pluck('account_subtype')
            ->all();
    }

    public function updatedAccountDataAccountType(): void
    {
        $this->accountData['account_subtype'] = '';
    }

    public function openNewAccountForm(): void
    {
        $this->requirePermission('Create:ChartOfAccount');
        $this->resetAccountForm();
        $this->accountFormOpen = true;
    }

    public function viewAccount(int $id): void
    {
        $this->requirePermission('ViewAny:ChartOfAccount');
        $this->viewingAccountId = ChartOfAccount::query()
            ->whereKey($id)
            ->value('id');

        abort_if(! $this->viewingAccountId, 404);
    }

    public function closeAccountView(): void
    {
        $this->viewingAccountId = null;
    }

    public function updatedAccountSearch(): void
    {
        $this->resetPage('accountsPage');
    }

    public function updatedAccountTypeFilter(): void
    {
        $this->resetPage('accountsPage');
    }

    public function updatedAccountSubtypeFilter(): void
    {
        $this->resetPage('accountsPage');
    }

    public function updatedAccountStatusFilter(): void
    {
        $this->resetPage('accountsPage');
    }

    public function updatedAccountPerPage($value): void
    {
        $value = (int) $value;
        $this->accountPerPage = in_array($value, [10, 25, 50, 100], true) ? $value : 10;
        $this->resetPage('accountsPage');
    }

    public function clearAccountFilters(): void
    {
        $this->requirePermission('ViewAny:ChartOfAccount');

        $this->accountSearch = '';
        $this->accountTypeFilter = '';
        $this->accountSubtypeFilter = '';
        $this->accountStatusFilter = '';
        $this->resetPage('accountsPage');
    }

    public function toggleAccountStatus(int $id): void
    {
        $this->requirePermission('Update:ChartOfAccount');

        $account = ChartOfAccount::query()->findOrFail($id);

        $newStatus = ! (bool) $account->is_active;
        $event = $newStatus
            ? 'finance.chart_of_account.activated'
            : 'finance.chart_of_account.deactivated';

        \Illuminate\Support\Facades\DB::transaction(function () use ($account, $newStatus, $event) {
            $account->update(['is_active' => $newStatus]);

            \App\Models\AuditEvent::record($event, $account);
        });

        if ($this->viewingAccountId === $account->id) {
            $this->viewingAccountId = null;
        }

        $this->resetPage('accountsPage');

        Notification::make()
            ->title($newStatus
                ? 'Account activated successfully.'
                : 'Account deactivated successfully.')
            ->success()
            ->send();
    }

    public function deactivateOrDeleteAccount(int $id): void
    {
        $this->requirePermission('Update:ChartOfAccount');

        $account = ChartOfAccount::query()
            ->withCount(['journalEntryLines', 'children'])
            ->findOrFail($id);

        if ($account->journal_entry_lines_count > 0 || $account->children_count > 0) {
            $account->update(['is_active' => false]);

            if ($this->viewingAccountId === $account->id) {
                $this->viewingAccountId = null;
            }

            Notification::make()
                ->title('Account deactivated; accounting history and child accounts were preserved.')
                ->warning()
                ->send();

            return;
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($account) {
                \App\Models\AuditEvent::query()->create([
                    'event' => 'finance.chart_of_account.deleted',
                    'module' => 'Finance Management',
                    'subject_type' => ChartOfAccount::class,
                    'subject_id' => $account->id,
                    'causer_id' => auth()->id(),
                ]);

                $account->delete();
            });

            Notification::make()
                ->title('Account deleted successfully.')
                ->success()
                ->send();
        } catch (\Throwable $exception) {
            report($exception);

            $account->update(['is_active' => false]);

            Notification::make()
                ->title('Account could not be safely deleted; it was deactivated instead.')
                ->warning()
                ->send();
        }

        if ($this->viewingAccountId === $id) {
            $this->viewingAccountId = null;
        }
    }

    public function postableAccounts(): Collection
    {
        $this->requireAnyPermission([
            'ViewAny:ChartOfAccount',
            'ViewAny:JournalEntry',
            'ViewAny:FinanceReport',
        ]);

        return ChartOfAccount::query()
            ->where('is_active', true)
            ->where('is_group', false)
            ->orderBy('code')
            ->get();
    }

    public function cashBankAccounts(): Collection
    {
        $this->requireAnyPermission([
            'ViewAny:FinanceManagement',
            'ViewAny:JournalEntry',
            'ViewAny:FinanceReport',
        ]);

        return ChartOfAccount::query()
            ->where('is_cash_account', true)
            ->where('is_active', true)
            ->where('is_group', false)
            ->where('account_type', ChartOfAccount::TYPE_ASSET)
            ->orderBy('code')
            ->get();
    }

    /**
     * Return account options while excluding accounts already used
     * on the opposite side of the current journal line.
     */
    public function postableAccountsForJournalLine(int $index): Collection
    {
        $this->requireAnyPermission([
            'ViewAny:ChartOfAccount',
            'ViewAny:JournalEntry',
            'ViewAny:FinanceReport',
        ]);

        $lines = $this->journalData['lines'] ?? [];
        $currentLine = $lines[$index] ?? [];

        $currentDebit = (float) ($currentLine['debit'] ?? 0);
        $currentCredit = (float) ($currentLine['credit'] ?? 0);

        $currentSide = $currentDebit > 0
            ? 'debit'
            : ($currentCredit > 0 ? 'credit' : null);

        if ($currentSide === null) {
            return $this->postableAccounts();
        }

        $oppositeSide = $currentSide === 'debit' ? 'credit' : 'debit';

        $excludedAccountIds = collect($lines)
            ->filter(function ($line, $lineIndex) use ($index, $oppositeSide) {
                if ((int) $lineIndex === $index) {
                    return false;
                }

                $debit = (float) ($line['debit'] ?? 0);
                $credit = (float) ($line['credit'] ?? 0);

                return $oppositeSide === 'debit'
                    ? $debit > 0
                    : $credit > 0;
            })
            ->pluck('chart_of_account_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        return $this->postableAccounts()
            ->reject(fn ($account) => $excludedAccountIds->contains((int) $account->id))
            ->values();
    }

    public function journalEntryStatistics(): array
    {
        $this->requirePermission('ViewAny:JournalEntry');

        $query = JournalEntry::query();

        return [
            'total' => (clone $query)->count(),
            'draft' => (clone $query)
                ->where('status', JournalEntry::STATUS_DRAFT)
                ->count(),
            'submitted' => (clone $query)
                ->where('status', JournalEntry::STATUS_SUBMITTED)
                ->count(),
            'approved' => (clone $query)
                ->where('status', JournalEntry::STATUS_APPROVED)
                ->count(),
            'posted' => (clone $query)
                ->where('status', JournalEntry::STATUS_POSTED)
                ->count(),
            'reversed' => (clone $query)
                ->where('status', JournalEntry::STATUS_POSTED)
                ->whereHas('reversalEntry')
                ->count(),
            'rejected' => (clone $query)
                ->where('status', 'rejected')
                ->count(),
            'cancelled' => (clone $query)
                ->where('status', 'cancelled')
                ->count(),
        ];
    }

    public function parentAccounts(): Collection
    {
        $this->requirePermission('ViewAny:ChartOfAccount');

        return ChartOfAccount::query()
            ->where('is_active', true)
            ->where('is_group', true)
            ->orderBy('code')
            ->get();
    }

    public function journalEntries(): LengthAwarePaginator
    {
        $this->requirePermission('ViewAny:JournalEntry');

        $perPage = in_array((int) $this->journalEntryPerPage, [10, 25, 50, 100], true)
            ? (int) $this->journalEntryPerPage
            : 10;

        $search = trim($this->journalSearch);

        return JournalEntry::query()
            ->with(['fiscalYear', 'creator', 'approver', 'poster', 'lines.account'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('entry_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('reference', 'like', "%{$search}%");
                });
            })
            ->when($this->journalStatusFilter !== '', function ($query) {
                $query->where('status', $this->journalStatusFilter);
            })
            ->latest('entry_date')
            ->latest('id')
            ->limit(300)
            ->paginate($perPage, ['*'], 'journalEntriesPage');
    }

    public function updatedJournalSearch(): void
    {
        $this->resetPage('journalEntriesPage');
    }

    public function updatedJournalStatusFilter(): void
    {
        $this->resetPage('journalEntriesPage');
    }

    public function updatedJournalEntryPerPage($value): void
    {
        $value = (int) $value;

        $this->journalEntryPerPage = in_array($value, [10, 25, 50, 100], true)
            ? $value
            : 10;

        $this->resetPage('journalEntriesPage');
    }

    public function clearJournalFilters(): void
    {
        $this->requirePermission('ViewAny:JournalEntry');

        $this->journalSearch = '';
        $this->journalStatusFilter = '';
        $this->resetPage('journalEntriesPage');
    }

    public function overviewData(): array
    {
        $this->requirePermission('ViewAny:FinanceManagement');

        $cashBankAccounts = ChartOfAccount::query()
            ->where('is_cash_account', true)
            ->where('is_active', true)
            ->where('is_group', false)
            ->where('account_type', ChartOfAccount::TYPE_ASSET)
            ->orderBy('code')
            ->get([
                'id',
                'code',
                'name',
                'account_subtype',
                'account_type',
            ]);

        $postedTotals = DB::table('journal_entry_lines as lines')
            ->join('journal_entries as entries', 'entries.id', '=', 'lines.journal_entry_id')
            ->where('entries.status', JournalEntry::STATUS_POSTED)
            ->whereIn('lines.chart_of_account_id', $cashBankAccounts->pluck('id'))
            ->groupBy('lines.chart_of_account_id')
            ->selectRaw('
                lines.chart_of_account_id,
                COALESCE(SUM(lines.debit), 0) as debit_total,
                COALESCE(SUM(lines.credit), 0) as credit_total
            ')
            ->get()
            ->keyBy('chart_of_account_id');

        $cashBankBalances = $cashBankAccounts->map(function ($account) use ($postedTotals): array {
            $totals = $postedTotals->get($account->id);

            $debit = (float) ($totals->debit_total ?? 0);
            $credit = (float) ($totals->credit_total ?? 0);

            $balance = in_array($account->account_type, [
                ChartOfAccount::TYPE_ASSET,
                ChartOfAccount::TYPE_EXPENSE,
            ], true)
                ? $debit - $credit
                : $credit - $debit;

            return [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'account_subtype' => $account->account_subtype,
                'balance' => round($balance, 2),
            ];
        });

        return [
            'fiscal_years' => FiscalYear::query()->count(),
            'open_fiscal_years' => FiscalYear::query()
                ->where('status', FiscalYear::STATUS_OPEN)
                ->count(),
            'accounts' => ChartOfAccount::query()
                ->where('is_active', true)
                ->where('is_group', false)
                ->count(),
            'draft_entries' => JournalEntry::query()
                ->where('status', JournalEntry::STATUS_DRAFT)
                ->count(),
            'pending_approval' => JournalEntry::query()
                ->where('status', JournalEntry::STATUS_SUBMITTED)
                ->count(),
            'posted_entries' => JournalEntry::query()
                ->where('status', JournalEntry::STATUS_POSTED)
                ->count(),
            'cash_bank_balances' => $cashBankBalances,
            'cash_bank_total' => round($cashBankBalances->sum('balance'), 2),
        ];
    }

    public function resetFiscalYearForm(): void
    {
        $this->editingFiscalYearId = null;
        $this->fiscalYearData = [
            'name' => '',
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->toDateString(),
            'notes' => '',
        ];

        $this->resetValidation();
    }

    public function editFiscalYear(int $id): void
    {
        $this->requirePermission('Update:FiscalYear');

        $year = FiscalYear::query()->findOrFail($id);

        if (! $year->isOpen()) {
            Notification::make()
                ->title('Closed fiscal years cannot be edited.')
                ->warning()
                ->send();

            return;
        }

        $this->editingFiscalYearId = $year->id;
        $this->fiscalYearData = [
            'name' => $year->name,
            'starts_on' => $year->starts_on->toDateString(),
            'ends_on' => $year->ends_on->toDateString(),
            'notes' => $year->notes,
        ];

        $this->activeTab = 'fiscal-years';
        $this->resetValidation();
    }

    public function saveFiscalYear(FiscalYearService $service): void
    {
        $permission = $this->editingFiscalYearId
            ? 'Update:FiscalYear'
            : 'Create:FiscalYear';

        $this->requirePermission($permission);

        $data = $this->validate([
            'fiscalYearData.name' => ['required', 'string', 'max:150'],
            'fiscalYearData.starts_on' => ['required', 'date'],
            'fiscalYearData.ends_on' => ['required', 'date', 'after_or_equal:fiscalYearData.starts_on'],
            'fiscalYearData.notes' => ['nullable', 'string', 'max:5000'],
        ])['fiscalYearData'];

        try {
            if ($this->editingFiscalYearId) {
                $year = FiscalYear::query()->findOrFail($this->editingFiscalYearId);
                $service->update($year, $this->actor(), $data);
                $message = 'Fiscal year updated successfully.';
            } else {
                $service->create($this->actor(), $data);
                $message = 'Fiscal year created successfully.';
            }
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception, 'fiscalYearData');

            return;
        }

        $this->resetFiscalYearForm();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function closeFiscalYear(int $id, FiscalYearService $service): void
    {
        $this->requirePermission('Close:FiscalYear');

        $year = FiscalYear::query()->findOrFail($id);

        try {
            $service->close($year, $this->actor());
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception);

            return;
        }

        Notification::make()
            ->title('Fiscal year closed successfully.')
            ->success()
            ->send();
    }

    public function resetAccountForm(): void
    {
        $this->editingAccountId = null;
        $this->accountFormOpen = false;
        $this->accountData = [
            'code' => '',
            'name' => '',
            'account_type' => 'asset',
            'account_subtype' => '',
            'parent_id' => null,
            'is_group' => false,
            'is_active' => true,
            'is_cash_account' => false,
            'cash_flow_category' => null,
            'description' => '',
        ];

        $this->resetValidation();
    }

    public function editAccount(int $id): void
    {
        $this->requirePermission('Update:ChartOfAccount');

        $account = ChartOfAccount::query()->findOrFail($id);

        $this->editingAccountId = $account->id;
        $this->accountFormOpen = true;
        $this->accountData = [
            'code' => $account->code,
            'name' => $account->name,
            'account_type' => $account->account_type,
            'account_subtype' => $account->account_subtype,
            'parent_id' => $account->parent_id,
            'is_group' => (bool) $account->is_group,
            'is_active' => (bool) $account->is_active,
            'is_cash_account' => (bool) $account->is_cash_account,
            'cash_flow_category' => $account->cash_flow_category,
            'description' => $account->description,
        ];

        $this->activeTab = 'accounts';
        $this->resetValidation();
    }

    public function saveAccount(ChartOfAccountService $service): void
    {
        $permission = $this->editingAccountId
            ? 'Update:ChartOfAccount'
            : 'Create:ChartOfAccount';

        $this->requirePermission($permission);

        $data = $this->validate([
            'accountData.name' => ['required', 'string', 'max:200'],
            'accountData.account_type' => ['required', 'in:asset,liability,equity,revenue,expense'],
            'accountData.account_subtype' => ['nullable', 'string', 'max:100'],
            'accountData.parent_id' => ['nullable', 'integer', 'exists:chart_of_accounts,id'],
            'accountData.is_group' => ['required', 'boolean'],
            'accountData.is_active' => ['required', 'boolean'],
            'accountData.is_cash_account' => ['required', 'boolean'],
            'accountData.cash_flow_category' => ['nullable', 'in:operating,investing,financing'],
            'accountData.description' => ['nullable', 'string', 'max:5000'],
        ])['accountData'];

        try {
            if ($this->editingAccountId) {
                $account = ChartOfAccount::query()->findOrFail($this->editingAccountId);
                $service->update($account, $this->actor(), $data);
                $message = 'Chart of account updated successfully.';
            } else {
                $service->create($this->actor(), $data);
                $message = 'Chart of account created successfully.';
            }
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception, 'accountData');

            return;
        }

        $this->resetAccountForm();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function resetJournalForm(): void
    {
        $this->editingJournalEntryId = null;
        $this->journalData = [
            'fiscal_year_id' => null,
            'entry_date' => now()->toDateString(),
            'description' => '',
            'reference' => '',
            'lines' => [
                ['chart_of_account_id' => '', 'description' => '', 'debit' => '0.00', 'credit' => '0.00'],
                ['chart_of_account_id' => '', 'description' => '', 'debit' => '0.00', 'credit' => '0.00'],
            ],
        ];

        $this->resetValidation();
    }

    public function editJournalEntry(int $id): void
    {
        $this->requirePermission('Update:JournalEntry');

        $entry = JournalEntry::query()
            ->with('lines')
            ->findOrFail($id);

        abort_unless(
            $entry->status === JournalEntry::STATUS_DRAFT
            && (int) $entry->created_by === (int) $this->actor()->id
            && ! $entry->reversal_of_id,
            403
        );

        $this->editingJournalEntryId = $entry->id;
        $this->journalData = [
            'fiscal_year_id' => $entry->fiscal_year_id,
            'entry_date' => $entry->entry_date->toDateString(),
            'description' => $entry->description,
            'reference' => $entry->reference,
            'lines' => $entry->lines->map(fn ($line) => [
                'chart_of_account_id' => $line->chart_of_account_id,
                'description' => $line->description,
                'debit' => $line->debit,
                'credit' => $line->credit,
            ])->values()->all(),
        ];

        $this->activeTab = 'journal-entries';
        $this->resetValidation();
    }

    public function addJournalLine(): void
    {
        $this->requirePermission(
            $this->editingJournalEntryId
                ? 'Update:JournalEntry'
                : 'Create:JournalEntry'
        );

        if (count($this->journalData['lines'] ?? []) >= 200) {
            return;
        }

        $this->journalData['lines'][] = [
            'chart_of_account_id' => '',
            'description' => '',
            'debit' => '0.00',
            'credit' => '0.00',
        ];
    }

    public function removeJournalLine(int $index): void
    {
        $this->requirePermission(
            $this->editingJournalEntryId
                ? 'Update:JournalEntry'
                : 'Create:JournalEntry'
        );

        if (! array_key_exists($index, $this->journalData['lines'] ?? [])) {
            return;
        }

        if (count($this->journalData['lines'] ?? []) <= 2) {
            return;
        }

        unset($this->journalData['lines'][$index]);
        $this->journalData['lines'] = array_values($this->journalData['lines']);
    }

    public function saveJournalDraft(JournalEntryService $service): void
    {
        $permission = $this->editingJournalEntryId
            ? 'Update:JournalEntry'
            : 'Create:JournalEntry';

        $this->requirePermission($permission);

        $data = $this->validate([
            'journalData.fiscal_year_id' => ['required', 'integer', 'exists:fiscal_years,id'],
            'journalData.entry_date' => ['required', 'date'],
            'journalData.description' => ['required', 'string', 'max:500'],
            'journalData.reference' => ['nullable', 'string', 'max:100'],
            'journalData.lines' => ['required', 'array', 'min:2', 'max:200'],
            'journalData.lines.*.chart_of_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'journalData.lines.*.description' => ['nullable', 'string', 'max:500'],
            'journalData.lines.*.debit' => ['required', 'numeric', 'gte:0', 'decimal:0,2', 'max:999999999999.99'],
            'journalData.lines.*.credit' => ['required', 'numeric', 'gte:0', 'decimal:0,2', 'max:999999999999.99'],
        ])['journalData'];

        try {
            if ($this->editingJournalEntryId) {
                $entry = JournalEntry::query()->findOrFail($this->editingJournalEntryId);
                $service->updateDraft($entry, $this->actor(), $data);
                $message = 'Journal entry draft updated successfully.';
            } else {
                $service->createDraft($this->actor(), $data);
                $message = 'Journal entry draft created successfully.';
            }
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception, 'journalData');

            return;
        }

        $this->resetJournalForm();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function saveTransferDraft(JournalEntryService $service): void
    {
        $this->requirePermission('Create:JournalEntry');

        $data = $this->validate([
            'transferData.fiscal_year_id' => ['required', 'integer', 'exists:fiscal_years,id'],
            'transferData.entry_date' => ['required', 'date'],
            'transferData.from_account_id' => [
                'required',
                'integer',
                'different:transferData.to_account_id',
                \Illuminate\Validation\Rule::exists('chart_of_accounts', 'id')
                    ->where(fn ($query) => $query
                        ->where('is_cash_account', true)
                        ->where('is_active', true)
                        ->where('is_group', false)
                        ->where('account_type', ChartOfAccount::TYPE_ASSET)),
            ],
            'transferData.to_account_id' => [
                'required',
                'integer',
                'different:transferData.from_account_id',
                \Illuminate\Validation\Rule::exists('chart_of_accounts', 'id')
                    ->where(fn ($query) => $query
                        ->where('is_cash_account', true)
                        ->where('is_active', true)
                        ->where('is_group', false)
                        ->where('account_type', ChartOfAccount::TYPE_ASSET)),
            ],
            'transferData.amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'transferData.description' => ['required', 'string', 'max:500'],
        ])['transferData'];

        try {
            $entry = $service->createTransferDraft($this->actor(), $data);
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception, 'transferData');

            return;
        }

        $this->transferData = [
            'fiscal_year_id' => null,
            'entry_date' => now()->toDateString(),
            'from_account_id' => '',
            'to_account_id' => '',
            'amount' => '',
            'description' => '',
        ];

        $this->resetValidation();

        Notification::make()
            ->title('Transfer draft created successfully.')
            ->body('Reference: ' . $entry->reference . ' · Status: Draft')
            ->success()
            ->send();
    }

    public function submitJournalEntry(int $id, JournalEntryService $service): void
    {
        $this->requirePermission('Submit:JournalEntry');

        $entry = JournalEntry::query()->findOrFail($id);

        try {
            $service->submit($entry, $this->actor());
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception);

            return;
        }

        Notification::make()
            ->title('Journal entry submitted for approval.')
            ->success()
            ->send();
    }

    public function approveJournalEntry(int $id, JournalEntryService $service): void
    {
        $this->requirePermission('Approve:JournalEntry');

        $entry = JournalEntry::query()->findOrFail($id);

        try {
            $service->approve($entry, $this->actor());
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception);

            return;
        }

        Notification::make()
            ->title('Journal entry approved successfully.')
            ->success()
            ->send();
    }

    public function postJournalEntry(int $id, JournalEntryService $service): void
    {
        $this->requirePermission('Post:JournalEntry');

        $entry = JournalEntry::query()->findOrFail($id);

        try {
            $service->post($entry, $this->actor());
        } catch (ValidationException $exception) {
            $this->applyServiceErrors($exception);

            return;
        }

        Notification::make()
            ->title('Journal entry posted to the ledger.')
            ->success()
            ->send();
    }

    public function openReversalForm(int $id): void
    {
        $this->requirePermission('Reverse:JournalEntry');

        $entry = JournalEntry::query()->findOrFail($id);

        if (
            $entry->status !== JournalEntry::STATUS_POSTED
            || $entry->reversal_of_id
            || JournalEntry::query()->where('reversal_of_id', $entry->id)->exists()
        ) {
            Notification::make()
                ->title('This entry cannot be reversed.')
                ->body('Only a posted original journal entry without an existing reversal can be reversed.')
                ->warning()
                ->send();

            return;
        }

        $this->reversingJournalEntryId = $entry->id;
        $this->reversalData = [
            'entry_date' => now()->toDateString(),
            'reason' => '',
        ];

        $this->activeTab = 'journal-entries';
        $this->resetValidation();
    }

    public function cancelReversal(): void
    {
        $this->reversingJournalEntryId = null;
        $this->reversalData = [
            'entry_date' => now()->toDateString(),
            'reason' => '',
        ];

        $this->resetValidation();
    }

    public function confirmReversal(JournalEntryService $service): void
    {
        $this->requirePermission('Reverse:JournalEntry');

        if (! $this->reversingJournalEntryId) {
            return;
        }

        $data = $this->validate([
            'reversalData.entry_date' => ['required', 'date'],
            'reversalData.reason' => ['required', 'string', 'max:5000'],
        ])['reversalData'];

        $entry = JournalEntry::query()->findOrFail($this->reversingJournalEntryId);

        try {
            $service->reverse($entry, $this->actor(), [
                'entry_date' => $data['entry_date'],
                'description' => 'Reversal of '.$entry->entry_number,
                'reference' => $entry->entry_number,
                'reversal_reason' => $data['reason'],
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $target = match ($field) {
                    'entry_date' => 'reversalData.entry_date',
                    'reversal_reason' => 'reversalData.reason',
                    default => $field,
                };

                $this->addError($target, $messages[0] ?? 'Please check this field.');
            }

            return;
        }

        $this->cancelReversal();

        Notification::make()
            ->title('Reversal draft created.')
            ->body('Review the reversal draft and submit it for approval. The original posted entry has not been changed.')
            ->success()
            ->send();
    }

    public function generateGeneralLedger(GeneralLedgerService $service): void
    {
        $this->requirePermission('ViewAny:FinanceReport');

        $data = $this->validate([
            'selectedAccountId' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'reportFromDate' => ['required', 'date'],
            'reportToDate' => ['required', 'date', 'after_or_equal:reportFromDate'],
            'selectedFiscalYearId' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);

        $account = ChartOfAccount::query()->findOrFail($data['selectedAccountId']);

        $this->reportData = $service->generate(
            $account,
            $data['reportFromDate'],
            $data['reportToDate'],
            $data['selectedFiscalYearId'] ?: null,
        );

        $this->reportType = 'general_ledger';
        $this->activeTab = 'general-ledger';
    }

    public function trialBalanceAccounts(): LengthAwarePaginator
    {
        $this->requirePermission('ViewAny:FinanceReport');

        $rows = collect($this->reportData['accounts'] ?? []);

        $search = mb_strtolower(trim($this->trialBalanceSearch));

        if ($search !== '') {
            $rows = $rows->filter(function (array $row) use ($search) {
                return str_contains(mb_strtolower((string) ($row['code'] ?? '')), $search)
                    || str_contains(mb_strtolower((string) ($row['name'] ?? '')), $search);
            });
        }

        if ($this->trialBalanceAccountTypeFilter !== '') {
            $rows = $rows->where(
                'account_type',
                $this->trialBalanceAccountTypeFilter,
            );
        }

        $perPage = in_array((int) $this->trialBalancePerPage, [10, 25, 50, 100], true)
            ? (int) $this->trialBalancePerPage
            : 10;

        $page = LengthAwarePaginator::resolveCurrentPage('trialBalancePage');
        $total = $rows->count();

        $items = $rows
            ->values()
            ->forPage($page, $perPage)
            ->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $page,
            [
                'path' => request()->url(),
                'pageName' => 'trialBalancePage',
            ],
        );
    }

    public function updatedTrialBalanceSearch(): void
    {
        $this->resetPage('trialBalancePage');
    }

    public function updatedTrialBalanceAccountTypeFilter(): void
    {
        $this->resetPage('trialBalancePage');
    }

    public function updatedTrialBalancePerPage($value): void
    {
        $value = (int) $value;

        $this->trialBalancePerPage = in_array($value, [10, 25, 50, 100], true)
            ? $value
            : 10;

        $this->resetPage('trialBalancePage');
    }

    public function clearTrialBalanceFilters(): void
    {
        $this->requirePermission('ViewAny:FinanceReport');

        $this->trialBalanceSearch = '';
        $this->trialBalanceAccountTypeFilter = '';
        $this->trialBalancePerPage = 10;

        $this->resetPage('trialBalancePage');
    }

    public function generateTrialBalance(TrialBalanceService $service): void
    {
        $this->requirePermission('ViewAny:FinanceReport');

        $data = $this->validate([
            'reportAsOfDate' => ['required', 'date'],
            'selectedFiscalYearId' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);

        $this->reportData = $service->generate(
            $data['reportAsOfDate'],
            $data['selectedFiscalYearId'] ?: null,
        );

        $this->trialBalanceSearch = '';
        $this->trialBalanceAccountTypeFilter = '';
        $this->trialBalancePerPage = 10;
        $this->resetPage('trialBalancePage');

        $this->reportType = 'trial_balance';
        $this->activeTab = 'trial-balance';
    }

    public function generateIncomeStatement(IncomeStatementService $service): void
    {
        $this->requirePermission('ViewAny:FinanceReport');

        $data = $this->validate([
            'reportFromDate' => ['required', 'date'],
            'reportToDate' => ['required', 'date', 'after_or_equal:reportFromDate'],
            'selectedFiscalYearId' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);

        $this->reportData = $service->generate(
            $data['reportFromDate'],
            $data['reportToDate'],
            $data['selectedFiscalYearId'] ?: null,
        );

        $this->reportType = 'income_statement';
        $this->activeTab = 'income-statement';
    }

    public function generateBalanceSheet(BalanceSheetService $service): void
    {
        $this->requirePermission('ViewAny:FinanceReport');

        $data = $this->validate([
            'reportAsOfDate' => ['required', 'date'],
        ]);

        $this->reportData = $service->generate($data['reportAsOfDate']);

        $this->reportType = 'balance_sheet';
        $this->activeTab = 'balance-sheet';
    }

    public function generateCashFlowStatement(CashFlowStatementService $service): void
    {
        $this->requirePermission('ViewAny:FinanceReport');

        $data = $this->validate([
            'reportFromDate' => ['required', 'date'],
            'reportToDate' => ['required', 'date', 'after_or_equal:reportFromDate'],
            'selectedFiscalYearId' => ['nullable', 'integer', 'exists:fiscal_years,id'],
        ]);

        $this->reportData = $service->generate(
            $data['reportFromDate'],
            $data['reportToDate'],
            $data['selectedFiscalYearId'] ?: null,
        );

        $this->reportType = 'cash_flow';
        $this->activeTab = 'cash-flow';
    }

    public function generateSelectedReport(
        GeneralLedgerService $ledger,
        TrialBalanceService $trialBalance,
        IncomeStatementService $incomeStatement,
        BalanceSheetService $balanceSheet,
        CashFlowStatementService $cashFlow,
    ): void {
        $this->requirePermission('ViewAny:FinanceReport');

        match ($this->reportType) {
            'general_ledger' => $this->generateGeneralLedger($ledger),
            'trial_balance' => $this->generateTrialBalance($trialBalance),
            'income_statement' => $this->generateIncomeStatement($incomeStatement),
            'balance_sheet' => $this->generateBalanceSheet($balanceSheet),
            'cash_flow' => $this->generateCashFlowStatement($cashFlow),
            default => throw ValidationException::withMessages([
                'reportType' => 'Select a valid financial report.',
            ]),
        };
    }

    private function applyServiceErrors(
        ValidationException $exception,
        string $prefix = '',
    ): void {
        foreach ($exception->errors() as $field => $messages) {
            $key = $prefix !== '' && ! str_starts_with($field, $prefix.'.')
                ? $prefix.'.'.$field
                : $field;

            $this->addError($key, $messages[0] ?? 'Please check this field.');
        }
    }
}
