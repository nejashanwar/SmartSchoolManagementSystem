<?php

namespace App\Filament\Pages;

use App\Models\ChartOfAccount;
use App\Models\Loan;
use App\Models\LoanDisbursement;
use App\Models\LoanRepayment;
use App\Models\User;
use App\Services\LoanService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use UnitEnum;
use BackedEnum;

class LoanManagement extends Page
{
    protected string $view = 'filament.pages.loan-management';

    protected static string|UnitEnum|null $navigationGroup = 'Finance Management';

    protected static ?string $navigationLabel = 'Loan Management';

    protected static ?string $title = 'Loan Management';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    public string $activeTab = 'registration';

    public array $loanData = [];

    public array $disbursementData = [];

    public array $repaymentData = [];

    public string $loanSearch = '';
    public string $loanStatusFilter = '';
    public string $loanInterestFilter = '';

    public function clearLoanFilters(): void
    {
        $this->authorizeFinanceAccess();
        $this->reset('loanSearch', 'loanStatusFilter', 'loanInterestFilter');
    }

    public function mount(): void
    {
        $this->authorizeFinanceAccess();

        $this->resetLoanForm();
        $this->resetDisbursementForm();
        $this->resetRepaymentForm();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:FinanceManagement') ?? false;
    }

    public function setTab(string $tab): void
    {
        $this->authorizeFinanceAccess();

        abort_unless(
            in_array($tab, ['registration', 'disbursement', 'repayment'], true),
            404,
        );

        $this->activeTab = $tab;
    }

    public function resetLoanForm(): void
    {
        $this->authorizeFinanceAccess();

        $this->loanData = [
            'lender_name' => '',
            'agreement_reference' => '',
            'principal_amount' => '',
            'interest_type' => 'none',
            'interest_rate' => '0',
            'interest_method' => 'simple',
            'agreement_date' => now()->toDateString(),
            'first_repayment_date' => '',
            'maturity_date' => '',
            'terms' => '',
            'notes' => '',
        ];
    }

    public function createLoanDraft(): void
    {
        $this->authorizeFinanceAccess();

        $loan = $this->withFormValidation('loanData', fn () =>
            app(LoanService::class)->createDraft($this->actor(), $this->loanData)
        );

        if (! $loan) {
            return;
        }

        $this->resetLoanForm();

        Notification::make()
            ->title('Loan agreement registered')
            ->body("{$loan->loan_number} saved as draft. Activate the agreement before recording disbursements.")
            ->success()
            ->send();
    }

    public function activateLoan(int $loanId): void
    {
        $this->authorizeFinanceAccess();

        $this->withActionValidation(function () use ($loanId) {
            $loan = Loan::query()->findOrFail($loanId);
            app(LoanService::class)->activate($loan, $this->actor());

            Notification::make()
                ->title('Loan activated')
                ->body('The loan agreement is active and can now receive disbursements.')
                ->success()
                ->send();
        });
    }

    public function resetDisbursementForm(): void
    {
        $this->authorizeFinanceAccess();

        $this->disbursementData = [
            'loan_id' => '',
            'disbursement_date' => now()->toDateString(),
            'amount' => '',
            'cash_account_id' => '',
            'reference_number' => '',
            'notes' => '',
        ];
    }

    public function createDisbursementDraft(): void
    {
        $this->authorizeFinanceAccess();

        $record = $this->withFormValidation('disbursementData', fn () =>
            app(LoanService::class)->createDisbursementDraft(
                $this->actor(),
                $this->disbursementData,
            )
        );

        if (! $record) {
            return;
        }

        $this->resetDisbursementForm();

        Notification::make()
            ->title('Disbursement draft created')
            ->body("{$record->disbursement_number} saved. It is reserved against the loan principal but does not change posted balances yet.")
            ->success()
            ->send();
    }

    public function submitDisbursement(int $disbursementId): void
    {
        $this->authorizeFinanceAccess();

        $this->withActionValidation(function () use ($disbursementId) {
            $record = LoanDisbursement::query()->findOrFail($disbursementId);

            app(LoanService::class)->confirmDisbursement(
                $record,
                $this->actor(),
            );

            Notification::make()
                ->title('Disbursement journal draft created')
                ->body('Awaiting accounting approval and posting. The loan balance changes only after the journal is posted.')
                ->success()
                ->send();
        });
    }

    public function resetRepaymentForm(): void
    {
        $this->authorizeFinanceAccess();

        $this->repaymentData = [
            'loan_id' => '',
            'repayment_date' => now()->toDateString(),
            'principal_amount' => '',
            'interest_amount' => '0.00',
            'other_charges' => '0.00',
            'cash_account_id' => '',
            'reference_number' => '',
            'notes' => '',
        ];
    }

    public function createRepaymentDraft(): void
    {
        $this->authorizeFinanceAccess();

        $record = $this->withFormValidation('repaymentData', fn () =>
            app(LoanService::class)->createRepaymentDraft(
                $this->actor(),
                $this->repaymentData,
            )
        );

        if (! $record) {
            return;
        }

        $this->resetRepaymentForm();

        Notification::make()
            ->title('Repayment draft created')
            ->body("{$record->repayment_number} saved. Principal and interest are tracked separately; the outstanding balance changes only after journal posting.")
            ->success()
            ->send();
    }

    public function submitRepayment(int $repaymentId): void
    {
        $this->authorizeFinanceAccess();

        $this->withActionValidation(function () use ($repaymentId) {
            $record = LoanRepayment::query()->findOrFail($repaymentId);

            app(LoanService::class)->confirmRepayment(
                $record,
                $this->actor(),
            );

            Notification::make()
                ->title('Repayment journal draft created')
                ->body('Awaiting accounting approval and posting. Principal and interest are recorded in separate accounting lines.')
                ->success()
                ->send();
        });
    }

    public function loanStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $loanStats = Loan::query()
            ->selectRaw('COUNT(*) as total_loans')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_loans")
            ->first();

        $disbursementStats = LoanDisbursement::query()
            ->where('status', 'confirmed')
            ->selectRaw('COALESCE(SUM(amount), 0) as total_disbursed')
            ->first();

        $repaymentStats = LoanRepayment::query()
            ->where('status', 'confirmed')
            ->selectRaw('COALESCE(SUM(principal_amount), 0) as principal_repaid')
            ->selectRaw('COALESCE(SUM(interest_amount), 0) as interest_paid')
            ->selectRaw('COUNT(*) as confirmed_repayments')
            ->first();

        $totalDisbursed = (float) ($disbursementStats->total_disbursed ?? 0);
        $principalRepaid = (float) ($repaymentStats->principal_repaid ?? 0);

        return [
            'total_loans' => (int) ($loanStats->total_loans ?? 0),
            'active_loans' => (int) ($loanStats->active_loans ?? 0),
            'total_disbursed' => $totalDisbursed,
            'principal_repaid' => $principalRepaid,
            'outstanding_principal' => max(0, $totalDisbursed - $principalRepaid),
            'interest_paid' => (float) ($repaymentStats->interest_paid ?? 0),
            'confirmed_repayments' => (int) ($repaymentStats->confirmed_repayments ?? 0),
        ];
    }


    public function loanRegistrationStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $stats = Loan::query()
            ->selectRaw('COUNT(*) as total_loans')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_loans")
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_loans")
            ->selectRaw('COALESCE(SUM(principal_amount), 0) as total_principal')
            ->first();

        return [
            'total_loans' => (int) ($stats->total_loans ?? 0),
            'active_loans' => (int) ($stats->active_loans ?? 0),
            'draft_loans' => (int) ($stats->draft_loans ?? 0),
            'total_principal' => (float) ($stats->total_principal ?? 0),
        ];
    }

    public function loanDisbursementStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $stats = LoanDisbursement::query()
            ->selectRaw('COUNT(*) as total_records')
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_records")
            ->selectRaw("SUM(CASE WHEN status = 'pending_accounting' THEN 1 ELSE 0 END) as pending_records")
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_records")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END), 0) as confirmed_amount")
            ->first();

        return [
            'total_records' => (int) ($stats->total_records ?? 0),
            'confirmed_records' => (int) ($stats->confirmed_records ?? 0),
            'pending_records' => (int) ($stats->pending_records ?? 0),
            'draft_records' => (int) ($stats->draft_records ?? 0),
            'confirmed_amount' => (float) ($stats->confirmed_amount ?? 0),
        ];
    }

    public function loanRepaymentStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $stats = LoanRepayment::query()
            ->selectRaw('COUNT(*) as total_records')
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_records")
            ->selectRaw("SUM(CASE WHEN status = 'pending_accounting' THEN 1 ELSE 0 END) as pending_records")
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_records")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'confirmed' THEN principal_amount ELSE 0 END), 0) as principal_repaid")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'confirmed' THEN interest_amount ELSE 0 END), 0) as interest_paid")
            ->first();

        return [
            'total_records' => (int) ($stats->total_records ?? 0),
            'confirmed_records' => (int) ($stats->confirmed_records ?? 0),
            'pending_records' => (int) ($stats->pending_records ?? 0),
            'draft_records' => (int) ($stats->draft_records ?? 0),
            'principal_repaid' => (float) ($stats->principal_repaid ?? 0),
            'interest_paid' => (float) ($stats->interest_paid ?? 0),
        ];
    }

    public function loans(): Collection
    {
        $this->authorizeFinanceAccess();

        return Loan::query()
            ->with([
                'liabilityAccount',
                'disbursements.cashAccount',
                'disbursements.journalEntry',
                'repayments.cashAccount',
                'repayments.journalEntry',
            ])
            ->latest('id')
            ->limit(200)
            ->get()
            ->filter(function (Loan $record): bool {
                $search = mb_strtolower(trim($this->loanSearch));

                return ($search === ''
                        || str_contains(mb_strtolower($record->loan_number . ' ' . $record->lender_name), $search))
                    && ($this->loanStatusFilter === ''
                        || $record->status === $this->loanStatusFilter)
                    && ($this->loanInterestFilter === ''
                        || $record->interest_type === $this->loanInterestFilter);
            })->values();
    }

    public function activeLoans(): Collection
    {
        $this->authorizeFinanceAccess();

        return Loan::query()
            ->where('status', 'active')
            ->orderBy('loan_number')
            ->get([
                'id',
                'loan_number',
                'lender_name',
                'principal_amount',
                'interest_type',
                'status',
            ]);
    }

    public function cashAccounts(): Collection
    {
        $this->authorizeFinanceAccess();

        return ChartOfAccount::query()
            ->where('is_cash_account', true)
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'name']);
    }


    private function withFormValidation(string $prefix, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $key = str_starts_with($field, $prefix . '.')
                    ? $field
                    : $prefix . '.' . $field;

                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            Notification::make()
                ->title('Please correct the highlighted fields')
                ->body(collect($exception->errors())->flatten()->first() ?? 'The submitted information is invalid.')
                ->danger()
                ->send();

            return null;
        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Unable to save the record')
                ->body('An unexpected error occurred. Check the application log or contact the system administrator.')
                ->danger()
                ->send();

            return null;
        }
    }

    private function withActionValidation(callable $callback): void
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Action could not be completed')
                ->body(collect($exception->errors())->flatten()->first() ?? 'The requested action is not valid.')
                ->danger()
                ->send();
        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Action failed')
                ->body('An unexpected error occurred. Check the application log.')
                ->danger()
                ->send();
        }
    }

    private function authorizeFinanceAccess(): void
    {
        abort_unless(
            auth()->user()?->can('ViewAny:FinanceManagement') ?? false,
            403,
        );
    }

    private function actor(): User
    {
        return auth()->user();
    }
}
