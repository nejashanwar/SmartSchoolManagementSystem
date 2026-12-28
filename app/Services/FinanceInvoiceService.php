<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;
use App\Models\FinanceInvoice;
use App\Models\JournalEntry;
use App\Models\FiscalYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FinanceInvoiceService
{
    private const INVOICE_TYPES = [
        'rental',
        'learning_materials',
        'transport',
        'other_student_fees',
    ];

    public function createDraft(User $actor, array $data): FinanceInvoice
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($actor, $validated): FinanceInvoice {
            $student = null;

            if (! empty($validated['student_id'])) {
                $student = Student::query()
                    ->lockForUpdate()
                    ->findOrFail($validated['student_id']);
            }

            $revenueAccount = $this->revenueAccount(
                $validated['invoice_type'],
                $validated['items'],
                $actor,
            );

            $items = [];
            $subtotalCents = 0;

            foreach ($validated['items'] as $index => $item) {
                $quantityMilli = $this->scaledInteger($item['quantity'], 3);
                $unitPriceCents = $this->scaledInteger($item['unit_price'], 2);

                $lineTotalCents = intdiv(
                    ($quantityMilli * $unitPriceCents) + 500,
                    1000,
                );

                if ($lineTotalCents <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.unit_price" =>
                            'Each invoice item must have a positive line total.',
                    ]);
                }

                $costCenterId = null;

                if (! empty($item['cost_center_id'])) {
                    $costCenter = CostCenter::query()
                        ->lockForUpdate()
                        ->findOrFail($item['cost_center_id']);

                    if (! $costCenter->is_active) {
                        throw ValidationException::withMessages([
                            "items.{$index}.cost_center_id" =>
                                'The selected cost center is inactive.',
                        ]);
                    }

                    $costCenterId = $costCenter->id;
                }

                $items[] = [
                    'description' => trim($item['description']),
                    'quantity' => $item['quantity'],
                    'unit_price' => $this->money($unitPriceCents),
                    'line_total' => $this->money($lineTotalCents),
                    'revenue_account_id' => $revenueAccount->id,
                    'cost_center_id' => $costCenterId,
                    'line_number' => $index + 1,
                ];

                $subtotalCents += $lineTotalCents;
            }

            if ($subtotalCents <= 0) {
                throw ValidationException::withMessages([
                    'items' => 'The invoice total must be greater than zero.',
                ]);
            }

            $date = $validated['invoice_date'];

            $invoice = FinanceInvoice::query()->create([
                'invoice_number' => app(CodeGenerator::class)->generate(
                    new FinanceInvoice(),
                    'invoice_number',
                    'INV-' . Carbon::parse($date)->format('Y'),
                    padding: 5,
                ),
                'invoice_type' => $validated['invoice_type'],
                'student_id' => $student?->id,
                'customer_name' => $student?->full_name
                    ?? trim($validated['customer_name']),
                'customer_contact' => $validated['customer_contact'] ?? null,
                'invoice_date' => $date,
                'due_date' => $validated['due_date'] ?? null,
                'subtotal' => $this->money($subtotalCents),
                'discount_amount' => '0.00',
                'total_amount' => $this->money($subtotalCents),
                'paid_amount' => '0.00',
                'balance_due' => '0.00',
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($items as $item) {
                $invoice->items()->create($item);
            }

            AuditEvent::record(
                'finance.invoice.created',
                $invoice,
                [
                    'invoice_number' => $invoice->invoice_number,
                    'invoice_type' => $invoice->invoice_type,
                    'student_id' => $invoice->student_id,
                    'subtotal' => $invoice->subtotal,
                    'item_count' => count($items),
                ],
                causer: $actor,
            );

            return $invoice->fresh([
                'student',
                'items.revenueAccount',
                'items.costCenter',
                'creator',
            ]);
        }, attempts: 5);
    }

    public function confirm(
        FinanceInvoice $invoice,
        User $actor,
    ): FinanceInvoice {
        return DB::transaction(function () use ($invoice, $actor): FinanceInvoice {
            $record = FinanceInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => 'Only draft invoices can be issued.',
                ]);
            }

            if ($record->journal_entry_id !== null) {
                throw ValidationException::withMessages([
                    'journal_entry_id' => 'This invoice already has a journal entry.',
                ]);
            }

            $items = $record->items()
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'An invoice must contain at least one item.',
                ]);
            }

            $receivable = app(FinanceReceivableAccountService::class)
                ->resolve($actor);

            $revenueAccount = $this->revenueAccount(
                $record->invoice_type,
                $items->map(fn ($item) => [
                    'revenue_account_id' => $item->revenue_account_id,
                ])->all(),
                $actor,
            );

            $subtotalCents = 0;
            $groupedCredits = [];

            foreach ($items as $item) {
                $lineCents = $this->scaledInteger($item->line_total, 2);

                if ($lineCents <= 0) {
                    throw ValidationException::withMessages([
                        'items' => 'Invoice items must have positive line totals.',
                    ]);
                }

                $subtotalCents += $lineCents;

                $key = $item->revenue_account_id . ':' . ($item->cost_center_id ?? 'none');

                if (! isset($groupedCredits[$key])) {
                    $groupedCredits[$key] = [
                        'chart_of_account_id' => $item->revenue_account_id,
                        'cost_center_id' => $item->cost_center_id,
                        'description' => 'Invoice revenue - ' . $record->invoice_number,
                        'debit_cents' => 0,
                        'credit_cents' => 0,
                    ];
                }

                $groupedCredits[$key]['credit_cents'] += $lineCents;
            }

            if ($subtotalCents !== $this->scaledInteger($record->total_amount, 2)
                || $this->scaledInteger($record->discount_amount, 2) !== 0) {
                throw ValidationException::withMessages([
                    'total_amount' =>
                        'Invoice totals do not match the saved invoice items.',
                ]);
            }

            $date = $record->invoice_date->toDateString();

            $fiscalYear = FiscalYear::query()
                ->whereDate('starts_on', '<=', $date)
                ->whereDate('ends_on', '>=', $date)
                ->first();

            if (! $fiscalYear || ! $fiscalYear->isOpen()) {
                throw ValidationException::withMessages([
                    'invoice_date' =>
                        'The invoice date must belong to an open fiscal year.',
                ]);
            }

            $lines = [[
                'chart_of_account_id' => $receivable->id,
                'description' => 'Accounts receivable - ' . $record->invoice_number,
                'debit' => $this->money($subtotalCents),
                'credit' => '0.00',
            ]];

            foreach ($groupedCredits as $credit) {
                $lines[] = [
                    'chart_of_account_id' => $credit['chart_of_account_id'],
                    'cost_center_id' => $credit['cost_center_id'],
                    'description' => $credit['description'],
                    'debit' => '0.00',
                    'credit' => $this->money($credit['credit_cents']),
                ];
            }

            $journal = app(JournalEntryService::class)->createDraft($actor, [
                'fiscal_year_id' => $fiscalYear->id,
                'entry_date' => $date,
                'description' => 'Invoice issued: ' . $record->invoice_number,
                'reference' => $record->invoice_number,
                'source_type' => FinanceInvoice::class,
                'source_id' => $record->id,
                'lines' => $lines,
            ]);

            $record->update([
                'receivable_account_id' => $receivable->id,
                'journal_entry_id' => $journal->id,
                'paid_amount' => '0.00',
                'balance_due' => '0.00',
                'status' => 'pending_accounting',
                'confirmed_by' => null,
                'confirmed_at' => null,
            ]);

            AuditEvent::record(
                'finance.invoice.submitted_for_accounting',
                $record,
                [
                    'invoice_number' => $record->invoice_number,
                    'journal_entry_id' => $journal->id,
                    'journal_entry_number' => $journal->entry_number,
                    'total_amount' => $record->total_amount,
                    'balance_due' => $record->balance_due,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'student',
                'items.revenueAccount',
                'items.costCenter',
                'receivableAccount',
                'journalEntry',
                'confirmer',
            ]);
        }, attempts: 5);
    }

    public function finalizePostedInvoice(
        JournalEntry $journal,
        User $actor,
    ): FinanceInvoice {
        return DB::transaction(function () use ($journal, $actor): FinanceInvoice {
            if (
                $journal->source_type !== FinanceInvoice::class
                || $journal->source_id === null
                || $journal->reversal_of_id !== null
                || $journal->status !== JournalEntry::STATUS_POSTED
            ) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'A posted original invoice journal entry is required.',
                ]);
            }

            $record = FinanceInvoice::query()
                ->lockForUpdate()
                ->findOrFail($journal->source_id);

            if ((int) $record->journal_entry_id !== (int) $journal->id) {
                throw ValidationException::withMessages([
                    'journal_entry' => 'The posted journal entry does not match this invoice.',
                ]);
            }

            if (in_array($record->status, ['issued', 'partially_paid', 'paid'], true)) {
                return $record->fresh([
                    'student', 'items.revenueAccount', 'items.costCenter',
                    'receivableAccount', 'journalEntry', 'confirmer',
                ]);
            }

            if ($record->status !== 'pending_accounting') {
                throw ValidationException::withMessages([
                    'status' => 'Only invoices awaiting accounting posting can be issued.',
                ]);
            }

            $record->update([
                'paid_amount' => '0.00',
                'balance_due' => $record->total_amount,
                'status' => 'issued',
                'confirmed_by' => $actor->id,
                'confirmed_at' => now(),
            ]);

            AuditEvent::record(
                'finance.invoice.issued',
                $record,
                [
                    'invoice_number' => $record->invoice_number,
                    'journal_entry_id' => $journal->id,
                    'journal_entry_number' => $journal->entry_number,
                    'total_amount' => $record->total_amount,
                    'balance_due' => $record->balance_due,
                ],
                causer: $actor,
            );

            return $record->fresh([
                'student', 'items.revenueAccount', 'items.costCenter',
                'receivableAccount', 'journalEntry', 'confirmer',
            ]);
        }, attempts: 5);
    }

    private function validateData(array $data): array
    {
        $validated = Validator::make($data, [
            'invoice_type' => [
                'required',
                'string',
                'in:' . implode(',', self::INVOICE_TYPES),
            ],
            'student_id' => [
                'nullable',
                'integer',
                'exists:students,id',
            ],
            'customer_name' => [
                'required_without:student_id',
                'nullable',
                'string',
                'max:180',
            ],
            'customer_contact' => ['nullable', 'string', 'max:120'],
            'invoice_date' => ['required', 'date'],
            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:invoice_date',
            ],
            'discount_amount' => [
                'nullable',
                'numeric',
                'gte:0',
                'decimal:0,2',
            ],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => [
                'required',
                'string',
                'max:300',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:100000',
            ],
            'items.*.unit_price' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:1000000',
            ],
            'items.*.cost_center_id' => [
                'nullable',
                'integer',
                'exists:cost_centers,id',
            ],
        ])->validate();

        if ((float) ($validated['discount_amount'] ?? 0) > 0) {
            throw ValidationException::withMessages([
                'discount_amount' =>
                    'Invoice discounts are not enabled until a dedicated contra-revenue account is configured.',
            ]);
        }

        return $validated;
    }

    private function revenueAccount(
        string $invoiceType,
        array $items,
        User $actor,
    ): ChartOfAccount {
        $definition = match ($invoiceType) {
            'rental' => [
                'subtype' => 'rental_income',
                'name' => 'Rental Income',
            ],
            'learning_materials' => [
                'subtype' => 'learning_materials_revenue',
                'name' => 'Learning Materials Revenue',
            ],
            'transport' => [
                'subtype' => 'transport_revenue',
                'name' => 'Transport Revenue',
            ],
            'other_student_fees' => [
                'subtype' => 'other_student_fees_revenue',
                'name' => 'Other Student Fees Revenue',
            ],
            default => throw ValidationException::withMessages([
                'invoice_type' => 'Unsupported finance invoice category.',
            ]),
        };

        $accounts = ChartOfAccount::query()
            ->where('account_type', ChartOfAccount::TYPE_REVENUE)
            ->where('account_subtype', $definition['subtype'])
            ->where('is_active', true)
            ->where('is_group', false)
            ->lockForUpdate()
            ->get();

        if ($accounts->count() > 1) {
            throw ValidationException::withMessages([
                'invoice_type' =>
                    'More than one active revenue account uses this category subtype. Please review Chart of Accounts.',
            ]);
        }

        $account = $accounts->first();

        if (! $account) {
            $account = app(ChartOfAccountService::class)->create($actor, [
                'name' => $definition['name'],
                'account_type' => ChartOfAccount::TYPE_REVENUE,
                'account_subtype' => $definition['subtype'],
                'parent_id' => null,
                'is_group' => false,
                'is_active' => true,
            ]);
        }

        foreach ($items as $index => $item) {
            if (
                isset($item['revenue_account_id'])
                && (int) $item['revenue_account_id'] !== (int) $account->id
            ) {
                throw ValidationException::withMessages([
                    "items.{$index}.revenue_account_id" =>
                        'This invoice category must use its designated revenue account.',
                ]);
            }
        }

        if (
            ! $account->isPostable()
            || $account->account_type !== ChartOfAccount::TYPE_REVENUE
            || $account->account_subtype !== $definition['subtype']
        ) {
            throw ValidationException::withMessages([
                'invoice_type' =>
                    'The designated revenue account is inactive or does not match the invoice category.',
            ]);
        }

        return $account;
    }

    private function scaledInteger(string|int|float $value, int $scale): int
    {
        $factor = 10 ** $scale;

        return (int) round((float) $value * $factor, 0, PHP_ROUND_HALF_UP);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
