<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;
use App\Models\FinanceRevenue;
use App\Models\JournalEntry;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FinanceRevenueService
{
    private const CATEGORIES = [
        'rental',
        'learning_materials',
        'transport',
        'other_student_fees',
    ];

    public function createDraft(User $actor, array $data): FinanceRevenue
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): FinanceRevenue {
            $cashAccount = $this->cashAccount(
                $validated['cash_account_id'],
                $validated['payment_method'],
            );
            $revenueAccount = $this->revenueAccount(
                $validated['category'],
                $validated['revenue_account_id'] ?? null,
            );

            $costCenter = null;

            if (! empty($validated['cost_center_id'])) {
                $costCenter = CostCenter::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['cost_center_id']);

                if (! $costCenter->is_active) {
                    throw ValidationException::withMessages([
                        'cost_center_id' => 'The selected cost center is inactive.',
                    ]);
                }
            }

            $date = $validated['revenue_date'];

            $fiscalYear = FiscalYear::query()
                ->whereDate('starts_on', '<=', $date)
                ->whereDate('ends_on', '>=', $date)
                ->first();

            if (! $fiscalYear || ! $fiscalYear->isOpen()) {
                throw ValidationException::withMessages([
                    'revenue_date' => 'The revenue date must belong to an open fiscal year.',
                ]);
            }

            $revenue = FinanceRevenue::query()->create([
                'revenue_number' => app(CodeGenerator::class)->generate(
                    new FinanceRevenue(),
                    'revenue_number',
                    'REV-' . \Illuminate\Support\Carbon::parse($date)->format('Y'),
                    padding: 5,
                ),
                'category' => $validated['category'],
                'description' => trim($validated['description']),
                'payer_name' => $validated['payer_name'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'revenue_date' => $date,
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'cash_account_id' => $cashAccount->id,
                'revenue_account_id' => $revenueAccount->id,
                'cost_center_id' => $costCenter?->id,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            AuditEvent::record(
                'finance.revenue.created',
                $revenue,
                [
                    'revenue_number' => $revenue->revenue_number,
                    'category' => $revenue->category,
                    'amount' => $revenue->amount,
                    'cash_account_id' => $cashAccount->id,
                    'revenue_account_id' => $revenueAccount->id,
                ],
                causer: $actor,
            );

            return $revenue->fresh([
                'cashAccount',
                'revenueAccount',
                'costCenter',
                'creator',
            ]);
        }, attempts: 5);
    }

    public function confirm(
        FinanceRevenue $revenue,
        User $actor,
    ): FinanceRevenue {
        return DB::transaction(function () use ($revenue, $actor): FinanceRevenue {
            $record = FinanceRevenue::query()
                ->lockForUpdate()
                ->findOrFail($revenue->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft revenue records can be confirmed.',
                ]);
            }

            if ($record->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'journal_entry_id' => 'This revenue record already has a journal entry.',
                ]);
            }

            $cash = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($record->cash_account_id);

            $income = ChartOfAccount::query()
                ->lockForUpdate()
                ->findOrFail($record->revenue_account_id);

            $this->assertCashAccount($cash);
            $this->assertRevenueAccount($income, $record->category);

            $fiscalYear = FiscalYear::query()
                ->whereDate('starts_on', '<=', $record->revenue_date)
                ->whereDate('ends_on', '>=', $record->revenue_date)
                ->first();

            if (! $fiscalYear || ! $fiscalYear->isOpen()) {
                throw ValidationException::withMessages([
                    'revenue_date' => 'The revenue date must belong to an open fiscal year.',
                ]);
            }

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $record->revenue_date->toDateString(),
                'description' => 'Direct revenue received: ' . $record->revenue_number,
                'reference' => $record->revenue_number,
                'source_type' => FinanceRevenue::class,
                'source_id' => $record->id,
                'lines' => [
                    [
                        'chart_of_account_id' => $cash->id,
                        'description' => 'Cash received - ' . $record->revenue_number,
                        'debit' => $record->amount,
                        'credit' => '0.00',
                    ],
                    [
                        'chart_of_account_id' => $income->id,
                        'cost_center_id' => $record->cost_center_id,
                        'description' => $record->description,
                        'debit' => '0.00',
                        'credit' => $record->amount,
                    ],
                ],
            ]);

            $record->update([
                'journal_entry_id' => $journal->id,
                'status' => 'pending_accounting',
                'confirmed_by' => null,
                'confirmed_at' => null,
            ]);

            AuditEvent::record(
                'finance.revenue.submitted_for_accounting',
                $record,
                [
                    'revenue_number' => $record->revenue_number,
                    'journal_entry_id' => $journal->id,
                    'journal_entry_number' => $journal->entry_number,
                    'amount' => $record->amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'cashAccount',
                'revenueAccount',
                'costCenter',
                'journalEntry',
                'confirmer',
            ]);
        }, attempts: 5);
    }

    public function finalizePostedRevenue(
        JournalEntry $journal,
        User $actor,
    ): FinanceRevenue {
        return DB::transaction(function () use ($journal, $actor): FinanceRevenue {
            if (
                $journal->source_type !== FinanceRevenue::class
                || $journal->source_id === null
                || $journal->reversal_of_id !== null
                || $journal->status !== JournalEntry::STATUS_POSTED
            ) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A posted original revenue journal entry is required.',
                ]);
            }

            $record = FinanceRevenue::query()
                ->lockForUpdate()
                ->findOrFail($journal->source_id);

            if ((int) $record->journal_entry_id !== (int) $journal->id) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'The posted journal entry does not match this revenue record.',
                ]);
            }

            if ($record->status === 'confirmed') {
                return $record->fresh([
                    'cashAccount', 'revenueAccount', 'costCenter',
                    'journalEntry', 'confirmer',
                ]);
            }

            if ($record->status !== 'pending_accounting') {
                throw ValidationException::withMessages([
                    'status' => 'Only revenue awaiting accounting posting can be finalized.',
                ]);
            }

            $record->update([
                'status' => 'confirmed',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'finance.revenue.confirmed',
                $record,
                [
                    'revenue_number' => $record->revenue_number,
                    'journal_entry_id' => $journal->id,
                    'journal_entry_number' => $journal->entry_number,
                    'amount' => $record->amount,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'cashAccount', 'revenueAccount', 'costCenter',
                'journalEntry', 'confirmer',
            ]);
        }, attempts: 5);
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'category' => ['required', 'string', 'in:' . implode(',', self::CATEGORIES)],
            'description' => ['required', 'string', 'max:500'],
            'payer_name' => ['nullable', 'string', 'max:180'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'revenue_date' => ['required', 'date'],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:999999999999.99',
            ],
            'payment_method' => [
                'required',
                'string',
                'in:cash,bank_transfer,mobile_money',
            ],
            'cash_account_id' => [
                'required',
                'integer',
                'exists:chart_of_accounts,id',
            ],
            'revenue_account_id' => [
                'nullable',
                'integer',
                'exists:chart_of_accounts,id',
            ],
            'cost_center_id' => [
                'nullable',
                'integer',
                'exists:cost_centers,id',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
        ])->validate();
    }

    private function cashAccount(int $id, string $paymentMethod): ChartOfAccount
    {
        $account = ChartOfAccount::query()->findOrFail($id);

        $this->assertCashAccount($account);

        $expectedCode = match ($paymentMethod) {
            'cash' => '1010',
            'bank_transfer' => '1020',
            'mobile_money' => '1030',
            default => null,
        };

        if ($expectedCode === null || $account->code !== $expectedCode) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'The selected cash account does not match the payment method.',
            ]);
        }

        return $account;
    }

    private function assertCashAccount(ChartOfAccount $account): void
    {
        if (! $account->isPostable()
            || $account->account_type !== ChartOfAccount::TYPE_ASSET
            || ! $account->is_cash_account) {
            throw ValidationException::withMessages([
                'cash_account_id' => 'Select an active postable cash or bank account.',
            ]);
        }
    }

    private function revenueAccount(
        string $category,
        ?int $requestedAccountId,
    ): ChartOfAccount {
        $requiredCode = match ($category) {
            'learning_materials' => '6000',
            'transport' => '7000',
            'rental' => '4001',
            'other_student_fees' => '4003',
        };

        $account = ChartOfAccount::query()
            ->where('code', $requiredCode)
            ->firstOrFail();

        if ($requestedAccountId !== null && $requestedAccountId !== (int) $account->id) {
            throw ValidationException::withMessages([
                'revenue_account_id' => 'The revenue category must use its designated chart of account.',
            ]);
        }

        $this->assertRevenueAccount($account, $category);

        return $account;
    }

    private function assertRevenueAccount(
        ChartOfAccount $account,
        string $category,
    ): void {
        $expectedCode = match ($category) {
            'learning_materials' => '6000',
            'transport' => '7000',
            'rental' => '4001',
            'other_student_fees' => '4003',
        };

        if (! $account->isPostable()
            || $account->account_type !== ChartOfAccount::TYPE_REVENUE
            || $account->code !== $expectedCode) {
            throw ValidationException::withMessages([
                'revenue_account_id' => 'The selected account does not match the revenue category.',
            ]);
        }
    }
}
