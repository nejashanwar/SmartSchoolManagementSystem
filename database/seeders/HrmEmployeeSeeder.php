<?php

namespace Database\Seeders;

use App\Models\HrmDepartment;
use App\Models\HrmEmployee;
use App\Models\HrmPosition;
use App\Models\TeacherProfile;
use App\Services\HrmAuditService;
use App\Services\HrmEmployeeNumberService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HrmEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $department = HrmDepartment::query()->firstOrCreate(
                ['code' => 'TEACHING'],
                ['name' => 'Teaching', 'status' => 'active'],
            );

            $position = HrmPosition::query()->firstOrCreate(
                ['code' => 'TEACHER'],
                [
                    'department_id' => $department->getKey(),
                    'title' => 'Teacher',
                    'status' => 'active',
                    'is_teaching_position' => true,
                ],
            );

            TeacherProfile::query()->with('user')->each(function (TeacherProfile $teacher) use ($department, $position): void {
                if (! $teacher->user) {
                    return;
                }

                $existing = HrmEmployee::query()
                    ->where('teacher_profile_id', $teacher->getKey())
                    ->orWhere('user_id', $teacher->user_id)
                    ->first();

                if ($existing) {
                    if (! $existing->teacher_profile_id) {
                        $existing->forceFill(['teacher_profile_id' => $teacher->getKey()])->save();
                    }

                    return;
                }

                $employee = HrmEmployee::query()->create([
                    'employee_number' => app(HrmEmployeeNumberService::class)->generate(),
                    'user_id' => $teacher->user_id,
                    'teacher_profile_id' => $teacher->getKey(),
                    'department_id' => $department->getKey(),
                    'position_id' => $position->getKey(),
                    // Keep the existing account's exact display name intact.
                    'first_name' => $teacher->user->name,
                    'phone' => $teacher->phone,
                    'email' => $teacher->user->email,
                    'employee_category' => 'teaching',
                    'employment_status' => $teacher->employment_status === 'active' ? 'active' : 'separated',
                    'joined_on' => $teacher->joined_on,
                ]);

                app(HrmAuditService::class)->record('employee.linked_existing_teacher', $employee, [], [
                    'teacher_profile_id' => $teacher->getKey(),
                    'user_id' => $teacher->user_id,
                    'employee_number' => $employee->employee_number,
                ]);
            });
        }, attempts: 3);
    }
}
