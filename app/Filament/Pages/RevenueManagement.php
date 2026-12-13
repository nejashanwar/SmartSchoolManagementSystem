<?php

namespace App\Filament\Pages;

use App\Models\CostCenter;
use App\Models\FinanceRevenue;
use App\Models\Grant;
use App\Models\GrantTransaction;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Services\FinanceRevenueService;
use App\Services\GrantService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use BackedEnum;
use UnitEnum;

class RevenueManagement extends Page
{
    protected string $view = 'filament.pages.revenue-management';

    protected static string|UnitEnum|null $navigationGroup = 'Finance Management';

    protected static ?string $navigationLabel = 'Revenue Management';

    protected static ?string $title = 'Revenue Management';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    public string $activeTab = 'revenue';

    public array $revenueData = [];

    public array $grantData = [];

    public array $receiptData = [];

    public array $recognitionData = [];

    public string $revenueSearch = '';
    public string $revenueCategoryFilter = '';
    public string $revenueStatusFilter = '';
    public string $grantSearch = '';
    public string $grantTypeFilter = '';
    public string $grantStatusFilter = '';

    public function clearRevenueFilters(): void
    {
        $this->authorizeFinanceAccess();
        $this->reset('revenueSearch', 'revenueCategoryFilter', 'revenueStatusFilter');
    }

    public function clearGrantFilters(): void
    {
        $this->authorizeFinanceAccess();
        $this->reset('grantSearch', 'grantTypeFilter', 'grantStatusFilter');
    }

    public function mount(): void
    {
        $this->authorizeFinanceAccess();
        $this->resetRevenueForm();
        $this->resetGrantForm();
        $this->resetReceiptForm();
        $this->resetRecognitionForm();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:FinanceManagement') ?? false;
    }

    public function setTab(string $tab): void
    {
        $this->authorizeFinanceAccess();

        abort_unless(in_array($tab, ['revenue', 'grants'], true), 404);
        $this->activeTab = $tab;
    }

    public function resetRevenueForm(): void
    {
        $this->authorizeFinanceAccess();

        $this->revenueData = [
            'category' => 'rental',
            'description' => '',
            'payer_name' => '',
            'reference_number' => '',
            'revenue_date' => now()->toDateString(),
            'amount' => '',
            'payment_method' => 'cash',
            'cash_account_id' => '',
            'cost_center_id' => '',
            'notes' => '',
        ];
    }

    public function createRevenueDraft(): void
    {
        $this->authorizeFinanceAccess();

        $record = $this->withFormValidation('revenueData', fn () =>
            app(FinanceRevenueService::class)->createDraft($this->actor(), $this->revenueData)
        );

        if (! $record) {
            return;
        }

        $this->resetRevenueForm();

        Notification::make()
            ->title('Revenue draft created')
            ->body("{$record->revenue_number} saved. It is not yet posted to the accounts.")
            ->success()
            ->send();
    }

    public function submitRevenueForAccounting(int $revenueId): void
    {
        $this->authorizeFinanceAccess();

        $this->withActionValidation(function () use ($revenueId) {
            $record = FinanceRevenue::query()->findOrFail($revenueId);
            app(FinanceRevenueService::class)->confirm($record, $this->actor());

            Notification::make()
                ->title('Revenue journal draft created')
                ->body('Awaiting accounting approval and posting. Revenue is confirmed only after the journal is posted.')
                ->success()
                ->send();
        });
    }

    public function resetGrantForm(): void
    {
        $this->authorizeFinanceAccess();

        $this->grantData = [
            'grantor_name' => '',
            'title' => '',
            'grant_type' => 'unrestricted',
            'conditions' => '',
            'approved_amount' => '',
            'agreement_date' => now()->toDateString(),
            'start_date' => now()->toDateString(),
            'end_date' => '',
            'cost_center_id' => '',
            'notes' => '',
        ];
    }

    public function createGrantDraft(): void
    {
        $this->authorizeFinanceAccess();

        $grant = $this->withFormValidation('grantData', fn () =>
            app(GrantService::class)->createDraft($this->actor(), $this->grantData)
        );

        if (! $grant) {
            return;
        }

        $this->resetGrantForm();

        Notification::make()
            ->title('Grant registered')
            ->body("Grant {$grant->grant_number} saved as draft. Activate it before recording receipts.")
            ->success()
            ->send();
    }

    public function activateGrant(int $grantId): void
    {
        $this->authorizeFinanceAccess();

        $this->withActionValidation(function () use ($grantId) {
            $grant = Grant::query()->findOrFail($grantId);
            app(GrantService::class)->activate($grant, $this->actor());

            Notification::make()
                ->title('Grant activated')
                ->body('The grant is active. You can now record grant receipts.')
                ->success()
                ->send();
        });
    }

    public function resetReceiptForm(): void
    {
        $this->authorizeFinanceAccess();

        $this->receiptData = [
            'grant_id' => '',
            'transaction_date' => now()->toDateString(),
            'amount' => '',
            'cash_account_id' => '',
            'reference_number' => '',
            'description' => '',
        ];
    }

    public function createGrantReceiptDraft(): void
    {
        $this->authorizeFinanceAccess();

        $transaction = $this->withFormValidation('receiptData', fn () =>
            app(GrantService::class)->createReceiptDraft($this->actor(), $this->receiptData)
        );

        if (! $transaction) {
            return;
        }

        $this->resetReceiptForm();

        Notification::make()
            ->title('Grant receipt draft created')
            ->body("{$transaction->transaction_number} saved. Submit it for accounting approval and posting.")
            ->success()
            ->send();
    }

    public function resetRecognitionForm(): void
    {
        $this->authorizeFinanceAccess();

        $this->recognitionData = [
            'grant_id' => '',
            'transaction_date' => now()->toDateString(),
            'amount' => '',
            'reference_number' => '',
            'description' => '',
        ];
    }

    public function createGrantRecognitionDraft(): void
    {
        $this->authorizeFinanceAccess();

        $transaction = $this->withFormValidation('recognitionData', function () {
            $grant = Grant::query()->findOrFail($this->recognitionData['grant_id'] ?? 0);

            return app(GrantService::class)->createRecognitionDraft(
                $grant,
                $this->actor(),
                [
                    'transaction_date' => $this->recognitionData['transaction_date'] ?? null,
                    'amount' => $this->recognitionData['amount'] ?? null,
                    'reference_number' => $this->recognitionData['reference_number'] ?? null,
                    'description' => $this->recognitionData['description'] ?? null,
                ],
            );
        });

        if (! $transaction) {
            return;
        }

        $this->resetRecognitionForm();

        Notification::make()
            ->title('Grant recognition draft created')
            ->body("{$transaction->transaction_number} saved. Deferred grant liability and recognized income change only after journal posting.")
            ->success()
            ->send();
    }

    public function submitGrantTransaction(int $transactionId): void
    {
        $this->authorizeFinanceAccess();

        $this->withActionValidation(function () use ($transactionId) {
            $transaction = GrantTransaction::query()->findOrFail($transactionId);

            app(GrantService::class)->confirmTransaction(
                $transaction,
                $this->actor(),
            );

            Notification::make()
                ->title('Grant journal draft created')
                ->body('The transaction is awaiting accounting approval and posting. Grant balances change only after posting.')
                ->success()
                ->send();
        });
    }

    public function revenueStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $stats = FinanceRevenue::query()
            ->selectRaw('COUNT(*) as total_records')
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_records")
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_records")
            ->selectRaw("SUM(CASE WHEN status = 'pending_accounting' THEN 1 ELSE 0 END) as pending_records")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'confirmed' THEN amount ELSE 0 END), 0) as confirmed_amount")
            ->first();

        return [
            'total_records' => (int) ($stats->total_records ?? 0),
            'confirmed_records' => (int) ($stats->confirmed_records ?? 0),
            'draft_records' => (int) ($stats->draft_records ?? 0),
            'pending_records' => (int) ($stats->pending_records ?? 0),
            'confirmed_amount' => (float) ($stats->confirmed_amount ?? 0),
        ];
    }

    public function revenues(): Collection
    {
        $this->authorizeFinanceAccess();

        return FinanceRevenue::query()
            ->with(['cashAccount', 'revenueAccount', 'costCenter', 'journalEntry'])
            ->latest('id')->limit(200)->get()
            ->filter(function (FinanceRevenue $record): bool {
                $search = mb_strtolower(trim($this->revenueSearch));

                return ($search === ''
                        || str_contains(mb_strtolower(implode(' ', [
                            $record->revenue_number,
                            $record->payer_name,
                            $record->description,
                        ])), $search))
                    && ($this->revenueCategoryFilter === ''
                        || $record->category === $this->revenueCategoryFilter)
                    && ($this->revenueStatusFilter === ''
                        || $record->status === $this->revenueStatusFilter);
            })->values();
    }

    public function grantStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $grantStats = Grant::query()
            ->selectRaw('COUNT(*) as total_grants')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_grants")
            ->selectRaw('COALESCE(SUM(approved_amount), 0) as approved_amount')
            ->first();

        $transactionStats = GrantTransaction::query()
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' AND transaction_type = 'receipt' THEN 1 ELSE 0 END) as confirmed_receipts")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'confirmed' AND transaction_type = 'receipt' THEN amount ELSE 0 END), 0) as received_amount")
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' AND transaction_type = 'recognition' THEN 1 ELSE 0 END) as confirmed_recognitions")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'confirmed' AND transaction_type = 'recognition' THEN amount ELSE 0 END), 0) as recognized_amount")
            ->selectRaw("SUM(CASE WHEN status = 'pending_accounting' THEN 1 ELSE 0 END) as pending_transactions")
            ->first();

        return [
            'total_grants' => (int) ($grantStats->total_grants ?? 0),
            'active_grants' => (int) ($grantStats->active_grants ?? 0),
            'approved_amount' => (float) ($grantStats->approved_amount ?? 0),
            'confirmed_receipts' => (int) ($transactionStats->confirmed_receipts ?? 0),
            'received_amount' => (float) ($transactionStats->received_amount ?? 0),
            'confirmed_recognitions' => (int) ($transactionStats->confirmed_recognitions ?? 0),
            'recognized_amount' => (float) ($transactionStats->recognized_amount ?? 0),
            'pending_transactions' => (int) ($transactionStats->pending_transactions ?? 0),
        ];
    }

    public function grants(): Collection
    {
        $this->authorizeFinanceAccess();

        return Grant::query()
            ->with(['costCenter', 'transactions.journalEntry', 'transactions.cashAccount'])
            ->latest('id')->limit(200)->get()
            ->filter(function (Grant $record): bool {
                $search = mb_strtolower(trim($this->grantSearch));

                return ($search === ''
                        || str_contains(mb_strtolower(implode(' ', [
                            $record->grant_number,
                            $record->grantor_name,
                            $record->title,
                        ])), $search))
                    && ($this->grantTypeFilter === ''
                        || $record->grant_type === $this->grantTypeFilter)
                    && ($this->grantStatusFilter === ''
                        || $record->status === $this->grantStatusFilter);
            })->values();
    }

    public function activeGrants(): Collection
    {
        $this->authorizeFinanceAccess();

        return Grant::query()
            ->where('status', 'active')
            ->orderBy('grant_number')
            ->get(['id', 'grant_number', 'grantor_name', 'title', 'grant_type', 'approved_amount', 'received_amount', 'recognized_amount']);
    }

    public function cashAccounts(): Collection
    {
        $this->authorizeFinanceAccess();

        return ChartOfAccount::query()
            ->whereIn('code', ['1010', '1020', '1030'])
            ->where('is_active', true)
            ->where('is_cash_account', true)
            ->orderBy('code')->get();
    }

    public function costCenters(): Collection
    {
        $this->authorizeFinanceAccess();

        return CostCenter::query()
            ->where('is_active', true)
            ->orderBy('name')->get(['id', 'code', 'name']);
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
        abort_unless(auth()->user()?->can('ViewAny:FinanceManagement') ?? false, 403);
    }

    private function actor(): User
    {
        return auth()->user();
    }
}
