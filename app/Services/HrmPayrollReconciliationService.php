<?php

namespace App\Services;

use App\Models\HrmPayrollReconciliation;
use App\Models\HrmPayrollRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPayrollReconciliationService
{
    public function reconcile(HrmPayrollRun $run, ?string $reason = null): HrmPayrollReconciliation
    {
        Gate::authorize('Reconcile:HrmPayrollRun');
        $run = app(HrmPayrollService::class)->syncFinanceStatus($run);

        return DB::transaction(function () use ($run, $reason): HrmPayrollReconciliation {
            $run = HrmPayrollRun::query()->with(['journalEntry.lines', 'items.payments'])->findOrFail($run->getKey());
            $confirmed = 0.0;
            $reversed = 0.0;
            $outstanding = 0.0;
            foreach ($run->items as $item) {
                $confirmed += (float) $item->payments->where('status', 'confirmed')->sum('amount');
                $reversed += (float) $item->payments->where('status', 'reversed')->sum('amount');
                $outstanding += max(0, (float) $item->net_salary - ((float) $item->payments->where('status', 'confirmed')->sum('amount') - (float) $item->payments->where('status', 'reversed')->sum('amount')));
            }
            $netPaid = max(0, $confirmed - $reversed);
            $journalAmount = $run->journalEntry ? (float) $run->journalEntry->lines->sum('debit') : 0.0;
            $expectedJournal = (float) $run->gross_total + (float) $run->employer_cost_total;
            $journalMismatch = $run->journalEntry && abs($journalAmount - $expectedJournal) > 0.01;
            $status = match (true) {
                $journalMismatch => 'mismatch',
                ! $run->journalEntry || $run->journalEntry->status !== 'posted' => 'pending',
                $netPaid <= 0 => 'pending',
                $outstanding > 0 => 'partially_matched',
                default => 'matched',
            };

            return HrmPayrollReconciliation::query()->create([
                'payroll_run_id' => $run->getKey(), 'journal_entry_id' => $run->journal_entry_id,
                'approved_payroll_amount' => $run->net_total, 'journal_amount' => $journalAmount,
                'payment_amount' => $netPaid, 'outstanding_amount' => $outstanding,
                'status' => $status, 'reason' => $reason,
                'responsible_user_id' => $status === 'mismatch' ? auth()->id() : null,
                'snapshot' => ['journal_status' => $run->journalEntry?->status, 'expected_journal_debit' => $expectedJournal,
                    'confirmed_payments' => $confirmed, 'reversed_payments' => $reversed, 'outstanding' => $outstanding],
            ]);
        }, attempts: 3);
    }

    public function resolve(HrmPayrollReconciliation $reconciliation, string $reason): HrmPayrollReconciliation
    {
        Gate::authorize('Resolve:HrmPayrollReconciliation');
        if ($reconciliation->status !== 'mismatch' || blank(trim($reason))) {
            throw ValidationException::withMessages(['reason' => __('Only a mismatched reconciliation can be resolved, and a reason is required.')]);
        }
        $before = ['status' => $reconciliation->status];
        $reconciliation->forceFill(['status' => 'resolved', 'reason' => trim($reason), 'resolved_by' => auth()->id(), 'resolved_at' => now()])->save();
        app(HrmAuditService::class)->record('payroll.reconciliation.resolved', $reconciliation, $before, ['status' => 'resolved', 'reason' => $reason]);

        return $reconciliation;
    }
}
