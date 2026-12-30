<?php

namespace App\Livewire\Hrm;

use App\Models\ChartOfAccount;
use App\Models\HrmPayrollAccountMapping;
use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollPayment;
use App\Models\HrmPayrollReconciliation;
use App\Models\HrmPayrollRun;
use App\Services\HrmPayrollPaymentService;
use App\Services\HrmPayrollReconciliationService;
use App\Services\HrmPayrollService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class PayrollPaymentsReconciliationTab extends Component
{
    public string $search = '';

    public string $statusFilter = '';

    public bool $formsOpen = false;

    public bool $paymentFormOpen = false;

    public array $paymentData = ['item_id' => '', 'reference_number' => '', 'idempotency_key' => '', 'payment_date' => '', 'amount' => '', 'payment_method' => 'bank_transfer', 'provider_reference' => '', 'notes' => ''];

    public array $decisionData = ['payment_id' => '', 'provider_reference' => '', 'failure_reason' => '', 'notes' => ''];

    public string $reconciliationReason = '';

    public array $mappingData = ['mapping_type' => 'salary_expense', 'chart_of_account_id' => ''];

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = '';
    }

    public function toggleForms(): void
    {
        $this->formsOpen = ! $this->formsOpen;
    }

    public function beginPayment(int $itemId): void
    {
        $this->paymentData = ['item_id' => (string) $itemId, 'reference_number' => 'SAL-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)), 'idempotency_key' => (string) Str::uuid(), 'payment_date' => today()->toDateString(), 'amount' => '', 'payment_method' => 'bank_transfer', 'provider_reference' => '', 'notes' => ''];
        $this->paymentFormOpen = true;
        $this->formsOpen = true;
    }

    public function requestPayment(): void
    {
        $data = $this->validate(['paymentData.item_id' => ['required', 'exists:hr_payroll_items,id'], 'paymentData.reference_number' => ['required', 'string', 'max:100', Rule::unique('hr_payroll_payments', 'reference_number')], 'paymentData.idempotency_key' => ['required', 'string', 'max:100', Rule::unique('hr_payroll_payments', 'idempotency_key')], 'paymentData.payment_date' => ['nullable', 'date'], 'paymentData.amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'], 'paymentData.payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'mobile_money', 'other'])], 'paymentData.provider_reference' => ['nullable', 'string', 'max:120'], 'paymentData.notes' => ['nullable', 'string', 'max:2000']])['paymentData'];
        $item = HrmPayrollItem::findOrFail($data['item_id']);
        unset($data['item_id']);
        app(HrmPayrollPaymentService::class)->requestPayment($item, $data);
        $this->paymentFormOpen = false;
        $this->dispatch('notify', message: __('Salary payment request recorded.'));
    }

    public function setPaymentStatus(int $paymentId, string $status): void
    {
        $data = $this->validate(['decisionData.provider_reference' => ['nullable', 'string', 'max:120'], 'decisionData.failure_reason' => ['nullable', 'string', 'max:2000'], 'decisionData.notes' => ['nullable', 'string', 'max:2000']])['decisionData'];
        if ($status === 'confirmed' && blank($data['provider_reference'])) {
            $this->addError('decisionData.provider_reference', __('Enter the bank, mobile money or receipt confirmation reference.'));
        }
        if ($status === 'confirmed' && blank($data['provider_reference'])) {
            return;
        }
        if ($status === 'failed' && blank($data['failure_reason'])) {
            $this->addError('decisionData.failure_reason', __('Enter why this payment failed.'));
        }
        if ($status === 'failed' && blank($data['failure_reason'])) {
            return;
        }
        app(HrmPayrollPaymentService::class)->updateStatus(HrmPayrollPayment::findOrFail($paymentId), $status, $data);
        $this->dispatch('notify', message: __('Payment status updated.'));
    }

    public function reversePayment(int $paymentId): void
    {
        $this->validate(['decisionData.failure_reason' => ['required', 'string', 'min:3', 'max:2000']]);
        app(HrmPayrollPaymentService::class)->reverse(HrmPayrollPayment::findOrFail($paymentId), $this->decisionData['failure_reason']);
        $this->dispatch('notify', message: __('Payment reversal recorded.'));
    }

    public function reconcile(int $runId): void
    {
        app(HrmPayrollReconciliationService::class)->reconcile(HrmPayrollRun::findOrFail($runId), $this->reconciliationReason ?: null);
        $this->dispatch('notify', message: __('Payroll reconciliation snapshot created.'));
    }

    public function saveMapping(): void
    {
        $data = $this->validate(['mappingData.mapping_type' => ['required', Rule::in(['salary_expense', 'salary_payable', 'deductions_payable', 'employer_contribution_expense', 'employer_contribution_payable'])], 'mappingData.chart_of_account_id' => ['required', 'exists:chart_of_accounts,id']])['mappingData'];
        app(HrmPayrollService::class)->configureAccount($data['mapping_type'], (int) $data['chart_of_account_id']);
        $this->dispatch('notify', message: __('Payroll Finance account mapping saved.'));
    }

    public function resolve(int $reconciliationId): void
    {
        $this->validate(['reconciliationReason' => ['required', 'string', 'min:3', 'max:2000']]);
        app(HrmPayrollReconciliationService::class)->resolve(HrmPayrollReconciliation::findOrFail($reconciliationId), $this->reconciliationReason);
        $this->dispatch('notify', message: __('Reconciliation mismatch resolved.'));
    }

    public function render()
    {
        $search = mb_strtolower(trim($this->search));
        $runs = HrmPayrollRun::query()->with(['period', 'journalEntry', 'items.payments'])->latest()->get();
        $filteredRuns = collect();

        foreach ($runs as $run) {
            $runMatchesSearch = $search === '' || str_contains(
                mb_strtolower($run->run_number.' '.$run->period->code.' '.$run->period->name),
                $search,
            );
            $items = $run->items->filter(function ($item) use ($runMatchesSearch, $search, $run): bool {
                if ($this->statusFilter !== '' && $item->payment_status !== $this->statusFilter) {
                    return false;
                }

                if ($search === '' || $runMatchesSearch) {
                    return true;
                }

                $paymentDetails = $item->payments
                    ->map(fn ($payment) => $payment->reference_number.' '.$payment->provider_reference.' '.$payment->status)
                    ->implode(' ');
                $searchableText = mb_strtolower(implode(' ', [
                    $item->employee_snapshot['employee_number'] ?? '',
                    $item->employee_snapshot['full_name'] ?? '',
                    $item->payment_status,
                    $paymentDetails,
                    $run->run_number,
                    $run->period->name,
                ]));

                return str_contains($searchableText, $search);
            });

            if ($items->isNotEmpty()) {
                $run->setRelation('items', $items);
                $filteredRuns->push($run);
            }
        }

        return view('livewire.hrm.payroll-payments-reconciliation-tab', [
            'runs' => $filteredRuns,
            'reconciliations' => HrmPayrollReconciliation::query()
                ->with(['run.period'])
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('status', 'like', "%{$search}%")
                    ->orWhereHas('run', fn ($runQuery) => $runQuery
                        ->where('run_number', 'like', "%{$search}%")
                        ->orWhereHas('period', fn ($periodQuery) => $periodQuery
                            ->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")))))
                ->when($this->statusFilter !== '', fn ($query) => $query->where('status', $this->statusFilter))
                ->latest()
                ->limit(100)
                ->get(),
            'accountMappings' => HrmPayrollAccountMapping::query()
                ->with('account')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('mapping_type', 'like', "%{$search}%")
                    ->orWhereHas('account', fn ($accountQuery) => $accountQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"))))
                ->orderBy('mapping_type')
                ->get(),
            'accounts' => ChartOfAccount::query()->where('is_active', true)->where('is_group', false)->orderBy('code')->get(),
        ]);
    }
}
