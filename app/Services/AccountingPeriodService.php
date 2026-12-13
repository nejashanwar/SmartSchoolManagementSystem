<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\AuditEvent;
use App\Models\FiscalYear;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingPeriodService
{
    /**
     * Generate consecutive monthly periods covering the fiscal year.
     * Existing periods are never overwritten.
     */
    public function generateForFiscalYear(
        FiscalYear $fiscalYear,
        User $actor,
    ): array {
        return DB::transaction(function () use ($fiscalYear, $actor): array {
            $year = FiscalYear::query()
                ->lockForUpdate()
                ->findOrFail($fiscalYear->id);

            if (! $year->isOpen()) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'Accounting periods can only be generated for an open fiscal year.',
                ]);
            }

            if (AccountingPeriod::query()
                ->where('fiscal_year_id', $year->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'Accounting periods already exist for this fiscal year. Existing periods will not be overwritten.',
                ]);
            }

            $yearStart = Carbon::parse($year->starts_on)->startOfDay();
            $yearEnd = Carbon::parse($year->ends_on)->startOfDay();

            if ($yearStart->gt($yearEnd)) {
                throw ValidationException::withMessages([
                    'fiscal_year' => 'The fiscal year start date must not be after its end date.',
                ]);
            }

            $periods = [];
            $cursor = $yearStart->copy();
            $number = 1;

            while ($cursor->lte($yearEnd)) {
                $periodStart = $cursor->copy();
                $periodEnd = $cursor->copy()->endOfMonth();

                if ($periodEnd->gt($yearEnd)) {
                    $periodEnd = $yearEnd->copy();
                }

                $period = AccountingPeriod::query()->create([
                    'fiscal_year_id' => $year->id,
                    'period_number' => $number,
                    'name' => $periodStart->format('F Y'),
                    'starts_on' => $periodStart->toDateString(),
                    'ends_on' => $periodEnd->toDateString(),
                    'status' => AccountingPeriod::STATUS_OPEN,
                ]);

                $periods[] = $period;

                $cursor = $periodEnd->copy()->addDay();
                $number++;
            }

            AuditEvent::record(
                'finance.accounting_periods.generated',
                $year,
                [
                    'period_count' => count($periods),
                    'first_period' => $periods[0]->starts_on->toDateString(),
                    'last_period' => $periods[count($periods) - 1]->ends_on->toDateString(),
                ],
                causer: $actor,
            );

            return $periods;
        });
    }

    public function close(AccountingPeriod $period, User $actor): AccountingPeriod
    {
        return DB::transaction(function () use ($period, $actor): AccountingPeriod {
            $locked = AccountingPeriod::query()
                ->lockForUpdate()
                ->findOrFail($period->id);

            if ($locked->status !== AccountingPeriod::STATUS_OPEN) {
                throw ValidationException::withMessages([
                    'period' => 'Only an open accounting period can be closed.',
                ]);
            }

            $this->ensureNoUnfinalizedJournals($locked);

            $locked->update([
                'status' => AccountingPeriod::STATUS_CLOSED,
                'closed_by' => $actor->id,
                'closed_at' => now(),
            ]);

            AuditEvent::record(
                'finance.accounting_period.closed',
                $locked,
                [
                    'period_number' => $locked->period_number,
                    'starts_on' => $locked->starts_on->toDateString(),
                    'ends_on' => $locked->ends_on->toDateString(),
                ],
                causer: $actor,
            );

            return $locked->refresh();
        });
    }

    public function lock(AccountingPeriod $period, User $actor): AccountingPeriod
    {
        return DB::transaction(function () use ($period, $actor): AccountingPeriod {
            $locked = AccountingPeriod::query()
                ->lockForUpdate()
                ->findOrFail($period->id);

            if ($locked->status !== AccountingPeriod::STATUS_CLOSED) {
                throw ValidationException::withMessages([
                    'period' => 'Only a closed accounting period can be locked.',
                ]);
            }

            $this->ensureNoUnfinalizedJournals($locked);

            $locked->update([
                'status' => AccountingPeriod::STATUS_LOCKED,
                'locked_by' => $actor->id,
                'locked_at' => now(),
            ]);

            AuditEvent::record(
                'finance.accounting_period.locked',
                $locked,
                [
                    'period_number' => $locked->period_number,
                    'starts_on' => $locked->starts_on->toDateString(),
                    'ends_on' => $locked->ends_on->toDateString(),
                ],
                causer: $actor,
            );

            return $locked->refresh();
        });
    }

    private function ensureNoUnfinalizedJournals(AccountingPeriod $period): void
    {
        $hasUnfinalized = DB::table('journal_entries')
            ->where('fiscal_year_id', $period->fiscal_year_id)
            ->whereBetween('entry_date', [
                $period->starts_on->toDateString(),
                $period->ends_on->toDateString(),
            ])
            ->whereIn('status', ['draft', 'submitted', 'approved'])
            ->exists();

        if ($hasUnfinalized) {
            throw ValidationException::withMessages([
                'period' => 'This period cannot be closed while draft, submitted, or approved journal entries remain unposted.',
            ]);
        }
    }
}
