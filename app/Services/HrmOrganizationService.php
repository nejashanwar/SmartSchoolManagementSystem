<?php

namespace App\Services;

use App\Models\HrmDepartment;
use App\Models\HrmPosition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HrmOrganizationService
{
    public function saveDepartment(array $data, ?HrmDepartment $department = null): HrmDepartment
    {
        $department ? Gate::authorize('update', $department) : Gate::authorize('create', HrmDepartment::class);

        return DB::transaction(function () use ($data, $department): HrmDepartment {
            $record = $department ?? new HrmDepartment;
            $before = $record->exists ? $record->only(['name', 'code', 'description', 'head_employee_id', 'status']) : [];
            $record->fill($data)->save();

            app(HrmAuditService::class)->record(
                $department ? 'department.updated' : 'department.created',
                $record,
                $before,
                $record->only(['name', 'code', 'description', 'head_employee_id', 'status']),
            );

            return $record;
        });
    }

    public function savePosition(array $data, ?HrmPosition $position = null): HrmPosition
    {
        $position ? Gate::authorize('update', $position) : Gate::authorize('create', HrmPosition::class);

        if ($position && $position->employees()->exists()) {
            if ((int) $position->department_id !== (int) $data['department_id']) {
                throw ValidationException::withMessages([
                    'department_id' => __('Positions assigned to employees cannot be moved directly. Use the approved transfer workflow.'),
                ]);
            }

            if ((bool) $position->is_teaching_position !== (bool) $data['is_teaching_position']) {
                throw ValidationException::withMessages([
                    'is_teaching_position' => __('The teaching classification cannot change while employees hold this position.'),
                ]);
            }
        }

        return DB::transaction(function () use ($data, $position): HrmPosition {
            $record = $position ?? new HrmPosition;
            $before = $record->exists ? $record->only([
                'department_id', 'title', 'code', 'description', 'minimum_qualification',
                'salary_grade_reference', 'status', 'is_teaching_position',
            ]) : [];
            $record->fill($data)->save();

            app(HrmAuditService::class)->record(
                $position ? 'position.updated' : 'position.created',
                $record,
                $before,
                $record->only([
                    'department_id', 'title', 'code', 'description', 'minimum_qualification',
                    'salary_grade_reference', 'status', 'is_teaching_position',
                ]),
            );

            return $record;
        });
    }
}
