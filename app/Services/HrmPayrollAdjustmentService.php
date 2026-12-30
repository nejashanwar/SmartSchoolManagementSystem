<?php

namespace App\Services;

use App\Models\HrmPayrollAdjustment;
use App\Models\HrmPayrollItem;
use App\Models\HrmPayrollPeriod;
use App\Models\HrmPayrollRun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPayrollAdjustmentService
{
    public function request(HrmPayrollRun $run, ?HrmPayrollItem $item, array $data): HrmPayrollAdjustment
    {
        Gate::authorize('Create:HrmPayrollAdjustment');
        if (! in_array($run->status, ['approved', 'awaiting_finance_posting', 'posted'], true)) {
            throw ValidationException::withMessages(['run' => __('Payroll adjustments are only requested after the original run is approved.')]);
        }
        if (! $item || (int) $item->payroll_run_id !== (int) $run->getKey()) {
            throw ValidationException::withMessages(['item' => __('Select an employee item from the original payroll run for this adjustment.')]);
        }
        $targetPeriod = HrmPayrollPeriod::query()->findOrFail($data['apply_to_period_id']);
        $originalPeriod = $run->period()->firstOrFail();
        if ($targetPeriod->starts_on->lte($originalPeriod->ends_on)) {
            throw ValidationException::withMessages(['apply_to_period_id' => __('A payroll adjustment must target a later payroll period.')]);
        }
        $record = HrmPayrollAdjustment::query()->create([
            'payroll_run_id' => $run->getKey(), 'payroll_item_id' => $item->getKey(), 'apply_to_period_id' => $targetPeriod->getKey(),
            'adjustment_type' => $data['adjustment_type'], 'amount' => $data['amount'],
            'reason' => trim($data['reason']), 'supporting_document_path' => $data['supporting_document_path'] ?? null,
            'status' => 'submitted', 'requested_by' => auth()->id(),
        ]);
        app(HrmAuditService::class)->record('payroll.adjustment.submitted', $record, [], ['payroll_run_id' => $run->getKey(), 'payroll_item_id' => $item->getKey(), 'apply_to_period_id' => $targetPeriod->getKey(), 'type' => $record->adjustment_type, 'amount' => $record->amount, 'reason' => $record->reason]);

        return $record;
    }

    public function advance(HrmPayrollAdjustment $adjustment, string $action, ?string $notes = null): HrmPayrollAdjustment
    {
        $steps = [
            'hr_review' => ['Review:HrmPayrollAdjustment', 'submitted', 'hr_review'],
            'finance_review' => ['Verify:HrmPayrollAdjustment', 'hr_review', 'finance_review'],
            'approve' => ['Approve:HrmPayrollAdjustment', 'finance_review', 'approved'],
        ];
        if (! isset($steps[$action])) {
            throw ValidationException::withMessages(['adjustment' => __('Choose a valid payroll adjustment workflow action.')]);
        }
        [$permission, $expected, $next] = $steps[$action];
        Gate::authorize($permission);

        return DB::transaction(function () use ($adjustment, $action, $expected, $next, $notes): HrmPayrollAdjustment {
            $adjustment = HrmPayrollAdjustment::query()->lockForUpdate()->findOrFail($adjustment->getKey());
            if ($adjustment->status !== $expected) {
                throw ValidationException::withMessages(['adjustment' => __('Payroll adjustment is not at the required workflow stage.')]);
            }
            if ((int) $adjustment->requested_by === (int) auth()->id()) {
                throw ValidationException::withMessages(['adjustment' => __('The person who requested an adjustment cannot approve it.')]);
            }
            if ($action === 'finance_review' && (int) $adjustment->hr_reviewed_by === (int) auth()->id()) {
                throw ValidationException::withMessages(['adjustment' => __('HR and Finance adjustment reviewers must be different people.')]);
            }
            if ($action === 'approve' && ((int) $adjustment->hr_reviewed_by === (int) auth()->id() || (int) $adjustment->finance_reviewed_by === (int) auth()->id())) {
                throw ValidationException::withMessages(['adjustment' => __('The final adjustment approver must be separate from both reviewers.')]);
            }
            $before = ['status' => $adjustment->status];
            $fields = ['status' => $next, 'reviewed_at' => now()];
            if ($action === 'hr_review') {
                $fields['hr_reviewed_by'] = auth()->id();
            }
            if ($action === 'finance_review') {
                $fields['finance_reviewed_by'] = auth()->id();
            }
            if ($action === 'approve') {
                $fields['approved_by'] = auth()->id();
            }
            $adjustment->forceFill($fields)->save();
            app(HrmAuditService::class)->record('payroll.adjustment.'.$action, $adjustment, $before, ['status' => $next, 'notes' => $notes, 'actor_id' => auth()->id()]);

            return $adjustment;
        }, attempts: 3);
    }

    public function reject(HrmPayrollAdjustment $adjustment, string $reason): HrmPayrollAdjustment
    {
        Gate::authorize('Reject:HrmPayrollAdjustment');
        if (! in_array($adjustment->status, ['submitted', 'hr_review', 'finance_review'], true) || blank(trim($reason))) {
            throw ValidationException::withMessages(['reason' => __('A pending payroll adjustment and rejection reason are required.')]);
        }
        $before = ['status' => $adjustment->status, 'reason' => $adjustment->reason];
        $adjustment->forceFill(['status' => 'rejected', 'reason' => $adjustment->reason."\nRejection reason: ".trim($reason), 'reviewed_at' => now()])->save();
        app(HrmAuditService::class)->record('payroll.adjustment.rejected', $adjustment, $before, ['status' => 'rejected', 'reason' => $reason, 'actor_id' => auth()->id()]);

        return $adjustment;
    }
}
