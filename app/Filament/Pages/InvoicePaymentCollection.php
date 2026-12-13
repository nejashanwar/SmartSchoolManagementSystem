<?php

namespace App\Filament\Pages;

use App\Models\CostCenter;
use App\Models\FinanceInvoice;
use App\Models\FinancePayment;
use App\Models\FinanceReceipt;
use App\Models\ChartOfAccount;
use App\Models\Student;
use App\Models\User;
use App\Services\FinanceInvoiceService;
use App\Services\FinancePaymentService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class InvoicePaymentCollection extends Page
{
    protected string $view = 'filament.pages.invoice-payment-collection';

    protected static ?string $slug = 'invoice-payment-collection';

    protected static string|UnitEnum|null $navigationGroup = 'Finance Management';

    protected static ?string $navigationLabel = 'Invoice & Payment Collection';

    protected static ?int $navigationSort = 4;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-receipt-percent';

    public string $activeTab = 'invoice-management';

    public array $invoiceData = [];

    public array $paymentData = [];

    public string $invoiceSearch = '';
    public string $invoiceTypeFilter = '';
    public string $invoiceStatusFilter = '';
    public string $paymentSearch = '';
    public string $paymentMethodFilter = '';
    public string $paymentStatusFilter = '';
    public string $outstandingSearch = '';

    public string $receiptSearch = '';
    public string $receiptPaymentMethodFilter = '';
    public string $receiptPaymentStatusFilter = '';
    public string $receiptDateFrom = '';
    public string $receiptDateTo = '';

    public string $outstandingCategoryFilter = '';
    public string $outstandingDueStatusFilter = '';
    public string $outstandingInvoiceDateFrom = '';
    public string $outstandingInvoiceDateTo = '';
    public string $outstandingDueDateFrom = '';
    public string $outstandingDueDateTo = '';

    public function clearInvoiceFilters(): void
    {
        $this->authorizeFinanceAccess();
        $this->reset('invoiceSearch', 'invoiceTypeFilter', 'invoiceStatusFilter');
    }

    public function clearPaymentFilters(): void
    {
        $this->authorizeFinanceAccess();
        $this->reset('paymentSearch', 'paymentMethodFilter', 'paymentStatusFilter');
    }

    public function clearReceiptFilters(): void
    {
        $this->authorizeFinanceAccess();

        $this->reset(
            'receiptSearch',
            'receiptPaymentMethodFilter',
            'receiptPaymentStatusFilter',
            'receiptDateFrom',
            'receiptDateTo',
        );
    }

    public function clearOutstandingFilters(): void
    {
        $this->authorizeFinanceAccess();

        $this->reset(
            'outstandingSearch',
            'outstandingCategoryFilter',
            'outstandingDueStatusFilter',
            'outstandingInvoiceDateFrom',
            'outstandingInvoiceDateTo',
            'outstandingDueDateFrom',
            'outstandingDueDateTo',
        );
    }

    public function mount(): void
    {
        $this->authorizeFinanceAccess();

        $this->invoiceData = [
            'invoice_type' => 'rental',
            'student_id' => '',
            'customer_name' => '',
            'customer_contact' => '',
            'invoice_date' => now()->toDateString(),
            'due_date' => '',
            'notes' => '',
            'items' => [
                [
                    'description' => '',
                    'quantity' => '1.000',
                    'unit_price' => '0.00',
                    'cost_center_id' => '',
                ],
            ],
        ];

        $this->resetPaymentForm();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('ViewAny:FinanceManagement') ?? false;
    }

    public function setTab(string $tab): void
    {
        $this->authorizeFinanceAccess();

        $allowedTabs = [
            'invoice-management',
            'receipt-management',
            'payment-collection',
            'outstanding-balances',
        ];

        if (in_array($tab, $allowedTabs, true)) {
            $this->activeTab = $tab;
        }
    }

    public function addInvoiceItem(): void
    {
        $this->authorizeFinanceAccess();

        if (count($this->invoiceData['items'] ?? []) >= 100) {
            Notification::make()
                ->title('Invoice item limit reached')
                ->warning()
                ->send();

            return;
        }

        $this->invoiceData['items'][] = [
            'description' => '',
            'quantity' => '1.000',
            'unit_price' => '0.00',
            'cost_center_id' => '',
        ];
    }

    public function removeInvoiceItem(int $index): void
    {
        $this->authorizeFinanceAccess();

        if (count($this->invoiceData['items'] ?? []) <= 1) {
            return;
        }

        unset($this->invoiceData['items'][$index]);
        $this->invoiceData['items'] = array_values($this->invoiceData['items']);
    }


    public function createInvoiceDraft(): void
    {
        $record = $this->withFormValidation('invoiceData', function () {
            $this->authorizeFinanceAccess();

            $data = $this->invoiceData;
            $data['student_id'] = empty($data['student_id']) ? null : $data['student_id'];
            $data['due_date'] = empty($data['due_date']) ? null : $data['due_date'];

            foreach ($data['items'] ?? [] as $index => $item) {
                $data['items'][$index]['cost_center_id'] =
                    empty($item['cost_center_id']) ? null : $item['cost_center_id'];
            }

            return app(FinanceInvoiceService::class)->createDraft(
                $this->actor(),
                $data,
            );
        });

        if (! $record) {
            return;
        }

        $this->resetInvoiceForm();

        Notification::make()
            ->title('Invoice draft created successfully')
            ->body('The invoice is saved as a draft. It has not yet been issued or posted to the accounts.')
            ->success()
            ->send();
    }


    public function issueInvoice(int $invoiceId): void
    {
        $this->withActionValidation(function () use ($invoiceId): void {
            $this->authorizeFinanceAccess();

            $invoice = FinanceInvoice::query()->findOrFail($invoiceId);

            app(FinanceInvoiceService::class)->confirm(
                $invoice,
                $this->actor(),
            );

            Notification::make()
                ->title('Invoice submitted for accounting')
                ->body('An accounting journal draft was created. The invoice becomes issued only after that journal is approved and posted.')
                ->success()
                ->send();
        });
    }

    public function addPaymentAllocation(): void
    {
        $this->authorizeFinanceAccess();

        if (count($this->paymentData['allocations'] ?? []) >= 100) {
            Notification::make()
                ->title('Payment allocation limit reached')
                ->body('A single payment can be allocated to a maximum of 100 invoices.')
                ->warning()
                ->send();

            return;
        }

        $this->paymentData['allocations'][] = [
            'finance_invoice_id' => '',
            'amount' => '',
        ];
    }

    public function removePaymentAllocation(int $index): void
    {
        $this->authorizeFinanceAccess();

        if (count($this->paymentData['allocations'] ?? []) <= 1) {
            return;
        }

        unset($this->paymentData['allocations'][$index]);
        $this->paymentData['allocations'] = array_values(
            $this->paymentData['allocations']
        );
    }


    public function createPaymentDraft(): void
    {
        $payment = $this->withFormValidation('paymentData', function () {
            $this->authorizeFinanceAccess();

            return app(FinancePaymentService::class)->createDraft(
                $this->actor(),
                $this->paymentData,
            );
        });

        if (! $payment) {
            return;
        }

        $this->resetPaymentForm();

        Notification::make()
            ->title('Payment draft created')
            ->body('Its invoice allocations are reserved. Invoice balances and receipts remain unchanged until the payment journal is posted.')
            ->success()
            ->send();
    }


    public function confirmPayment(int $paymentId): void
    {
        $this->withActionValidation(function () use ($paymentId): void {
            $this->authorizeFinanceAccess();

            $payment = FinancePayment::query()->findOrFail($paymentId);

            app(FinancePaymentService::class)->confirm(
                $payment,
                $this->actor(),
            );

            Notification::make()
                ->title('Payment submitted for accounting')
                ->body('The journal is awaiting approval and posting. Invoice balances update and the receipt is generated only after posting.')
                ->success()
                ->send();
        });
    }


    public function cancelPayment(int $paymentId): void
    {
        $this->withActionValidation(function () use ($paymentId): void {
            $this->authorizeFinanceAccess();

            $payment = FinancePayment::query()->findOrFail($paymentId);

            app(FinancePaymentService::class)->cancelDraft(
                $payment,
                $this->actor(),
                'Cancelled from Invoice & Payment Collection.',
            );

            Notification::make()
                ->title('Payment draft cancelled')
                ->body('Invoice allocation reservations have been released. The payment history has been retained.')
                ->success()
                ->send();
        });
    }

    public function payments(): Collection
    {
        $this->authorizeFinanceAccess();

        return FinancePayment::query()
            ->with(['allocations.invoice', 'receipt', 'journalEntry', 'cashAccount'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->filter(function (FinancePayment $record): bool {
                $search = mb_strtolower(trim($this->paymentSearch));

                return ($search === ''
                        || str_contains(mb_strtolower($record->payment_number . ' ' . ($record->reference_number ?? '')), $search))
                    && ($this->paymentMethodFilter === ''
                        || $record->payment_method === $this->paymentMethodFilter)
                    && ($this->paymentStatusFilter === ''
                        || $record->status === $this->paymentStatusFilter);
            })->values();
    }

    public function receipts(): Collection
    {
        $this->authorizeFinanceAccess();

        return FinanceReceipt::query()
            ->with(['payment.allocations.invoice', 'issuer'])
            ->latest('id')
            ->limit(100)
            ->get()
            ->filter(function (FinanceReceipt $record): bool {
                $search = mb_strtolower(trim($this->receiptSearch));
                $payment = $record->payment;

                $searchable = mb_strtolower(implode(' ', [
                    $record->receipt_number ?? '',
                    $record->received_from ?? '',
                    $payment?->payment_number ?? '',
                    $payment?->reference_number ?? '',
                ]));

                $receiptDate = $record->receipt_date?->toDateString();

                return ($search === '' || str_contains($searchable, $search))
                    && ($this->receiptPaymentMethodFilter === ''
                        || $payment?->payment_method === $this->receiptPaymentMethodFilter)
                    && ($this->receiptPaymentStatusFilter === ''
                        || $payment?->status === $this->receiptPaymentStatusFilter)
                    && ($this->receiptDateFrom === ''
                        || ($receiptDate !== null && $receiptDate >= $this->receiptDateFrom))
                    && ($this->receiptDateTo === ''
                        || ($receiptDate !== null && $receiptDate <= $this->receiptDateTo));
            })->values();
    }

    public function outstandingInvoices(): Collection
    {
        $this->authorizeFinanceAccess();

        $today = today()->toDateString();

        return FinanceInvoice::query()
            ->with(['student', 'journalEntry'])
            ->whereIn('status', ['issued', 'partially_paid'])
            ->where('balance_due', '>', 0)
            ->whereHas('journalEntry', function ($query): void {
                $query->where('status', \App\Models\JournalEntry::STATUS_POSTED);
            })
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->limit(500)
            ->get()
            ->filter(function (FinanceInvoice $record) use ($today): bool {
                $search = mb_strtolower(trim($this->outstandingSearch));
                $customer = $record->customer_name
                    ?: ($record->student?->full_name ?? '');

                $invoiceDate = $record->invoice_date?->toDateString();
                $dueDate = $record->due_date?->toDateString();

                $dueStatusMatches = match ($this->outstandingDueStatusFilter) {
                    'overdue' => $dueDate !== null && $dueDate < $today,
                    'due_today' => $dueDate !== null && $dueDate === $today,
                    'upcoming' => $dueDate !== null && $dueDate > $today,
                    'no_due_date' => $dueDate === null,
                    default => true,
                };

                return ($search === ''
                        || str_contains(mb_strtolower($record->invoice_number . ' ' . $customer), $search))
                    && ($this->outstandingCategoryFilter === ''
                        || $record->invoice_type === $this->outstandingCategoryFilter)
                    && $dueStatusMatches
                    && ($this->outstandingInvoiceDateFrom === ''
                        || ($invoiceDate !== null && $invoiceDate >= $this->outstandingInvoiceDateFrom))
                    && ($this->outstandingInvoiceDateTo === ''
                        || ($invoiceDate !== null && $invoiceDate <= $this->outstandingInvoiceDateTo))
                    && ($this->outstandingDueDateFrom === ''
                        || ($dueDate !== null && $dueDate >= $this->outstandingDueDateFrom))
                    && ($this->outstandingDueDateTo === ''
                        || ($dueDate !== null && $dueDate <= $this->outstandingDueDateTo));
            })->values();
    }

    public function outstandingTotal(): float
    {
        $this->authorizeFinanceAccess();

        return (float) FinanceInvoice::query()
            ->whereIn('status', ['issued', 'partially_paid'])
            ->where('balance_due', '>', 0)
            ->whereHas('journalEntry', function ($query): void {
                $query->where('status', \App\Models\JournalEntry::STATUS_POSTED);
            })
            ->sum('balance_due');
    }

    public function cashAccounts(): Collection
    {
        $this->authorizeFinanceAccess();

        return ChartOfAccount::query()
            ->whereIn('code', ['1010', '1020', '1030'])
            ->where('is_active', true)
            ->where('is_cash_account', true)
            ->orderBy('code')
            ->get();
    }

    private function resetPaymentForm(): void
    {
        $this->paymentData = [
            'payment_date' => now()->toDateString(),
            'amount' => '',
            'payment_method' => 'cash',
            'cash_account_id' => '',
            'reference_number' => '',
            'notes' => '',
            'allocations' => [
                [
                    'finance_invoice_id' => '',
                    'amount' => '',
                ],
            ],
        ];
    }

    public function receiptStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $postedJournal = static function ($query): void {
            $query->where('status', \App\Models\JournalEntry::STATUS_POSTED);
        };

        $postedPayments = FinancePayment::query()
            ->where('status', 'confirmed')
            ->whereHas('journalEntry', $postedJournal);

        return [
            'receipt_count' => (int) FinanceReceipt::query()
                ->whereHas('payment', function ($query) use ($postedJournal): void {
                    $query->where('status', 'confirmed')
                        ->whereHas('journalEntry', $postedJournal);
                })->count(),
            'receipt_amount' => (float) (clone $postedPayments)->sum('amount'),
            'posted_payment_count' => (int) (clone $postedPayments)->count(),
        ];
    }

    public function paymentStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $postedJournal = static function ($query): void {
            $query->where('status', \App\Models\JournalEntry::STATUS_POSTED);
        };

        $confirmed = FinancePayment::query()
            ->where('status', 'confirmed')
            ->whereHas('journalEntry', $postedJournal);

        return [
            'total_records' => (int) FinancePayment::query()->count(),
            'draft_records' => (int) FinancePayment::query()->where('status', 'draft')->count(),
            'pending_records' => (int) FinancePayment::query()->where('status', 'pending_accounting')->count(),
            'confirmed_records' => (int) (clone $confirmed)->count(),
            'confirmed_amount' => (float) (clone $confirmed)->sum('amount'),
        ];
    }

    public function outstandingStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $postedJournal = static function ($query): void {
            $query->where('status', \App\Models\JournalEntry::STATUS_POSTED);
        };

        $outstanding = FinanceInvoice::query()
            ->whereIn('status', ['issued', 'partially_paid'])
            ->where('balance_due', '>', 0)
            ->whereHas('journalEntry', $postedJournal);

        return [
            'invoice_count' => (int) (clone $outstanding)->count(),
            'outstanding_total' => (float) (clone $outstanding)->sum('balance_due'),
            'overdue_count' => (int) (clone $outstanding)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', today()->toDateString())
                ->count(),
        ];
    }

    public function collectionStatistics(): array
    {
        $this->authorizeFinanceAccess();

        $postedJournal = static function ($query): void {
            $query->where('status', \App\Models\JournalEntry::STATUS_POSTED);
        };

        $postedInvoices = FinanceInvoice::query()
            ->whereIn('status', ['issued', 'partially_paid', 'paid'])
            ->whereHas('journalEntry', $postedJournal);

        $postedPayments = FinancePayment::query()
            ->where('status', 'confirmed')
            ->whereHas('journalEntry', $postedJournal);

        return [
            'posted_invoice_count' => (int) (clone $postedInvoices)->count(),
            'posted_invoice_total' => (float) (clone $postedInvoices)->sum('total_amount'),
            'unpaid_invoice_count' => (int) FinanceInvoice::query()
                ->whereIn('status', ['issued', 'partially_paid'])
                ->whereHas('journalEntry', $postedJournal)
                ->count(),
            'confirmed_payment_count' => (int) (clone $postedPayments)->count(),
            'confirmed_payment_total' => (float) (clone $postedPayments)->sum('amount'),
            'outstanding_total' => $this->outstandingTotal(),
        ];
    }

    public function invoices(): Collection
    {
        $this->authorizeFinanceAccess();

        return FinanceInvoice::query()
            ->with([
                'student',
                'items',
                'journalEntry',
                'creator',
            ])
            ->latest('id')
            ->limit(100)
            ->get()
            ->filter(function (FinanceInvoice $record): bool {
                $search = mb_strtolower(trim($this->invoiceSearch));
                $customer = $record->customer_name
                    ?? $record->student?->full_name
                    ?? '';

                return ($search === ''
                        || str_contains(mb_strtolower($record->invoice_number . ' ' . $customer), $search))
                    && ($this->invoiceTypeFilter === ''
                        || $record->invoice_type === $this->invoiceTypeFilter)
                    && ($this->invoiceStatusFilter === ''
                        || $record->status === $this->invoiceStatusFilter);
            })->values();
    }

    public function students(): Collection
    {
        $this->authorizeFinanceAccess();

        return Student::query()
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'admission_number']);
    }

    public function costCenters(): Collection
    {
        $this->authorizeFinanceAccess();

        return CostCenter::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }

    private function resetInvoiceForm(): void
    {
        $this->invoiceData = [
            'invoice_type' => 'rental',
            'student_id' => '',
            'customer_name' => '',
            'customer_contact' => '',
            'invoice_date' => now()->toDateString(),
            'due_date' => '',
            'notes' => '',
            'items' => [
                [
                    'description' => '',
                    'quantity' => '1.000',
                    'unit_price' => '0.00',
                    'cost_center_id' => '',
                ],
            ],
        ];
    }


    private function withFormValidation(string $prefix, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $key = str_starts_with($field, $prefix.'.')
                    ? $field
                    : $prefix.'.'.$field;

                foreach ($messages as $message) {
                    $this->addError($key, $message);
                }
            }

            Notification::make()
                ->title('Please correct the highlighted fields')
                ->body(collect($exception->errors())->flatten()->first()
                    ?? 'The submitted information is invalid.')
                ->danger()
                ->send();

            return null;
        } catch (\Throwable $exception) {
            report($exception);

            Notification::make()
                ->title('Unable to save the record')
                ->body('An unexpected error occurred. Check the application log.')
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
                ->body(collect($exception->errors())->flatten()->first()
                    ?? 'The requested action is not valid.')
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
