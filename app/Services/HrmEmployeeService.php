<?php

namespace App\Services;

use App\Models\HrmEmployee;
use App\Models\HrmEmployeeEmergencyContact;
use App\Models\HrmEmployeeQualification;
use App\Models\HrmPosition;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class HrmEmployeeService
{
    private const NON_TEACHING_ACCOUNT_ROLES = [
        'HR_OFFICER',
        'PAYROLL_OFFICER',
        'ATTENDANCE_OFFICER',
        'DEPARTMENT_HEAD',
        'HR_EMPLOYEE',
    ];

    public function create(array $data): array
    {
        Gate::authorize('create', HrmEmployee::class);

        return DB::transaction(function () use ($data): array {
            $position = HrmPosition::query()->with('department')->findOrFail($data['position_id']);

            if ((int) $position->department_id !== (int) $data['department_id']) {
                throw ValidationException::withMessages([
                    'position_id' => __('Choose a position belonging to the selected department.'),
                ]);
            }

            if ($position->status !== 'active' || $position->department->status !== 'active') {
                throw ValidationException::withMessages([
                    'position_id' => __('Only active departments and positions can be assigned to a new employee.'),
                ]);
            }

            $employeeNumber = app(HrmEmployeeNumberService::class)->generate();
            $fullName = $this->fullName($data);
            $needsAccount = $position->is_teaching_position || (bool) ($data['create_user_account'] ?? false);
            $user = null;
            $temporaryPassword = null;

            if ($needsAccount) {
                if (blank($data['email'] ?? null)) {
                    throw ValidationException::withMessages([
                        'email' => __('An email address is required when creating a staff login account.'),
                    ]);
                }

                $roleName = $position->is_teaching_position ? 'TEACHER' : ($data['account_role'] ?? null);

                if (! $position->is_teaching_position) {
                    Gate::authorize('assignRole', HrmEmployee::class);

                    if (! in_array($roleName, self::NON_TEACHING_ACCOUNT_ROLES, true)) {
                        throw ValidationException::withMessages([
                            'account_role' => __('Choose an approved staff account role.'),
                        ]);
                    }
                }

                $role = Role::query()->where('guard_name', 'web')->where('name', $roleName)->first();

                if (! $role) {
                    throw ValidationException::withMessages([
                        'account_role' => __('The selected account role is not configured.'),
                    ]);
                }

                $temporaryPassword = Str::password(32);
                $user = User::query()->create([
                    'name' => $fullName,
                    'email' => strtolower(trim($data['email'])),
                    'username' => Str::lower($employeeNumber),
                    'password' => $temporaryPassword,
                    'is_active' => in_array($data['employment_status'] ?? 'active', ['active', 'on_leave'], true),
                    'must_change_password' => true,
                ]);

                $user->assignRole($role);
            }

            $teacherProfile = null;

            if ($position->is_teaching_position) {
                $teacherProfile = TeacherProfile::query()->firstOrCreate(
                    ['user_id' => $user->getKey()],
                    ['employment_status' => in_array($data['employment_status'] ?? 'active', ['active', 'on_leave'], true) ? 'active' : 'inactive'],
                );
            }

            $employeeData = $this->employeeAttributes($data, $position, $employeeNumber, $user);
            $employee = HrmEmployee::query()->create([
                ...$employeeData,
                'teacher_profile_id' => $teacherProfile?->getKey(),
            ]);

            $this->saveEmergencyContact($employee, $data);
            $this->saveQualifications($employee, $data['qualifications'] ?? []);

            if ($teacherProfile) {
                $teacherProfile->forceFill([
                    'phone' => $employee->phone,
                    'joined_on' => $employee->joined_on,
                    'employment_status' => in_array($data['employment_status'] ?? 'active', ['active', 'on_leave'], true) ? 'active' : 'inactive',
                ])->save();
            }

            app(HrmAuditService::class)->record('employee.created', $employee, [], [
                'employee_number' => $employee->employee_number,
                'department_id' => $employee->department_id,
                'position_id' => $employee->position_id,
                'employment_status' => $employee->employment_status,
                'user_id' => $employee->user_id,
                'teacher_profile_id' => $employee->teacher_profile_id,
            ]);

            if ($user) {
                app(HrmAuditService::class)->record('employee.user_account_created', $employee, [], [
                    'user_id' => $user->getKey(),
                    'role' => $roleName,
                    'username' => $user->username,
                    'must_change_password' => true,
                ]);
            }

            return [
                'employee' => $employee->load(['department', 'position', 'user', 'teacherProfile']),
                'temporary_credentials' => $user ? [
                    'email' => $user->email,
                    'username' => $user->username,
                    'password' => $temporaryPassword,
                    'role' => $roleName,
                ] : null,
            ];
        }, attempts: 3);
    }

    public function update(HrmEmployee $employee, array $data): HrmEmployee
    {
        Gate::authorize('update', $employee);

        return DB::transaction(function () use ($employee, $data): HrmEmployee {
            $employee->loadMissing(['user', 'teacherProfile', 'position']);
            $before = $employee->only([
                'first_name', 'middle_name', 'last_name', 'gender', 'date_of_birth',
                'phone', 'email', 'address', 'employee_category', 'employment_type',
                'employment_status', 'joined_on', 'work_location',
            ]);

            $data['department_id'] = $employee->department_id;
            $data['position_id'] = $employee->position_id;
            $position = $employee->position;

            if ($position->is_teaching_position && ! $employee->teacher_profile_id) {
                throw ValidationException::withMessages([
                    'position_id' => __('A teacher must be linked through the teacher registration workflow.'),
                ]);
            }

            $employee->fill($this->employeeAttributes(
                $data,
                $position,
                $employee->employee_number,
                $employee->user,
            ))->save();

            if ($employee->user) {
                $employee->user->forceFill([
                    'name' => $employee->full_name,
                    'email' => filled($employee->email) ? strtolower(trim($employee->email)) : $employee->user->email,
                    'is_active' => in_array($employee->employment_status, ['active', 'on_leave'], true),
                ])->save();
            }

            if ($employee->teacherProfile) {
                $employee->teacherProfile->forceFill([
                    'phone' => $employee->phone,
                    'joined_on' => $employee->joined_on,
                    'employment_status' => in_array($employee->employment_status, ['active', 'on_leave'], true) ? 'active' : 'inactive',
                ])->save();
            }

            $this->saveEmergencyContact($employee, $data);
            $this->saveQualifications($employee, $data['qualifications'] ?? []);

            app(HrmAuditService::class)->record(
                'employee.updated',
                $employee,
                $before,
                $employee->only(array_keys($before)),
            );

            return $employee->fresh(['department', 'position', 'user', 'teacherProfile']);
        }, attempts: 3);
    }

    private function employeeAttributes(array $data, HrmPosition $position, string $employeeNumber, ?User $user): array
    {
        return [
            'employee_number' => $employeeNumber,
            'user_id' => $user?->getKey(),
            'department_id' => $position->department_id,
            'position_id' => $position->getKey(),
            'supervisor_id' => filled($data['supervisor_id'] ?? null) ? (int) $data['supervisor_id'] : null,
            'first_name' => trim($data['first_name']),
            'middle_name' => filled($data['middle_name'] ?? null) ? trim($data['middle_name']) : null,
            'last_name' => filled($data['last_name'] ?? null) ? trim($data['last_name']) : null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => filled($data['email'] ?? null) ? strtolower(trim($data['email'])) : null,
            'address' => $data['address'] ?? null,
            'employee_category' => $position->is_teaching_position ? 'teaching' : ($data['employee_category'] ?? 'other'),
            'employment_type' => $data['employment_type'] ?? null,
            'employment_status' => $data['employment_status'] ?? 'active',
            'joined_on' => $data['joined_on'] ?? null,
            'work_location' => $data['work_location'] ?? null,
        ];
    }

    private function saveEmergencyContact(HrmEmployee $employee, array $data): void
    {
        $name = trim((string) ($data['emergency_contact_name'] ?? ''));
        $phone = trim((string) ($data['emergency_contact_phone'] ?? ''));

        if ($name === '' && $phone === '') {
            return;
        }

        HrmEmployeeEmergencyContact::query()->updateOrCreate(
            ['employee_id' => $employee->getKey(), 'is_primary' => true],
            [
                'name' => $name,
                'phone' => $phone,
                'relationship' => $data['emergency_contact_relationship'] ?? null,
            ],
        );
    }

    private function saveQualifications(HrmEmployee $employee, array $rows): void
    {
        $keys = [
            'education_level',
            'institution',
            'field_of_study',
            'qualification',
            'graduation_year',
            'professional_certifications',
        ];

        foreach ($rows as $row) {
            $qualification = array_intersect_key($row, array_flip($keys));
            $qualification = array_map(fn ($value) => filled($value) ? $value : null, $qualification);
            $hasValues = collect($qualification)->filter(fn ($value): bool => filled($value))->isNotEmpty();
            $record = filled($row['id'] ?? null)
                ? $employee->qualifications()->findOrFail($row['id'])
                : null;

            if (! $hasValues && ! $record) {
                continue;
            }

            if (! $hasValues) {
                continue;
            }

            $before = $record?->only($keys) ?? [];
            $record ??= new HrmEmployeeQualification(['employee_id' => $employee->getKey()]);
            $record->fill($qualification)->save();

            app(HrmAuditService::class)->record(
                $before === [] ? 'employee.qualification_added' : 'employee.qualification_updated',
                $employee,
                $before,
                $record->only($keys),
                ['qualification_id' => $record->getKey()],
            );
        }
    }

    private function fullName(array $data): string
    {
        return collect([$data['first_name'] ?? null, $data['middle_name'] ?? null, $data['last_name'] ?? null])
            ->filter(fn ($name): bool => filled($name))
            ->map(fn ($name): string => trim($name))
            ->implode(' ');
    }
}
