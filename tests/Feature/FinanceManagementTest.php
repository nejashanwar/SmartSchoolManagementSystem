<?php

namespace Tests\Feature;

use App\Filament\Pages\FinanceManagement;
use App\Models\ChartOfAccount;
use App\Services\JournalEntryService;
use App\Models\JournalEntry;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinanceManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function makeUserWithPermissions(array $permissions): User
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        foreach ($permissions as $permission) {
            $user->givePermissionTo(
                Permission::findOrCreate($permission, 'web')
            );
        }

        $cashierRole = Role::findOrCreate('CASHIER', 'web');
        $user->assignRole($cashierRole);

        $this->actingAs($user);

        return $user;
    }


    private function makeFinancePage(): FinanceManagement
    {
        $page = new FinanceManagement();
        $page->mount();

        return $page;
    }

    private function assertPageMethodForbidden(
        string $method,
        array $arguments = [],
    ): void {
        $page = $this->makeFinancePage();

        try {
            $page->{$method}(...$arguments);
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());

            return;
        }

        $this->fail("Expected {$method} to reject the request with HTTP 403.");
    }

    private function assertPageValidationError(
        callable $callback,
        string $field,
    ): void {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                $field,
                $exception->errors(),
                "Expected a validation error for [{$field}].",
            );

            return;
        }

        $this->fail("Expected validation to fail for [{$field}].");
    }

    private function makePostableAccount(): ChartOfAccount
    {
        return ChartOfAccount::query()->create([
            'code' => 'TEST-1000',
            'name' => 'Test Cash Account',
            'account_type' => ChartOfAccount::TYPE_ASSET,
            'is_group' => false,
            'is_active' => true,
            'is_cash_account' => true,
        ]);
    }

    private function makePostedJournalForReversal(User $approver): JournalEntry
    {
        $creator = User::factory()->create();

        $fiscalYear = FiscalYear::query()->create([
            'name' => 'UI Reversal FY '.$approver->id,
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $creator->id,
        ]);

        app(\App\Services\AccountingPeriodService::class)
            ->generateForFiscalYear($fiscalYear, $creator);

        $cash = ChartOfAccount::query()->create([
            'code' => 'UI-CASH-'.$approver->id,
            'name' => 'UI Test Cash',
            'account_type' => ChartOfAccount::TYPE_ASSET,
            'is_group' => false,
            'is_active' => true,
        ]);

        $capital = ChartOfAccount::query()->create([
            'code' => 'UI-CAPITAL-'.$approver->id,
            'name' => 'UI Test Capital',
            'account_type' => ChartOfAccount::TYPE_EQUITY,
            'is_group' => false,
            'is_active' => true,
        ]);

        $service = app(JournalEntryService::class);

        $entry = $service->createDraft($creator, [
            'fiscal_year_id' => $fiscalYear->id,
            'entry_date' => now()->toDateString(),
            'description' => 'UI reversal test journal',
            'reference' => 'UI-REVERSAL-TEST',
            'lines' => [
                [
                    'chart_of_account_id' => $cash->id,
                    'description' => 'Cash debit',
                    'debit' => '100.00',
                    'credit' => '0.00',
                ],
                [
                    'chart_of_account_id' => $capital->id,
                    'description' => 'Capital credit',
                    'debit' => '0.00',
                    'credit' => '100.00',
                ],
            ],
        ]);

        $entry = $service->submit($entry, $creator);
        $entry = $service->approve($entry, $approver);

        return $service->post($entry, $approver);
    }

    private function financePermissions(): array
    {
        return [
            'ViewAny:FinanceManagement',
            'ViewAny:FiscalYear',
            'Create:FiscalYear',
            'Update:FiscalYear',
            'Close:FiscalYear',
            'ViewAny:ChartOfAccount',
            'Create:ChartOfAccount',
            'Update:ChartOfAccount',
            'ViewAny:JournalEntry',
            'Create:JournalEntry',
            'Update:JournalEntry',
            'Submit:JournalEntry',
            'Approve:JournalEntry',
            'Post:JournalEntry',
            'Reverse:JournalEntry',
            'ViewAny:FinanceReport',
        ];
    }

    public function test_user_without_finance_management_permission_cannot_access_page(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(FinanceManagement::class)
            ->assertForbidden();
    }

    public function test_super_admin_can_access_finance_management(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::findOrCreate('super_admin', 'web');

        foreach ($this->financePermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role->syncPermissions($this->financePermissions());
        $user->assignRole($role);

        $this->actingAs($user);

        Livewire::test(FinanceManagement::class)
            ->assertOk();
    }

    public function test_admin_can_access_finance_management(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::findOrCreate('ADMIN', 'web');

        foreach ($this->financePermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role->syncPermissions($this->financePermissions());
        $user->assignRole($role);

        $this->actingAs($user);

        Livewire::test(FinanceManagement::class)
            ->assertOk();
    }

    public function test_cashier_cannot_access_finance_management_but_retains_fee_permissions(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::findOrCreate('CASHIER', 'web');

        $feePermissions = [
            'Create:FeePayment',
            'Create:StudentFeeInvoice',
            'View:FeeOverview',
            'View:FeePayment',
            'View:StudentFeeInvoice',
            'ViewAny:FeePayment',
            'ViewAny:StudentFeeInvoice',
        ];

        foreach ($feePermissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role->syncPermissions($feePermissions);
        $user->assignRole($role);

        $this->actingAs($user);

        Livewire::test(FinanceManagement::class)
            ->assertForbidden();

        foreach ($feePermissions as $permission) {
            $this->assertTrue($user->fresh()->can($permission), $permission);
        }
    }

    public function test_user_with_finance_management_permission_can_open_page(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        Livewire::test(FinanceManagement::class)
            ->assertOk()
            ->assertSet('activeTab', 'overview')
            ->assertSee('Finance Management');
    }

    public function test_authorized_user_can_view_chart_of_account_details(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        $account = $this->makePostableAccount();

        Livewire::test(FinanceManagement::class)
            ->set('activeTab', 'accounts')
            ->call('viewAccount', $account->id)
            ->assertSet('viewingAccountId', $account->id)
            ->assertSee('Account Details')
            ->assertSee('TEST-1000')
            ->assertSee('Test Cash Account')
            ->assertSee('Close');
    }

    public function test_finance_management_route_is_registered_and_accessible(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        $this->get(route('filament.admin.pages.finance-management'))
            ->assertOk();
    }

    public function test_only_allowed_tabs_can_be_selected(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        Livewire::test(FinanceManagement::class)
            ->call('setTab', 'trial-balance')
            ->assertSet('activeTab', 'trial-balance')
            ->call('setTab', 'invalid-tab')
            ->assertSet('activeTab', 'trial-balance');
    }

    public function test_user_without_finance_permissions_cannot_query_finance_data(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
        ]);

        $this->assertPageMethodForbidden('fiscalYears');
    }

    public function test_open_fiscal_year_query_requires_related_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
        ]);

        $this->assertPageMethodForbidden('openFiscalYears');
    }

    public function test_report_fiscal_year_query_requires_report_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FiscalYear',
        ]);

        $this->assertPageMethodForbidden('allFiscalYearsForReports');
    }

    public function test_account_option_queries_require_permissions(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
        ]);

        $this->assertPageMethodForbidden('postableAccounts');
    }

    public function test_parent_account_query_requires_chart_of_account_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
        ]);

        $this->assertPageMethodForbidden('parentAccounts');
    }

    public function test_journal_line_actions_require_create_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:JournalEntry',
        ]);

        $this->assertPageMethodForbidden('addJournalLine');
    }

    public function test_journal_line_removal_requires_create_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:JournalEntry',
        ]);

        $this->assertPageMethodForbidden('removeJournalLine', [0]);
    }

    public function test_authorized_user_can_add_and_remove_journal_lines(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Create:JournalEntry',
        ]);

        $page = $this->makeFinancePage();

        $this->assertCount(2, $page->journalData['lines']);

        $page->addJournalLine();
        $this->assertCount(3, $page->journalData['lines']);

        $page->removeJournalLine(2);
        $this->assertCount(2, $page->journalData['lines']);
    }

    public function test_journal_form_cannot_remove_below_two_lines(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Create:JournalEntry',
        ]);

        $page = $this->makeFinancePage();
        $page->removeJournalLine(0);

        $this->assertCount(2, $page->journalData['lines']);
    }

    public function test_general_ledger_rejects_a_reversed_date_range_and_preserves_previous_report(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $account = $this->makePostableAccount();
        $page = $this->makeFinancePage();

        $page->selectedAccountId = $account->id;
        $page->reportFromDate = '2026-12-10';
        $page->reportToDate = '2026-12-09';
        $page->reportData = ['previous_report' => 'keep_this'];

        $this->assertPageValidationError(
            fn () => $page->generateGeneralLedger(app(\App\Services\GeneralLedgerService::class)),
            'reportToDate',
        );

        $this->assertSame(
            ['previous_report' => 'keep_this'],
            $page->reportData,
            'A failed report validation must not erase the previous report.',
        );
    }

    public function test_general_ledger_requires_an_account(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();
        $page->reportFromDate = '2026-12-01';
        $page->reportToDate = '2026-12-09';

        $this->assertPageValidationError(
            fn () => $page->generateGeneralLedger(app(\App\Services\GeneralLedgerService::class)),
            'selectedAccountId',
        );
    }

    public function test_general_ledger_rejects_a_nonexistent_optional_fiscal_year(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $account = $this->makePostableAccount();
        $page = $this->makeFinancePage();

        $page->selectedAccountId = $account->id;
        $page->reportFromDate = '2026-12-01';
        $page->reportToDate = '2026-12-09';
        $page->selectedFiscalYearId = 999999;

        $this->assertPageValidationError(
            fn () => $page->generateGeneralLedger(app(\App\Services\GeneralLedgerService::class)),
            'selectedFiscalYearId',
        );
    }

    public function test_trial_balance_account_search_and_type_filter_work(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();

        $page->reportData = [
            'accounts' => [
                [
                    'account_id' => 1,
                    'code' => '1000',
                    'name' => 'Cash Account',
                    'account_type' => ChartOfAccount::TYPE_ASSET,
                    'debit_balance' => 500,
                    'credit_balance' => 0,
                ],
                [
                    'account_id' => 2,
                    'code' => '2000',
                    'name' => 'Accounts Payable',
                    'account_type' => ChartOfAccount::TYPE_LIABILITY,
                    'debit_balance' => 0,
                    'credit_balance' => 300,
                ],
                [
                    'account_id' => 3,
                    'code' => '4000',
                    'name' => 'School Revenue',
                    'account_type' => ChartOfAccount::TYPE_REVENUE,
                    'debit_balance' => 0,
                    'credit_balance' => 200,
                ],
            ],
        ];

        $page->trialBalanceSearch = 'cash';

        $results = $page->trialBalanceAccounts();

        $this->assertSame(1, $results->total());
        $this->assertSame('Cash Account', $results->items()[0]['name']);

        $page->trialBalanceSearch = '';
        $page->trialBalanceAccountTypeFilter = ChartOfAccount::TYPE_LIABILITY;

        $results = $page->trialBalanceAccounts();

        $this->assertSame(1, $results->total());
        $this->assertSame('Accounts Payable', $results->items()[0]['name']);
    }

    public function test_trial_balance_page_size_and_clear_filters_work(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();

        $accounts = [];

        for ($i = 1; $i <= 25; $i++) {
            $accounts[] = [
                'account_id' => $i,
                'code' => (string) (1000 + $i),
                'name' => 'Test Account '.$i,
                'account_type' => ChartOfAccount::TYPE_ASSET,
                'debit_balance' => 100,
                'credit_balance' => 0,
            ];
        }

        $page->reportData = ['accounts' => $accounts];
        $page->updatedTrialBalancePerPage(25);

        $results = $page->trialBalanceAccounts();

        $this->assertSame(25, $results->perPage());
        $this->assertSame(25, $results->total());
        $this->assertCount(25, $results->items());

        $page->trialBalanceSearch = 'Cash';
        $page->trialBalanceAccountTypeFilter = ChartOfAccount::TYPE_EXPENSE;
        $page->updatedTrialBalancePerPage(100);
        $page->clearTrialBalanceFilters();

        $this->assertSame('', $page->trialBalanceSearch);
        $this->assertSame('', $page->trialBalanceAccountTypeFilter);
        $this->assertSame(10, $page->trialBalancePerPage);
    }

    public function test_trial_balance_requires_a_valid_as_of_date(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();
        $page->reportAsOfDate = 'not-a-date';

        $this->assertPageValidationError(
            fn () => $page->generateTrialBalance(app(\App\Services\TrialBalanceService::class)),
            'reportAsOfDate',
        );
    }

    public function test_income_statement_rejects_a_reversed_date_range(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();
        $page->reportFromDate = '2026-12-10';
        $page->reportToDate = '2026-12-09';

        $this->assertPageValidationError(
            fn () => $page->generateIncomeStatement(app(\App\Services\IncomeStatementService::class)),
            'reportToDate',
        );
    }

    public function test_cash_flow_statement_rejects_a_reversed_date_range(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();
        $page->reportFromDate = '2026-12-10';
        $page->reportToDate = '2026-12-09';

        $this->assertPageValidationError(
            fn () => $page->generateCashFlowStatement(app(\App\Services\CashFlowStatementService::class)),
            'reportToDate',
        );
    }

    public function test_selected_report_rejects_an_unknown_report_type(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();
        $page->reportType = 'unknown_report';

        $this->assertPageValidationError(
            fn () => $page->generateSelectedReport(
                app(\App\Services\GeneralLedgerService::class),
                app(\App\Services\TrialBalanceService::class),
                app(\App\Services\IncomeStatementService::class),
                app(\App\Services\BalanceSheetService::class),
                app(\App\Services\CashFlowStatementService::class),
            ),
            'reportType',
        );
    }

    public function test_balance_sheet_requires_a_valid_as_of_date(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:FinanceReport',
        ]);

        $page = $this->makeFinancePage();
        $page->reportAsOfDate = '';

        $this->assertPageValidationError(
            fn () => $page->generateBalanceSheet(app(\App\Services\BalanceSheetService::class)),
            'reportAsOfDate',
        );
    }

    public function test_financial_reports_form_only_shows_fields_for_selected_report_type(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        $component = Livewire::test(FinanceManagement::class)
            ->set('activeTab', 'financial-reports');

        // Trial Balance: as-of date and optional fiscal year.
        $component
            ->set('reportType', 'trial_balance')
            ->assertSee('As of Date')
            ->assertSee('Fiscal Year (Optional)')
            ->assertDontSee('From Date')
            ->assertDontSee('Select Account');

        // General Ledger: period, account and optional fiscal year.
        $component
            ->set('reportType', 'general_ledger')
            ->assertSee('From Date')
            ->assertSee('To Date')
            ->assertSee('Select Account')
            ->assertSee('Fiscal Year (Optional)')
            ->assertDontSee('As of Date');

        // Income Statement: period and optional fiscal year only.
        $component
            ->set('reportType', 'income_statement')
            ->assertSee('From Date')
            ->assertSee('To Date')
            ->assertSee('Fiscal Year (Optional)')
            ->assertDontSee('As of Date')
            ->assertDontSee('Select Account');

        // Balance Sheet: as-of date; no fiscal-year filter.
        $component
            ->set('reportType', 'balance_sheet')
            ->assertSee('As of Date')
            ->assertDontSee('From Date')
            ->assertDontSee('To Date')
            ->assertDontSee('Fiscal Year (Optional)')
            ->assertDontSee('Select Account');

        // Cash Flow: period and optional fiscal year; no account selector.
        $component
            ->set('reportType', 'cash_flow')
            ->assertSee('From Date')
            ->assertSee('To Date')
            ->assertSee('Fiscal Year (Optional)')
            ->assertDontSee('As of Date')
            ->assertDontSee('Select Account');
    }

    public function test_selected_report_generates_each_report_and_opens_its_dedicated_tab(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        $account = $this->makePostableAccount();
        $today = now()->toDateString();

        $component = Livewire::test(FinanceManagement::class)
            ->set('reportFromDate', $today)
            ->set('reportToDate', $today)
            ->set('reportAsOfDate', $today)
            ->set('selectedAccountId', $account->id);

        // General Ledger.
        $component
            ->set('reportType', 'general_ledger')
            ->call('generateSelectedReport')
            ->assertSet('activeTab', 'general-ledger')
            ->assertSet('reportType', 'general_ledger');

        // Trial Balance.
        $component
            ->set('reportType', 'trial_balance')
            ->call('generateSelectedReport')
            ->assertSet('activeTab', 'trial-balance')
            ->assertSet('reportType', 'trial_balance');

        // Income Statement.
        $component
            ->set('reportType', 'income_statement')
            ->call('generateSelectedReport')
            ->assertSet('activeTab', 'income-statement')
            ->assertSet('reportType', 'income_statement');

        // Balance Sheet.
        $component
            ->set('reportType', 'balance_sheet')
            ->call('generateSelectedReport')
            ->assertSet('activeTab', 'balance-sheet')
            ->assertSet('reportType', 'balance_sheet');

        // Cash Flow Statement.
        $component
            ->set('reportType', 'cash_flow')
            ->call('generateSelectedReport')
            ->assertSet('activeTab', 'cash-flow')
            ->assertSet('reportType', 'cash_flow');
    }

    public function test_unknown_journal_line_index_is_ignored(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Create:JournalEntry',
        ]);

        $page = $this->makeFinancePage();
        $page->removeJournalLine(99);

        $this->assertCount(2, $page->journalData['lines']);
    }
    public function test_opening_reversal_form_requires_reverse_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
        ]);

        $this->assertPageMethodForbidden('openReversalForm', [1]);
    }

    public function test_authorized_user_can_open_and_cancel_reversal_form(): void
    {
        $user = $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Reverse:JournalEntry',
        ]);

        $entry = $this->makePostedJournalForReversal($user);
        $page = $this->makeFinancePage();

        $page->openReversalForm($entry->id);

        $this->assertSame($entry->id, $page->reversingJournalEntryId);
        $this->assertSame('journal-entries', $page->activeTab);
        $this->assertSame('', $page->reversalData['reason']);

        $page->cancelReversal();

        $this->assertNull($page->reversingJournalEntryId);
        $this->assertSame('', $page->reversalData['reason']);
    }

    public function test_reversal_form_requires_a_reason(): void
    {
        $user = $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Reverse:JournalEntry',
        ]);

        $entry = $this->makePostedJournalForReversal($user);
        $page = $this->makeFinancePage();

        $page->reversingJournalEntryId = $entry->id;
        $page->reversalData = [
            'entry_date' => now()->toDateString(),
            'reason' => '',
        ];

        $this->assertPageValidationError(
            fn () => $page->confirmReversal(app(JournalEntryService::class)),
            'reversalData.reason',
        );

        $this->assertSame(
            JournalEntry::STATUS_POSTED,
            $entry->fresh()->status,
        );
    }

    public function test_reversal_form_requires_a_valid_date(): void
    {
        $user = $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Reverse:JournalEntry',
        ]);

        $entry = $this->makePostedJournalForReversal($user);
        $page = $this->makeFinancePage();

        $page->reversingJournalEntryId = $entry->id;
        $page->reversalData = [
            'entry_date' => 'not-a-date',
            'reason' => 'Correcting an incorrect journal entry.',
        ];

        $this->assertPageValidationError(
            fn () => $page->confirmReversal(app(JournalEntryService::class)),
            'reversalData.entry_date',
        );

        $this->assertSame(
            JournalEntry::STATUS_POSTED,
            $entry->fresh()->status,
        );
    }

    public function test_confirm_reversal_creates_draft_and_preserves_original_posted_entry(): void
    {
        $user = $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Reverse:JournalEntry',
        ]);

        $entry = $this->makePostedJournalForReversal($user);
        $page = $this->makeFinancePage();

        $reason = 'Correction of an incorrectly recorded transaction.';

        $page->reversingJournalEntryId = $entry->id;
        $page->reversalData = [
            'entry_date' => now()->toDateString(),
            'reason' => $reason,
        ];

        $page->confirmReversal(app(JournalEntryService::class));

        $reversal = JournalEntry::query()
            ->where('reversal_of_id', $entry->id)
            ->firstOrFail();

        $this->assertSame(JournalEntry::STATUS_DRAFT, $reversal->status);
        $this->assertSame($reason, $reversal->reversal_reason);
        $this->assertSame(
            JournalEntry::STATUS_POSTED,
            $entry->fresh()->status,
        );
        $this->assertNull($page->reversingJournalEntryId);
    }



    public function test_chart_of_account_can_be_deactivated_and_activated_with_audit_events(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        $account = $this->makePostableAccount();

        Livewire::test(FinanceManagement::class)
            ->call('toggleAccountStatus', $account->id)
            ->assertHasNoErrors();

        $this->assertFalse((bool) $account->fresh()->is_active);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.chart_of_account.deactivated',
            'module' => 'Finance Management',
            'status' => 'success',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
        ]);

        Livewire::test(FinanceManagement::class)
            ->call('toggleAccountStatus', $account->id)
            ->assertHasNoErrors();

        $this->assertTrue((bool) $account->fresh()->is_active);

        $this->assertDatabaseHas('audit_events', [
            'event' => 'finance.chart_of_account.activated',
            'module' => 'Finance Management',
            'status' => 'success',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
        ]);

        $this->assertSame('TEST-1000', $account->fresh()->code);
    }

    public function test_deactivating_chart_of_account_preserves_existing_journal_history(): void
    {
        $user = $this->makeUserWithPermissions($this->financePermissions());

        $account = $this->makePostableAccount();

        $contraAccount = ChartOfAccount::query()->create([
            'code' => 'TEST-2000',
            'name' => 'Test Equity Account',
            'account_type' => ChartOfAccount::TYPE_EQUITY,
            'is_group' => false,
            'is_active' => true,
        ]);

        $fiscalYear = FiscalYear::query()->create([
            'name' => 'COA Toggle FY '.$user->id,
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $user->id,
        ]);

        app(\App\Services\AccountingPeriodService::class)
            ->generateForFiscalYear($fiscalYear, $user);

        $entry = app(JournalEntryService::class)->createDraft($user, [
            'fiscal_year_id' => $fiscalYear->id,
            'entry_date' => now()->toDateString(),
            'description' => 'COA deactivation history preservation test',
            'reference' => 'COA-TOGGLE-'.$account->id,
            'lines' => [
                [
                    'chart_of_account_id' => $account->id,
                    'description' => 'Test debit line',
                    'debit' => '75.00',
                    'credit' => '0.00',
                ],
                [
                    'chart_of_account_id' => $contraAccount->id,
                    'description' => 'Test credit line',
                    'debit' => '0.00',
                    'credit' => '75.00',
                ],
            ],
        ]);

        $line = $entry->lines()
            ->where('chart_of_account_id', $account->id)
            ->firstOrFail();

        Livewire::test(FinanceManagement::class)
            ->call('toggleAccountStatus', $account->id)
            ->assertHasNoErrors();

        $this->assertFalse((bool) $account->fresh()->is_active);

        $this->assertDatabaseHas('chart_of_accounts', [
            'id' => $account->id,
            'code' => 'TEST-1000',
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('journal_entry_lines', [
            'id' => $line->id,
            'journal_entry_id' => $entry->id,
            'chart_of_account_id' => $account->id,
        ]);

        $this->assertDatabaseHas('journal_entries', [
            'id' => $entry->id,
            'status' => JournalEntry::STATUS_DRAFT,
        ]);
    }

    public function test_chart_of_account_status_toggle_requires_update_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:ChartOfAccount',
        ]);

        $account = $this->makePostableAccount();

        $this->assertPageMethodForbidden(
            'toggleAccountStatus',
            [$account->id],
        );

        $this->assertTrue((bool) $account->fresh()->is_active);

        $this->assertDatabaseMissing('audit_events', [
            'event' => 'finance.chart_of_account.deactivated',
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
        ]);
    }


    public function test_journal_entries_tab_shows_simple_transfer_and_advanced_journal_forms(): void
    {
        $this->makeUserWithPermissions($this->financePermissions());

        Livewire::test(FinanceManagement::class)
            ->call('setTab', 'journal-entries')
            ->assertSet('activeTab', 'journal-entries')
            ->assertSee('Simple Transfer')
            ->assertSee('From Account')
            ->assertSee('To Account')
            ->assertSee('Amount')
            ->assertSee('Save Transfer Draft')
            ->assertSee('Create Journal Entry Draft')
            ->assertSee('Journal Lines');
    }

    public function test_simple_transfer_creation_requires_create_journal_permission(): void
    {
        $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'ViewAny:JournalEntry',
        ]);

        $this->assertPageMethodForbidden(
            'saveTransferDraft',
            [app(JournalEntryService::class)],
        );
    }

    public function test_authorized_user_can_create_simple_transfer_draft(): void
    {
        $user = $this->makeUserWithPermissions([
            'ViewAny:FinanceManagement',
            'Create:JournalEntry',
        ]);

        $fiscalYear = FiscalYear::query()->create([
            'name' => 'Simple Transfer FY '.$user->id,
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'status' => FiscalYear::STATUS_OPEN,
            'created_by' => $user->id,
        ]);

        app(\App\Services\AccountingPeriodService::class)
            ->generateForFiscalYear($fiscalYear, $user);

        $fromAccount = ChartOfAccount::query()->create([
            'code' => 'TR-FROM-'.$user->id,
            'name' => 'Transfer From Cash',
            'account_type' => ChartOfAccount::TYPE_ASSET,
            'is_group' => false,
            'is_active' => true,
            'is_cash_account' => true,
        ]);

        $toAccount = ChartOfAccount::query()->create([
            'code' => 'TR-TO-'.$user->id,
            'name' => 'Transfer To Bank',
            'account_type' => ChartOfAccount::TYPE_ASSET,
            'is_group' => false,
            'is_active' => true,
            'is_cash_account' => true,
        ]);

        Livewire::test(FinanceManagement::class)
            ->set('transferData.fiscal_year_id', $fiscalYear->id)
            ->set('transferData.entry_date', now()->toDateString())
            ->set('transferData.from_account_id', $fromAccount->id)
            ->set('transferData.to_account_id', $toAccount->id)
            ->set('transferData.amount', '250.00')
            ->set('transferData.description', 'Cash transferred to bank')
            ->call('saveTransferDraft')
            ->assertHasNoErrors();

        $entry = JournalEntry::query()
            ->where('description', 'Cash transferred to bank')
            ->where('created_by', $user->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(JournalEntry::STATUS_DRAFT, $entry->status);
        $this->assertStringStartsWith('TR-', $entry->reference);

        $lines = $entry->lines()->orderBy('id')->get();

        $this->assertCount(2, $lines);

        $debitLine = $lines->firstWhere('chart_of_account_id', $toAccount->id);
        $creditLine = $lines->firstWhere('chart_of_account_id', $fromAccount->id);

        $this->assertNotNull($debitLine);
        $this->assertNotNull($creditLine);

        $this->assertEquals('250.00', (string) $debitLine->debit);
        $this->assertEquals('0.00', (string) $debitLine->credit);
        $this->assertEquals('0.00', (string) $creditLine->debit);
        $this->assertEquals('250.00', (string) $creditLine->credit);

        $this->assertEquals(
            (string) $debitLine->debit,
            (string) $creditLine->credit,
        );
    }

}
