<?php

namespace App\Providers;

use App\Models\AuditEvent;
use App\Models\GoodsReceipt;
use App\Models\HrmApplication;
use App\Models\HrmApplicationDocument;
use App\Models\HrmContract;
use App\Models\HrmContractRenewal;
use App\Models\HrmDepartment;
use App\Models\HrmEmployee;
use App\Models\HrmEmployeeDocument;
use App\Models\HrmHoliday;
use App\Models\HrmInterview;
use App\Models\HrmLeaveBalance;
use App\Models\HrmLeaveRequest;
use App\Models\HrmLeaveType;
use App\Models\HrmPosition;
use App\Models\HrmSetting;
use App\Models\HrmStaffAttendanceCorrection;
use App\Models\HrmStaffAttendanceRecord;
use App\Models\HrmStaffAttendanceSession;
use App\Models\HrmVacancy;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Policies\GoodsReceiptPolicy;
use App\Policies\HrmApplicationDocumentPolicy;
use App\Policies\HrmApplicationPolicy;
use App\Policies\HrmContractPolicy;
use App\Policies\HrmContractRenewalPolicy;
use App\Policies\HrmDepartmentPolicy;
use App\Policies\HrmEmployeeDocumentPolicy;
use App\Policies\HrmEmployeePolicy;
use App\Policies\HrmHolidayPolicy;
use App\Policies\HrmInterviewPolicy;
use App\Policies\HrmLeaveBalancePolicy;
use App\Policies\HrmLeaveRequestPolicy;
use App\Policies\HrmLeaveTypePolicy;
use App\Policies\HrmPositionPolicy;
use App\Policies\HrmSettingPolicy;
use App\Policies\HrmStaffAttendanceCorrectionPolicy;
use App\Policies\HrmStaffAttendanceRecordPolicy;
use App\Policies\HrmStaffAttendanceSessionPolicy;
use App\Policies\HrmVacancyPolicy;
use App\Policies\PurchaseOrderPolicy;
use App\Policies\SupplierInvoicePolicy;
use App\Policies\SupplierPaymentPolicy;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(PurchaseOrder::class, PurchaseOrderPolicy::class);
        Gate::policy(GoodsReceipt::class, GoodsReceiptPolicy::class);
        Gate::policy(HrmSetting::class, HrmSettingPolicy::class);
        Gate::policy(HrmDepartment::class, HrmDepartmentPolicy::class);
        Gate::policy(HrmEmployee::class, HrmEmployeePolicy::class);
        Gate::policy(HrmEmployeeDocument::class, HrmEmployeeDocumentPolicy::class);
        Gate::policy(HrmPosition::class, HrmPositionPolicy::class);
        Gate::policy(HrmVacancy::class, HrmVacancyPolicy::class);
        Gate::policy(HrmApplication::class, HrmApplicationPolicy::class);
        Gate::policy(HrmApplicationDocument::class, HrmApplicationDocumentPolicy::class);
        Gate::policy(HrmInterview::class, HrmInterviewPolicy::class);
        Gate::policy(HrmContract::class, HrmContractPolicy::class);
        Gate::policy(HrmContractRenewal::class, HrmContractRenewalPolicy::class);
        Gate::policy(HrmStaffAttendanceSession::class, HrmStaffAttendanceSessionPolicy::class);
        Gate::policy(HrmStaffAttendanceRecord::class, HrmStaffAttendanceRecordPolicy::class);
        Gate::policy(HrmStaffAttendanceCorrection::class, HrmStaffAttendanceCorrectionPolicy::class);
        Gate::policy(HrmLeaveType::class, HrmLeaveTypePolicy::class);
        Gate::policy(HrmLeaveRequest::class, HrmLeaveRequestPolicy::class);
        Gate::policy(HrmLeaveBalance::class, HrmLeaveBalancePolicy::class);
        Gate::policy(HrmHoliday::class, HrmHolidayPolicy::class);
        Gate::policy(SupplierInvoice::class, SupplierInvoicePolicy::class);
        Gate::policy(SupplierPayment::class, SupplierPaymentPolicy::class);

        Table::configureUsing(function (Table $table): void {
            $table->filtersLayout(FiltersLayout::AboveContentCollapsible);
        });

        Event::listen(RoleAttachedEvent::class, function (RoleAttachedEvent $event): void {
            if (app()->runningInConsole()) {
                return;
            }

            $roles = collect($event->rolesOrIds)
                ->map(fn ($role): ?string => $role instanceof Role ? $role->name : Role::find($role)?->name)
                ->filter()
                ->values()
                ->all();

            if ($event->model instanceof User && in_array('TEACHER', $roles, true)) {
                $profile = TeacherProfile::query()->firstOrCreate(
                    ['user_id' => $event->model->getKey()],
                    ['employment_status' => 'active'],
                );

                if ($profile->wasRecentlyCreated) {
                    AuditEvent::record('teacher.profile_created', $profile, [
                        'user_id' => $event->model->getKey(),
                    ]);
                }
            }

            AuditEvent::record('user.roles_attached', $event->model, ['roles' => $roles]);
        });

        Event::listen(RoleDetachedEvent::class, function (RoleDetachedEvent $event): void {
            if (app()->runningInConsole()) {
                return;
            }

            $roles = collect($event->rolesOrIds)
                ->map(fn ($role): ?string => $role instanceof Role ? $role->name : Role::find($role)?->name)
                ->filter()
                ->values()
                ->all();

            AuditEvent::record('user.roles_detached', $event->model, ['roles' => $roles]);
        });

        Event::listen(PermissionAttachedEvent::class, function (PermissionAttachedEvent $event): void {
            $this->auditPermissionChange($event->model, $event->permissionsOrIds, 'attached');
        });

        Event::listen(PermissionDetachedEvent::class, function (PermissionDetachedEvent $event): void {
            $this->auditPermissionChange($event->model, $event->permissionsOrIds, 'detached');
        });
        // Successful login
        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            AuditEvent::record(
                'auth.login',
                $event->user,
                [
                    'guard' => $event->guard,
                    'remember' => $event->remember,
                ],
                'success',
                $event->user,
            );
        });

        // Successful logout
        Event::listen(Logout::class, function (Logout $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            AuditEvent::record(
                'auth.logout',
                $event->user,
                [
                    'guard' => $event->guard,
                ],
                'success',
                $event->user,
            );
        });

        // Failed login
        Event::listen(Failed::class, function (Failed $event): void {
            $user = $event->user instanceof User ? $event->user : null;

            AuditEvent::record(
                'auth.login_failed',
                $user,
                [
                    'guard' => $event->guard,
                    'identifier' => $event->credentials['email'] ?? null,
                ],
                'failed',
                null,
            );
        });
    }

    private function auditPermissionChange(object $model, mixed $permissionsOrIds, string $change): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        $permissions = collect($permissionsOrIds)
            ->map(fn ($permission): ?string => $permission instanceof Permission ? $permission->name : Permission::find($permission)?->name)
            ->filter()
            ->values()
            ->all();

        $subject = $model instanceof Role ? 'role' : 'user';

        AuditEvent::record("{$subject}.permissions_{$change}", $model, [
            'permissions' => $permissions,
        ]);
    }
}
