<?php

namespace App\Services;

use App\Models\HrmPayrollReconciliation;
use App\Models\HrmPayrollRun;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPayrollReconciliationService
{
    public function reconcile(
        HrmPayrollRun $run,
        ?string $reason = null
    ): HrmPayrollReconciliation {
        return app(HrmPayrollService::class)->reconcilePayrollRun($run, $reason);
    }

    public function resolve(
        HrmPayrollReconciliation $reconciliation,
        string $reason
    ): HrmPayrollReconciliation {
        Gate::authorize('Resolve:HrmPayrollReconciliation');

        if ($reconciliation->status !== 'mismatch' || blank(trim($reason))) {
            throw ValidationException::withMessages([
                'reason' => __('Only a mismatched reconciliation can be resolved, and a reason is required.'),
            ]);
        }

        $before = ['status' => $reconciliation->status];

        $reconciliation->forceFill([
            'status' => 'resolved',
            'reason' => trim($reason),
            'resolved_by' => auth()->id(),
            'resolved_at' => now(),
        ])->save();

        app(HrmAuditService::class)->record(
            'payroll.reconciliation.resolved',
            $reconciliation,
            $before,
            ['status' => 'resolved', 'reason' => $reason]
        );

        return $reconciliation->fresh();
    }
}
