<?php

namespace App\Services;

use App\Models\HrmDisciplinaryAction;
use App\Models\HrmDisciplinaryCase;
use App\Models\HrmEmployee;
use App\Models\HrmEmployeeClearance;
use App\Models\HrmPosition;
use App\Models\HrmPromotion;
use App\Models\HrmSeparation;
use App\Models\HrmSeparationPayment;
use App\Models\HrmTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmEmployeeLifecycleService
{
    public function createPromotion(array $data): HrmPromotion
    {
        Gate::authorize('Create:HrmPromotion');

        return DB::transaction(function () use ($data) {
            $employee = HrmEmployee::query()->lockForUpdate()->findOrFail($data['employee_id']);
            $position = HrmPosition::query()->where('status', 'active')->findOrFail($data['new_position_id']);
            if ((int) $position->department_id !== (int) $employee->department_id || (int) $position->getKey() === (int) $employee->position_id) {
                throw ValidationException::withMessages(['new_position_id' => __('Promotion must select a different active position in the employee current department.')]);
            }
            $record = HrmPromotion::query()->create([...$data, 'reference_number' => app(CodeGenerator::class)->generate(new HrmPromotion, 'reference_number', 'PRM'), 'previous_position_id' => $employee->position_id, 'prepared_by' => auth()->id(), 'status' => 'draft']);
            app(HrmAuditService::class)->record('employee.promotion.created', $record, [], ['employee_id' => $employee->getKey(), 'previous_position_id' => $employee->position_id, 'new_position_id' => $position->getKey()]);

            return $record;
        });
    }

    public function createTransfer(array $data): HrmTransfer
    {
        Gate::authorize('Create:HrmTransfer');

        return DB::transaction(function () use ($data) {
            $employee = HrmEmployee::query()->lockForUpdate()->findOrFail($data['employee_id']);
            $position = HrmPosition::query()->where('status', 'active')->findOrFail($data['new_position_id']);
            if ((int) $position->department_id !== (int) $data['new_department_id']) {
                throw ValidationException::withMessages(['new_position_id' => __('The selected position must belong to the new department.')]);
            }
            if ((int) $employee->department_id === (int) $data['new_department_id'] && (int) $employee->position_id === (int) $position->getKey()) {
                throw ValidationException::withMessages(['new_department_id' => __('Choose a different department or position for the transfer.')]);
            }
            $budget = (int) $employee->department_id !== (int) $data['new_department_id'];
            $record = HrmTransfer::query()->create([...$data, 'reference_number' => app(CodeGenerator::class)->generate(new HrmTransfer, 'reference_number', 'TRF'), 'previous_department_id' => $employee->department_id, 'previous_position_id' => $employee->position_id, 'prepared_by' => auth()->id(), 'status' => 'draft', 'budget_review_required' => $budget, 'budget_review_approved' => ! $budget]);
            app(HrmAuditService::class)->record('employee.transfer.created', $record, [], ['employee_id' => $employee->getKey(), 'previous_department_id' => $employee->department_id, 'new_department_id' => $record->new_department_id, 'budget_review_required' => $budget]);

            return $record;
        });
    }

    public function advanceChange(string $kind, int $id, string $action): void
    {
        $class = $kind === 'promotion' ? HrmPromotion::class : HrmTransfer::class;
        $model = $class::query()->findOrFail($id);
        $permission = ucfirst($action).':'.($kind === 'promotion' ? 'HrmPromotion' : 'HrmTransfer');
        Gate::authorize($permission);
        DB::transaction(function () use ($model, $kind, $action): void {
            $model->refresh();
            if ($action === 'submit') {
                if ($model->status !== 'draft' || (int) $model->prepared_by !== (int) auth()->id()) {
                    throw ValidationException::withMessages(['status' => __('Only the preparer can submit a draft lifecycle change.')]);
                }
                $model->status = 'submitted';
            } elseif ($action === 'review') {
                if ($model->status !== 'submitted' || (int) $model->prepared_by === (int) auth()->id()) {
                    throw ValidationException::withMessages(['status' => __('A different authorized officer must review the submitted lifecycle change.')]);
                }
                $model->status = 'reviewed';
                $model->reviewed_by = auth()->id();
                $model->reviewed_at = now();
            } elseif ($action === 'approve') {
                if ($model->status !== 'reviewed' || in_array((int) auth()->id(), [(int) $model->prepared_by, (int) $model->reviewed_by], true)) {
                    throw ValidationException::withMessages(['status' => __('A different authorized manager must approve the reviewed lifecycle change.')]);
                }
                if ($kind === 'transfer' && $model->budget_review_required && ! $model->budget_review_approved) {
                    throw ValidationException::withMessages(['status' => __('Finance budget review approval is required before approving this transfer.')]);
                }
                $model->status = 'approved';
                $model->approved_by = auth()->id();
                $model->approved_at = now();
            } elseif ($action === 'effective') {
                if ($model->status !== 'approved' || $model->effective_date->isFuture()) {
                    throw ValidationException::withMessages(['status' => __('Only an approved lifecycle change on or after its effective date can take effect.')]);
                }
                $current = $model->employee()->lockForUpdate()->firstOrFail();
                if ((int) $current->position_id !== (int) $model->previous_position_id || ($kind === 'transfer' && (int) $current->department_id !== (int) $model->previous_department_id)) {
                    throw ValidationException::withMessages(['status' => __('Employee department or position changed after this request was prepared; review a new lifecycle request.')]);
                }
                if ($kind === 'promotion') {
                    $model->employee()->update(['position_id' => $model->new_position_id]);
                } else {
                    $model->employee()->update(['department_id' => $model->new_department_id, 'position_id' => $model->new_position_id]);
                }
                $model->status = 'effective';
                $model->effective_by = auth()->id();
                $model->became_effective_at = now();
            } else {
                throw ValidationException::withMessages(['status' => __('Unsupported lifecycle action.')]);
            }
            $model->save();
            app(HrmAuditService::class)->record('employee.'.$kind.'.'.$action, $model, [], ['status' => $model->status, 'actor_id' => auth()->id()]);
        });
    }

    public function approveTransferBudget(HrmTransfer $transfer): void
    {
        Gate::authorize('Approve:HrmTransferBudget');
        if (! $transfer->budget_review_required || $transfer->budget_review_approved || $transfer->status !== 'reviewed') {
            throw ValidationException::withMessages(['transfer' => __('This transfer has no pending finance budget review.')]);
        }
        $transfer->forceFill(['budget_review_approved' => true])->save();
        app(HrmAuditService::class)->record('employee.transfer.budget_approved', $transfer, [], ['approved_by' => auth()->id()]);
    }

    public function createDisciplinaryCase(array $data): HrmDisciplinaryCase
    {
        Gate::authorize('Create:HrmDisciplinaryCase');
        $case = HrmDisciplinaryCase::query()->create([...$data, 'case_number' => app(CodeGenerator::class)->generate(new HrmDisciplinaryCase, 'case_number', 'DSP'), 'reported_by' => auth()->id(), 'status' => 'reported']);
        app(HrmAuditService::class)->record('disciplinary_case.reported', $case, [], ['employee_id' => $case->employee_id, 'incident_date' => $case->incident_date]);

        return $case;
    }

    public function updateDisciplinaryCase(HrmDisciplinaryCase $case, array $data): void
    {
        Gate::authorize('Update:HrmDisciplinaryCase');
        if ($case->status === 'closed') {
            throw ValidationException::withMessages(['case' => __('Closed disciplinary cases cannot be changed.')]);
        }
        $next = ['reported' => 'under_investigation', 'under_investigation' => 'employee_response', 'employee_response' => 'decision', 'decision' => 'closed'];
        if (! in_array($data['status'] ?? null, [$case->status, $next[$case->status] ?? null], true)) {
            throw ValidationException::withMessages(['status' => __('Disciplinary cases must follow the investigation workflow in order.')]);
        }
        if (($data['status'] ?? null) === 'closed') {
            Gate::authorize('Close:HrmDisciplinaryCase');
        }
        $before = $case->only(['status', 'investigation_details', 'employee_response', 'decision', 'action_taken']);
        $case->fill($data);
        if ($case->status === 'decision') {
            if (blank($case->decision) || blank($case->action_taken)) {
                throw ValidationException::withMessages(['decision' => __('Record a decision and action before moving the case to decision.')]);
            } $case->decided_by = auth()->id();
            $case->decided_at = now();
        }
        if ($case->status === 'closed') {
            if (! $case->decided_at) {
                throw ValidationException::withMessages(['status' => __('A disciplinary case must have a recorded decision before closure.')]);
            } $case->closed_by = auth()->id();
            $case->closed_at = now();
        }
        $case->save();
        if ($case->action_taken && $case->status === 'decision') {
            HrmDisciplinaryAction::query()->firstOrCreate(['disciplinary_case_id' => $case->getKey(), 'action_type' => $case->action_taken], ['details' => $case->decision, 'effective_date' => $case->review_date, 'recorded_by' => auth()->id()]);
        }
        app(HrmAuditService::class)->record('disciplinary_case.updated', $case, $before, $case->only(['status', 'investigation_details', 'employee_response', 'decision', 'action_taken']));
    }

    public function createSeparation(array $data): HrmSeparation
    {
        Gate::authorize('Create:HrmSeparation');

        return DB::transaction(function () use ($data) {
            $employee = HrmEmployee::query()->lockForUpdate()->findOrFail($data['employee_id']);
            if (! in_array($employee->employment_status, ['active', 'on_leave'], true) || $employee->separations()->whereNotIn('status', ['completed', 'cancelled'])->exists()) {
                throw ValidationException::withMessages(['employee_id' => __('Employee must be active and have no open separation request.')]);
            }
            $record = HrmSeparation::query()->create([...$data, 'reference_number' => app(CodeGenerator::class)->generate(new HrmSeparation, 'reference_number', 'SEP'), 'prepared_by' => auth()->id(), 'status' => 'submitted']);
            foreach (['department', 'property', 'equipment', 'financial', 'hr'] as $type) {
                $record->clearances()->create(['clearance_type' => $type]);
            }
            app(HrmAuditService::class)->record('employee.separation.submitted', $record, [], ['employee_id' => $employee->getKey(), 'type' => $record->separation_type, 'last_working_date' => $record->last_working_date]);

            return $record;
        });
    }

    public function advanceSeparation(HrmSeparation $separation, string $action): void
    {
        Gate::authorize(($action === 'start_clearance' ? 'Clear' : ucfirst($action)).':HrmSeparation');
        DB::transaction(function () use ($separation, $action): void {
            $separation->refresh();
            if ($action === 'review') {
                if ($separation->status !== 'submitted' || (int) $separation->prepared_by === (int) auth()->id()) {
                    throw ValidationException::withMessages(['status' => __('A different authorized officer must review this separation.')]);
                } $separation->status = 'under_review';
                $separation->reviewed_by = auth()->id();
                $separation->reviewed_at = now();
            } elseif ($action === 'approve') {
                if ($separation->status !== 'under_review' || in_array((int) auth()->id(), [(int) $separation->prepared_by, (int) $separation->reviewed_by], true)) {
                    throw ValidationException::withMessages(['status' => __('A different authorized manager must approve this separation.')]);
                } $separation->status = 'approved';
                $separation->approved_by = auth()->id();
                $separation->approved_at = now();
            } elseif ($action === 'start_clearance') {
                if ($separation->status !== 'approved' || (int) $separation->approved_by === (int) auth()->id()) {
                    throw ValidationException::withMessages(['status' => __('A different authorized officer must begin clearance after separation approval.')]);
                } $separation->status = 'clearance';
            } elseif ($action === 'settle') {
                if ($separation->status !== 'clearance' || $separation->clearances()->whereNotIn('status', ['cleared', 'not_applicable'])->exists()) {
                    throw ValidationException::withMessages(['status' => __('All employee clearance items must be cleared before final settlement approval.')]);
                } if (in_array((int) auth()->id(), [(int) $separation->prepared_by, (int) $separation->approved_by], true)) {
                    throw ValidationException::withMessages(['status' => __('A different authorized officer must approve final settlement.')]);
                } $separation->status = 'final_settlement';
                $separation->settlement_approved_by = auth()->id();
                $separation->settlement_approved_at = now();
            } elseif ($action === 'complete') {
                if ($separation->status !== 'final_settlement') {
                    throw ValidationException::withMessages(['status' => __('Final settlement approval is required before completing separation.')]);
                } if ((int) $separation->settlement_approved_by === (int) auth()->id()) {
                    throw ValidationException::withMessages(['status' => __('A different authorized officer must complete the separation after settlement approval.')]);
                } $paid = (float) $separation->payments()->where('status', 'confirmed')->sum('amount');
                if ($paid + 0.005 < (float) $separation->final_payment) {
                    throw ValidationException::withMessages(['status' => __('Record the full approved final payment before completing separation.')]);
                } $employee = $separation->employee()->lockForUpdate()->firstOrFail();
                $employee->forceFill(['employment_status' => 'separated', 'separated_on' => $separation->last_working_date])->save();
                if ($employee->user) {
                    $employee->user->forceFill(['is_active' => false])->save();
                } if ($employee->teacherProfile) {
                    $employee->teacherProfile->forceFill(['employment_status' => 'inactive'])->save();
                } $separation->status = 'completed';
                $separation->completed_by = auth()->id();
                $separation->completed_at = now();
            } else {
                throw ValidationException::withMessages(['status' => __('Unsupported separation action.')]);
            }
            if ($action === 'start_clearance') {
                $separation->clearances()->update(['status' => 'pending']);
            }
            $separation->save();
            app(HrmAuditService::class)->record('employee.separation.'.$action, $separation, [], ['status' => $separation->status, 'actor_id' => auth()->id()]);
        });
    }

    public function recordSeparationPayment(HrmSeparation $separation, array $data): HrmSeparationPayment
    {
        Gate::authorize('Confirm:HrmSeparationPayment');

        return DB::transaction(function () use ($separation, $data) {
            $separation = HrmSeparation::query()->lockForUpdate()->findOrFail($separation->getKey());
            if ($separation->status !== 'final_settlement') {
                throw ValidationException::withMessages(['payment' => __('Final settlement must be approved before recording payment.')]);
            }
            if ((int) $separation->settlement_approved_by === (int) auth()->id()) {
                throw ValidationException::withMessages(['payment' => __('The final settlement approver cannot confirm its payment.')]);
            }
            $paid = (float) $separation->payments()->where('status', 'confirmed')->sum('amount');
            if ($paid + (float) $data['amount'] > (float) $separation->final_payment + 0.005) {
                throw ValidationException::withMessages(['amount' => __('Recorded payments cannot exceed the approved final settlement amount.')]);
            }
            $payment = $separation->payments()->create([...$data, 'status' => 'confirmed', 'confirmed_by' => auth()->id()]);
            app(HrmAuditService::class)->record('employee.separation.payment_confirmed', $payment, [], ['separation_id' => $separation->getKey(), 'amount' => $payment->amount, 'reference_number' => $payment->reference_number]);

            return $payment;
        });
    }

    public function updateClearance(HrmEmployeeClearance $clearance, array $data): void
    {
        Gate::authorize('Update:HrmEmployeeClearance');
        if ($clearance->separation->status !== 'clearance') {
            throw ValidationException::withMessages(['clearance' => __('Clearance can be updated only after the separation has been approved.')]);
        }
        $clearance->fill($data);
        $clearance->cleared_by = $clearance->status === 'cleared' ? auth()->id() : null;
        $clearance->cleared_at = $clearance->status === 'cleared' ? now() : null;
        $clearance->save();
        app(HrmAuditService::class)->record('employee.clearance.updated',$clearance,[],['separation_id' => $clearance->separation_id, 'status' => $clearance->status, 'actor_id' => auth()->id()]);
    }
}
