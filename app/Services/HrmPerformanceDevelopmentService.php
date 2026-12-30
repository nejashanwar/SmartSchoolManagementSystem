<?php

namespace App\Services;

use App\Models\HrmDevelopmentPlan;
use App\Models\HrmEmployee;
use App\Models\HrmEmployeeTraining;
use App\Models\HrmPerformanceCriterion;
use App\Models\HrmPerformanceReview;
use App\Models\HrmTrainingProgram;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmPerformanceDevelopmentService
{
    public function saveCriterion(array $data, ?HrmPerformanceCriterion $criterion = null): HrmPerformanceCriterion
    {
        Gate::authorize($criterion ? 'Update:HrmPerformanceCriterion' : 'Create:HrmPerformanceCriterion');
        if ((float) $data['weight'] <= 0 || (float) $data['maximum_score'] <= 0) {
            throw ValidationException::withMessages(['weight' => __('Criterion weight and maximum score must be greater than zero.')]);
        }
        $record = $criterion ?? new HrmPerformanceCriterion;
        $before = $record->exists ? $record->only(['name', 'category', 'weight', 'maximum_score', 'is_active']) : [];
        $record->fill($data);
        if (! $record->exists) {
            $record->created_by = auth()->id();
        }
        $record->save();
        app(HrmAuditService::class)->record($criterion ? 'performance_criterion.updated' : 'performance_criterion.created', $record, $before, $record->only(['code', 'name', 'category', 'weight', 'maximum_score', 'is_active']));

        return $record;
    }

    public function saveReview(array $data, ?HrmPerformanceReview $review = null): HrmPerformanceReview
    {
        Gate::authorize($review ? 'Update:HrmPerformanceReview' : 'Create:HrmPerformanceReview');

        return DB::transaction(function () use ($data, $review): HrmPerformanceReview {
            $employee = HrmEmployee::query()->findOrFail($data['employee_id']);
            if ($data['period_ends_on'] < $data['period_starts_on']) {
                throw ValidationException::withMessages(['period_ends_on' => __('Performance review period end must follow its start.')]);
            }
            if ((int) $data['reviewer_id'] === (int) auth()->id()) {
                throw ValidationException::withMessages(['reviewer_id' => __('A performance review preparer cannot be its assigned reviewer.')]);
            }
            $record = $review ?? new HrmPerformanceReview;
            if ($record->exists && $record->status !== 'draft') {
                throw ValidationException::withMessages(['review' => __('Only draft performance reviews can be changed.')]);
            }
            if ($record->exists && (int) $record->prepared_by !== (int) auth()->id()) {
                throw ValidationException::withMessages(['review' => __('Only the preparer can change a draft performance review.')]);
            }
            $overlap = HrmPerformanceReview::query()->where('employee_id', $employee->getKey())
                ->whereDate('period_starts_on', '<=', $data['period_ends_on'])->whereDate('period_ends_on', '>=', $data['period_starts_on']);
            if ($record->exists) {
                $overlap->whereKeyNot($record->getKey());
            }
            if ($overlap->exists()) {
                throw ValidationException::withMessages(['period_starts_on' => __('This employee already has a performance review overlapping the selected period.')]);
            }
            $before = $record->exists ? $record->only(['employee_id', 'reviewer_id', 'period_starts_on', 'period_ends_on']) : [];
            $record->fill(collect($data)->except('scores')->all());
            if (! $record->exists) {
                $record->review_number = app(CodeGenerator::class)->generate($record, 'review_number', 'PRF');
                $record->status = 'draft';
                $record->prepared_by = auth()->id();
            }
            $record->save();
            $record->items()->delete();
            $totalWeighted = 0.0;
            $totalWeight = 0.0;
            $maxWeighted = 0.0;
            foreach ($data['scores'] as $criterionId => $scoreData) {
                $criterion = HrmPerformanceCriterion::query()->where('is_active', true)->findOrFail($criterionId);
                if (($criterion->department_id && (int) $criterion->department_id !== (int) $employee->department_id)
                    || ($criterion->position_id && (int) $criterion->position_id !== (int) $employee->position_id)) {
                    continue;
                }
                $score = (float) $scoreData['score'];
                if ($score < 0 || $score > (float) $criterion->maximum_score) {
                    throw ValidationException::withMessages(['scores.'.$criterionId.'.score' => __('Score must be between zero and the criterion maximum.')]);
                }
                $weight = (float) $criterion->weight;
                $totalWeighted += $score * $weight;
                $totalWeight += $weight;
                $maxWeighted += (float) $criterion->maximum_score * $weight;
                $record->items()->create([
                    'performance_criterion_id' => $criterion->getKey(),
                    'criterion_snapshot' => ['code' => $criterion->code, 'name' => $criterion->name, 'category' => $criterion->category],
                    'score' => $score, 'maximum_score' => $criterion->maximum_score, 'weight' => $weight,
                    'weighted_score' => $score * $weight, 'comments' => $scoreData['comments'] ?? null,
                ]);
            }
            if ($totalWeight <= 0) {
                throw ValidationException::withMessages(['scores' => __('Add at least one applicable active performance criterion and score.')]);
            }
            $record->forceFill([
                'total_score' => $totalWeighted, 'maximum_score' => $maxWeighted,
                'percentage_score' => $maxWeighted > 0 ? round($totalWeighted / $maxWeighted * 100, 3) : 0,
            ])->save();
            app(HrmAuditService::class)->record($review ? 'performance_review.updated' : 'performance_review.created', $record, $before, [
                'employee_id' => $record->employee_id, 'reviewer_id' => $record->reviewer_id,
                'total_score' => $record->total_score, 'maximum_score' => $record->maximum_score,
            ]);

            return $record->load('items');
        }, attempts: 3);
    }

    public function submitReview(HrmPerformanceReview $review): HrmPerformanceReview
    {
        Gate::authorize('Submit:HrmPerformanceReview');
        if ($review->status !== 'draft' || (int) $review->prepared_by !== (int) auth()->id()) {
            throw ValidationException::withMessages(['review' => __('Only the preparer can submit a draft performance review.')]);
        }
        $review->forceFill(['status' => 'submitted'])->save();
        app(HrmAuditService::class)->record('performance_review.submitted', $review, ['status' => 'draft'], ['status' => 'submitted']);

        return $review;
    }

    public function review(HrmPerformanceReview $review, ?string $comments = null): HrmPerformanceReview
    {
        Gate::authorize('Review:HrmPerformanceReview');
        if ($review->status !== 'submitted' || (int) $review->reviewer_id !== (int) auth()->id()) {
            throw ValidationException::withMessages(['review' => __('Only the assigned reviewer can review a submitted performance review.')]);
        }
        $review->forceFill(['status' => 'reviewed', 'reviewed_by' => auth()->id(), 'reviewed_at' => now(), 'comments' => $comments ?: $review->comments])->save();
        app(HrmAuditService::class)->record('performance_review.reviewed', $review, ['status' => 'submitted'], ['status' => 'reviewed', 'reviewed_by' => auth()->id()]);

        return $review;
    }

    public function approve(HrmPerformanceReview $review): HrmPerformanceReview
    {
        Gate::authorize('Approve:HrmPerformanceReview');
        if ($review->status !== 'reviewed' || (int) $review->prepared_by === (int) auth()->id() || (int) $review->reviewed_by === (int) auth()->id()) {
            throw ValidationException::withMessages(['review' => __('A different authorized manager must approve the reviewed performance result.')]);
        }
        $review->forceFill(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()])->save();
        app(HrmAuditService::class)->record('performance_review.approved', $review, ['status' => 'reviewed'], ['status' => 'approved', 'approved_by' => auth()->id()]);

        return $review;
    }

    public function acknowledge(HrmPerformanceReview $review, ?string $feedback): HrmPerformanceReview
    {
        Gate::authorize('AcknowledgeOwn:HrmPerformanceReview');
        if ($review->status !== 'approved' || (int) $review->employee?->user_id !== (int) auth()->id()) {
            throw ValidationException::withMessages(['review' => __('Only the reviewed employee can acknowledge an approved performance review.')]);
        }
        $review->forceFill(['status' => 'acknowledged', 'employee_feedback' => $feedback, 'acknowledged_at' => now()])->save();
        app(HrmAuditService::class)->record('performance_review.acknowledged', $review, ['status' => 'approved'], ['status' => 'acknowledged', 'employee_feedback' => $feedback]);

        return $review;
    }

    public function saveTrainingProgram(array $data, ?HrmTrainingProgram $program = null): HrmTrainingProgram
    {
        Gate::authorize($program ? 'Update:HrmTrainingProgram' : 'Create:HrmTrainingProgram');
        if ($data['ends_on'] < $data['starts_on']) {
            throw ValidationException::withMessages(['ends_on' => __('Training end date must follow its start date.')]);
        }
        $record = $program ?? new HrmTrainingProgram;
        if ($record->exists && $record->employeeTrainings()->whereIn('completion_status', ['registered', 'attended'])->exists() && $data['status'] === 'cancelled') {
            throw ValidationException::withMessages(['status' => __('Training with active employee registrations cannot be cancelled until registrations are resolved.')]);
        }
        $record->fill($data);
        if (! $record->exists) {
            $record->created_by = auth()->id();
        }
        $record->save();
        app(HrmAuditService::class)->record($program ? 'training_program.updated' : 'training_program.created', $record, [], $record->only(['code', 'title', 'starts_on', 'ends_on', 'budget', 'status']));

        return $record;
    }

    public function registerEmployee(int $programId, int $employeeId): HrmEmployeeTraining
    {
        Gate::authorize('Register:HrmEmployeeTraining');

        return DB::transaction(function () use ($programId, $employeeId): HrmEmployeeTraining {
            $program = HrmTrainingProgram::query()->lockForUpdate()->findOrFail($programId);
            $employee = HrmEmployee::query()->findOrFail($employeeId);
            if (! in_array($employee->employment_status, ['active', 'on_leave'], true)) {
                throw ValidationException::withMessages(['employee_id' => __('Only active employees can be registered for training.')]);
            }
            if ($program->status !== 'open' || $program->starts_on->lt(today())) {
                throw ValidationException::withMessages(['program' => __('Only an open future training program accepts registrations.')]);
            }
            if ($program->capacity && $program->employeeTrainings()->whereIn('completion_status', ['registered', 'attended'])->count() >= $program->capacity) {
                throw ValidationException::withMessages(['program' => __('Training program capacity has been reached.')]);
            }
            $record = HrmEmployeeTraining::query()->firstOrNew(['employee_id' => $employee->getKey(), 'training_program_id' => $program->getKey()]);
            if ($record->exists && $record->completion_status !== 'cancelled') {
                throw ValidationException::withMessages(['employee_id' => __('Employee is already registered for this training program.')]);
            }
            $record->fill(['registered_on' => today(), 'attended' => false, 'completion_status' => 'registered', 'recorded_by' => auth()->id()])->save();
            app(HrmAuditService::class)->record('employee_training.registered', $record, [], ['employee_id' => $employee->getKey(), 'training_program_id' => $program->getKey()]);

            return $record;
        }, attempts: 3);
    }

    public function updateEmployeeTraining(HrmEmployeeTraining $training, array $data): HrmEmployeeTraining
    {
        Gate::authorize('Update:HrmEmployeeTraining');
        if ($data['completion_status'] === 'completed' && ! $data['attended']) {
            throw ValidationException::withMessages(['attended' => __('An employee must be marked as attended before training can be completed.')]);
        }
        if ($data['completion_status'] === 'attended' && ! $data['attended']) {
            throw ValidationException::withMessages(['attended' => __('Mark attendance before setting the training status to attended.')]);
        }
        $before = $training->only(['attended', 'completion_status', 'assessment_result', 'feedback', 'certificate_path']);
        $training->fill($data);
        $training->recorded_by = auth()->id();
        if ($training->completion_status === 'completed' && ! $training->completed_at) {
            $training->completed_at = now();
        }
        $training->save();
        app(HrmAuditService::class)->record('employee_training.updated', $training, $before, $training->only(['attended', 'completion_status', 'assessment_result', 'feedback', 'certificate_name']));

        return $training;
    }

    public function saveDevelopmentPlan(array $data, ?HrmDevelopmentPlan $plan = null): HrmDevelopmentPlan
    {
        Gate::authorize($plan ? 'Update:HrmDevelopmentPlan' : 'Create:HrmDevelopmentPlan');
        if ((int) $data['progress_percent'] >= 100) {
            $data['status'] = 'completed';
        }
        $record = $plan ?? new HrmDevelopmentPlan;
        $before = $record->exists ? $record->only(['objective', 'progress_percent', 'status', 'progress_notes', 'review_notes']) : [];
        $record->fill($data);
        if (! $record->exists) {
            $record->created_by = auth()->id();
        }
        $record->save();
        app(HrmAuditService::class)->record($plan ? 'development_plan.updated' : 'development_plan.created', $record, $before, $record->only(['employee_id', 'objective', 'target_date', 'progress_percent', 'status']));

        return $record;
    }

    public function reviewDevelopmentPlan(HrmDevelopmentPlan $plan, ?string $notes): HrmDevelopmentPlan
    {
        Gate::authorize('Review:HrmDevelopmentPlan');
        $plan->forceFill(['reviewer_id' => auth()->id(), 'review_notes' => $notes, 'reviewed_at' => now()])->save();
        app(HrmAuditService::class)->record('development_plan.reviewed', $plan, [], ['progress_percent' => $plan->progress_percent, 'review_notes' => $notes]);

        return $plan;
    }
}
