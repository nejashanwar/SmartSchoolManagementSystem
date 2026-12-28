<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\FeePayment;
use App\Models\FeeRefundRequest;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\StudentFeeCreditUsage;
use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeFinanceIntegrationService
{
    private const ACCOUNTS = [
        'cash' => [
            'code' => '1010',
            'type' => ChartOfAccount::TYPE_ASSET,
        ],
        'bank' => [
            'code' => '1020',
            'type' => ChartOfAccount::TYPE_ASSET,
        ],
        'mobile_money' => [
            'code' => '1030',
            'type' => ChartOfAccount::TYPE_ASSET,
        ],
        'tuition' => [
            'subtypes' => ['tuition_fee_revenue', 'Tuition Fee Revenue'],
            'type' => ChartOfAccount::TYPE_REVENUE,
        ],
        'registration' => [
            'subtypes' => ['registration_fee_revenue', 'Registration Fee Revenue'],
            'type' => ChartOfAccount::TYPE_REVENUE,
        ],
        'student_credit' => [
            'subtypes' => ['student_fee_credit', 'Student Fee Credit'],
            'type' => ChartOfAccount::TYPE_LIABILITY,
        ],
    ];

    public function recordPayment(FeePayment $payment, User $actor): ?JournalEntry
    {
        return $this->runSourceTransaction(
            function () use ($payment, $actor): ?JournalEntry {
                $payment = FeePayment::query()
                    ->lockForUpdate()
                    ->with('allocations')
                    ->findOrFail($payment->id);

                if ($payment->payment_method === 'card_other') {
                    return null;
                }

                $paymentAccountKey = $this->accountKeyForPaymentMethod(
                    $payment->payment_method,
                );

                $registrationCents = 0;
                $monthlyCents = 0;

                foreach ($payment->allocations as $allocation) {
                    $amount = $this->toCents($allocation->amount);

                    if ($allocation->component === 'registration') {
                        $registrationCents += $amount;
                    } elseif ($allocation->component === 'monthly') {
                        $monthlyCents += $amount;
                    } else {
                        throw ValidationException::withMessages([
                            'fee_payment' => 'The fee payment contains an unsupported allocation component.',
                        ]);
                    }
                }

                $paymentCents = $this->toCents($payment->amount);
                $creditCents = $paymentCents - $registrationCents - $monthlyCents;

                if (
                    $paymentCents <= 0
                    || $creditCents < 0
                    || ($registrationCents + $monthlyCents + $creditCents) !== $paymentCents
                ) {
                    throw ValidationException::withMessages([
                        'fee_payment' => 'The fee payment allocations do not balance with the received amount.',
                    ]);
                }

                $lines = [
                    $this->line(
                        $paymentAccountKey,
                        'Fee payment received',
                        $paymentCents,
                        0,
                    ),
                ];

                if ($monthlyCents > 0) {
                    $lines[] = $this->line(
                        'tuition',
                        'Monthly tuition fee revenue',
                        0,
                        $monthlyCents,
                    );
                }

                if ($registrationCents > 0) {
                    $lines[] = $this->line(
                        'registration',
                        'Student registration fee revenue',
                        0,
                        $registrationCents,
                    );
                }

                if ($creditCents > 0) {
                    $lines[] = $this->line(
                        'student_credit',
                        'Unapplied student fee credit liability',
                        0,
                        $creditCents,
                    );
                }

                return $this->createSourceDraft(
                    actor: $actor,
                    sourceType: 'fee_payment',
                    sourceId: $payment->id,
                    entryDate: $payment->paid_at,
                    description: 'Student fee payment '.$payment->receipt_number,
                    reference: $payment->receipt_number,
                    lines: $lines,
                );
            },
        );
    }

    public function recordCreditUsage(
        StudentFeeCreditUsage $usage,
        User $actor,
    ): ?JournalEntry {
        return $this->runSourceTransaction(
            function () use ($usage, $actor): ?JournalEntry {
                $usage = StudentFeeCreditUsage::query()
                    ->lockForUpdate()
                    ->with('credit.sourcePayment')
                    ->findOrFail($usage->id);

                if ($usage->credit?->sourcePayment?->payment_method === 'card_other') {
                    return null;
                }

                $amountCents = $this->toCents($usage->amount);

                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        'credit_usage' => 'The applied student credit amount must be greater than zero.',
                    ]);
                }

                return $this->createSourceDraft(
                    actor: $actor,
                    sourceType: 'student_fee_credit_usage',
                    sourceId: $usage->id,
                    entryDate: $usage->applied_at,
                    description: 'Student fee credit applied to monthly tuition',
                    reference: 'CREDIT-USAGE-'.$usage->id,
                    lines: [
                        $this->line(
                            'student_credit',
                            'Reduce student fee credit liability',
                            $amountCents,
                            0,
                        ),
                        $this->line(
                            'tuition',
                            'Monthly tuition fee revenue from applied credit',
                            0,
                            $amountCents,
                        ),
                    ],
                );
            },
        );
    }


    public function recordRefund(FeeRefundRequest $refund, User $actor): ?JournalEntry
    {
        return $this->runSourceTransaction(
            function () use ($refund, $actor): ?JournalEntry {
                $refund = FeeRefundRequest::query()
                    ->lockForUpdate()
                    ->with(['payment', 'credit.sourcePayment'])
                    ->findOrFail($refund->id);

                if (
                    $refund->payment_method === 'card_other'
                    || $refund->payment?->payment_method === 'card_other'
                    || $refund->credit?->sourcePayment?->payment_method === 'card_other'
                ) {
                    return null;
                }

                $refundAccountKey = $this->accountKeyForPaymentMethod(
                    $refund->payment_method,
                );

                if ($refund->status !== FeeRefundRequest::STATUS_PAID) {
                    throw ValidationException::withMessages([
                        'refund' => 'Only an actually paid refund can be recorded in Finance.',
                    ]);
                }

                $amountCents = $this->toCents($refund->amount);

                if ($amountCents <= 0) {
                    throw ValidationException::withMessages([
                        'refund' => 'Refund amount must be greater than zero.',
                    ]);
                }

                if ($refund->refund_type === FeeRefundRequest::TYPE_CREDIT) {
                    $lines = [
                        $this->line(
                            'student_credit',
                            'Reduce student fee credit liability for refund',
                            $amountCents,
                            0,
                        ),
                        $this->line(
                            $refundAccountKey,
                            'Cash or bank paid for student credit refund',
                            0,
                            $amountCents,
                        ),
                    ];
                } elseif ($refund->refund_type === FeeRefundRequest::TYPE_PAYMENT) {
                    $monthlyCents = $this->toCents($refund->monthly_amount);
                    $registrationCents = $this->toCents($refund->registration_amount);

                    if (($monthlyCents + $registrationCents) !== $amountCents) {
                        throw ValidationException::withMessages([
                            'refund' => 'Refund component amounts do not reconcile.',
                        ]);
                    }

                    $lines = [];

                    if ($monthlyCents > 0) {
                        $lines[] = $this->line(
                            'tuition',
                            'Reverse monthly tuition revenue refunded',
                            $monthlyCents,
                            0,
                        );
                    }

                    if ($registrationCents > 0) {
                        $lines[] = $this->line(
                            'registration',
                            'Reverse registration fee revenue refunded',
                            $registrationCents,
                            0,
                        );
                    }

                    $lines[] = $this->line(
                        $refundAccountKey,
                        'Cash or bank paid for fee refund',
                        0,
                        $amountCents,
                    );
                } else {
                    throw ValidationException::withMessages([
                        'refund' => 'Unsupported refund type.',
                    ]);
                }

                return $this->createSourceDraft(
                    actor: $actor,
                    sourceType: 'fee_refund',
                    sourceId: $refund->id,
                    entryDate: $refund->paid_at,
                    description: 'Student fee refund '.$refund->request_number,
                    reference: $refund->request_number,
                    lines: $lines,
                );
            },
        );
    }

    private function accountKeyForPaymentMethod(string $method): string
    {
        return match ($method) {
            'cash' => 'cash',
            'bank_transfer' => 'bank',
            'mobile_money' => 'mobile_money',
            'card_other' => throw ValidationException::withMessages([
                'payment_method' => 'Card/other transactions are excluded from Finance integration.',
            ]),
            default => throw ValidationException::withMessages([
                'payment_method' => 'Unsupported fee payment method for Finance integration.',
            ]),
        };
    }

    /**
     * Run the source journal operation and translate only duplicate
     * source-reference constraint violations into validation errors.
     *
     * The exception is caught after this transaction has rolled back.
     */
    private function runSourceTransaction(Closure $callback): ?JournalEntry
    {
        try {
            return DB::transaction($callback, attempts: 5);
        } catch (QueryException $exception) {
            if (! $this->isDuplicateSourceReference($exception)) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'journal_entry' => 'A Finance journal already exists for this fee transaction. No duplicate journal was created.',
            ]);
        }
    }

    private function isDuplicateSourceReference(QueryException $exception): bool
    {
        $sqlState = (string) $exception->getCode();
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());

        // MySQL/MariaDB: 1062; SQLite: 19.
        if (
            $sqlState !== '23000'
            || ! in_array($driverCode, [19, 1062], true)
        ) {
            return false;
        }

        $mysqlIndexViolation = str_contains(
            $message,
            'journal_entries_source_unique',
        );

        $sqliteSourceViolation = (
            str_contains($message, 'unique constraint failed')
            && str_contains($message, 'journal_entries.source_type')
            && str_contains($message, 'journal_entries.source_id')
        );

        return $mysqlIndexViolation || $sqliteSourceViolation;
    }

    private function createSourceDraft(
        User $actor,
        string $sourceType,
        int $sourceId,
        mixed $entryDate,
        string $description,
        string $reference,
        array $lines,
    ): JournalEntry {
        $existing = JournalEntry::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->lockForUpdate()
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'journal_entry' => 'A Finance journal already exists for this fee transaction. No duplicate journal was created.',
            ]);
        }

        if (! $entryDate) {
            throw ValidationException::withMessages([
                'entry_date' => 'The fee transaction must have a transaction date before it can be recorded in Finance.',
            ]);
        }

        $date = $entryDate instanceof \DateTimeInterface
            ? $entryDate->format('Y-m-d')
            : \Illuminate\Support\Carbon::parse($entryDate)->toDateString();

        $fiscalYears = FiscalYear::query()
            ->where('status', FiscalYear::STATUS_OPEN)
            ->whereDate('starts_on', '<=', $date)
            ->whereDate('ends_on', '>=', $date)
            ->lockForUpdate()
            ->get();

        if ($fiscalYears->count() !== 1) {
            throw ValidationException::withMessages([
                'fiscal_year_id' => 'Exactly one open fiscal year must contain the fee transaction date.',
            ]);
        }

        $requiredAccountKeys = collect($lines)
            ->pluck('account_key')
            ->unique()
            ->values();

        $accountIds = [];

        foreach ($requiredAccountKeys as $key) {
            $definition = self::ACCOUNTS[$key] ?? null;

            if (! $definition) {
                throw ValidationException::withMessages([
                    'chart_of_accounts' => 'An unsupported Finance account mapping was requested.',
                ]);
            }

            $accountQuery = ChartOfAccount::query()
                ->where('account_type', $definition['type'])
                ->where('is_active', true)
                ->where('is_group', false);

            if (isset($definition['code'])) {
                $accountQuery->where('code', $definition['code']);
            } else {
                $accountQuery->whereIn('account_subtype', $definition['subtypes']);
            }

            $accounts = $accountQuery->lockForUpdate()->get();

            if ($accounts->count() !== 1 || ! $accounts->first()->isPostable()) {
                $identifier = $definition['code']
                    ?? implode(', ', $definition['subtypes'] ?? []);

                throw ValidationException::withMessages([
                    'chart_of_accounts' => "Finance requires exactly one active, postable account for '{$identifier}' with the correct account type.",
                ]);
            }

            $account = $accounts->first();

            $accountIds[$key] = $account->id;
        }

        foreach ($lines as &$line) {
            $line['chart_of_account_id'] = $accountIds[$line['account_key']];
            unset($line['account_key']);
        }
        unset($line);

        return app(JournalEntryService::class)->createDraft($actor, [
            'fiscal_year_id' => $fiscalYears->first()->id,
            'entry_date' => $date,
            'description' => $description,
            'reference' => $reference,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'lines' => $lines,
        ]);
    }

    private function line(
        string $accountKey,
        string $description,
        int $debitCents,
        int $creditCents,
    ): array {
        return [
            'account_key' => $accountKey,
            'description' => $description,
            'debit' => $this->fromCents($debitCents),
            'credit' => $this->fromCents($creditCents),
        ];
    }

    private function toCents(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function fromCents(int $amount): string
    {
        return number_format($amount / 100, 2, '.', '');
    }
}
