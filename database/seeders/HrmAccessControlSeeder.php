<?php

namespace Database\Seeders;

use App\Filament\Pages\Hrm\AttendanceAndLeave;
use App\Filament\Pages\Hrm\EmployeeManagement;
use App\Filament\Pages\Hrm\EmployeeRelationsAndLifecycle;
use App\Filament\Pages\Hrm\HrmDashboard;
use App\Filament\Pages\Hrm\HrmReports;
use App\Filament\Pages\Hrm\PayrollManagement;
use App\Filament\Pages\Hrm\PerformanceAndDevelopment;
use App\Filament\Pages\Hrm\RecruitmentAndContracts;
use App\Models\HrmPerformanceCriterion;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class HrmAccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            ...HrmDashboard::permissionNames(),
            ...EmployeeManagement::permissionNames(),
            ...RecruitmentAndContracts::permissionNames(),
            ...AttendanceAndLeave::permissionNames(),
            ...PayrollManagement::permissionNames(),
            ...PerformanceAndDevelopment::permissionNames(),
            ...EmployeeRelationsAndLifecycle::permissionNames(),
            ...HrmReports::permissionNames(),
            'Export:HrmReports',
            'ViewAny:HrmSetting',
            'View:HrmSetting',
            'Create:HrmSetting',
            'Update:HrmSetting',
            'ViewAny:HrmEmployee',
            'View:HrmEmployee',
            'Create:HrmEmployee',
            'Update:HrmEmployee',
            'Assign:HrmEmployeeRole',
            'ViewAny:HrmDepartment',
            'View:HrmDepartment',
            'Create:HrmDepartment',
            'Update:HrmDepartment',
            'ViewAny:HrmPosition',
            'View:HrmPosition',
            'Create:HrmPosition',
            'Update:HrmPosition',
            'ViewAny:HrmEmployeeDocument',
            'View:HrmEmployeeDocument',
            'Upload:HrmEmployeeDocument',
            'Download:HrmEmployeeDocument',
            'Verify:HrmEmployeeDocument',
            'View:DisciplinaryCase',
            'Upload:DisciplinaryDocument',
            'Download:DisciplinaryDocument',
            'Verify:DisciplinaryDocument',
            'ViewAny:HrmEmployeeHistory',
            'ViewAny:HrmVacancy', 'View:HrmVacancy', 'Create:HrmVacancy', 'Update:HrmVacancy', 'Approve:HrmVacancy',
            'ViewAny:HrmApplication', 'View:HrmApplication', 'Create:HrmApplication', 'Update:HrmApplication',
            'Transition:HrmApplication', 'Select:HrmApplication',
            'ViewAny:HrmApplicationDocument', 'Upload:HrmApplicationDocument', 'Download:HrmApplicationDocument',
            'ViewAny:HrmInterview', 'View:HrmInterview', 'Create:HrmInterview', 'Update:HrmInterview',
            'Evaluate:HrmInterview', 'Finalize:HrmInterview',
            'ViewAny:HrmContract', 'View:HrmContract', 'Create:HrmContract', 'Update:HrmContract',
            'Submit:HrmContract', 'Approve:HrmContract', 'Renew:HrmContract', 'Terminate:HrmContract',
            'ViewAny:HrmContractRenewal', 'Approve:HrmContractRenewal',
            'Download:HrmContractAttachment',
            'View:HrmContractSalaryTerms', 'Update:HrmContractSalaryTerms',
            'ViewAny:HrmStaffAttendanceSession', 'View:HrmStaffAttendanceSession', 'Create:HrmStaffAttendanceSession',
            'Record:HrmStaffAttendance', 'Submit:HrmStaffAttendanceSession', 'Approve:HrmStaffAttendanceSession',
            'ViewAny:HrmStaffAttendanceRecord', 'View:HrmStaffAttendanceRecord',
            'ViewAny:HrmStaffAttendanceCorrection', 'Request:HrmStaffAttendanceCorrection', 'Approve:HrmStaffAttendanceCorrection',
            'ViewAny:HrmLeaveType', 'Create:HrmLeaveType', 'Update:HrmLeaveType',
            'ViewAny:HrmLeaveRequest', 'View:HrmLeaveRequest', 'Create:HrmLeaveRequest', 'Update:HrmLeaveRequest',
            'Submit:HrmLeaveRequest', 'Review:HrmLeaveRequest', 'Approve:HrmLeaveRequest',
            'Upload:HrmLeaveSupportingDocument', 'Download:HrmLeaveSupportingDocument',
            'ViewAny:HrmLeaveBalance', 'View:HrmLeaveBalance', 'Manage:HrmLeaveBalance', 'Accrue:HrmLeaveBalance',
            'ViewAny:HrmHoliday', 'Create:HrmHoliday', 'Update:HrmHoliday', 'Delete:HrmHoliday',
            'ViewAny:HrmSalaryGrade', 'Create:HrmSalaryGrade', 'Update:HrmSalaryGrade',
            'ViewAny:HrmSalaryComponent', 'View:HrmSalaryComponent', 'Create:HrmSalaryComponent', 'Update:HrmSalaryComponent', 'Approve:HrmSalaryComponent',
            'ViewAny:HrmSalaryStructure', 'View:HrmSalaryStructure', 'Create:HrmSalaryStructure', 'Update:HrmSalaryStructure', 'Approve:HrmSalaryStructure',
            'ViewAny:HrmPayrollPeriod', 'View:HrmPayrollPeriod', 'Create:HrmPayrollPeriod', 'Update:HrmPayrollPeriod',
            'ViewAny:HrmPayrollBudget', 'View:HrmPayrollBudget',
            'ViewAny:HrmDepartmentPayrollBudget',
            'ViewAny:HrmEmployeeSalaryAllocation', 'View:HrmEmployeeSalaryAllocation', 'Create:HrmEmployeeSalaryAllocation', 'Update:HrmEmployeeSalaryAllocation',
            'Submit:HrmEmployeeSalaryAllocation', 'Review:HrmEmployeeSalaryAllocation', 'Verify:HrmEmployeeSalaryAllocation', 'Approve:HrmEmployeeSalaryAllocation',
            'ViewAny:HrmPayrollRun', 'View:HrmPayrollRun', 'Process:HrmPayrollRun', 'Review:HrmPayrollRun', 'Verify:HrmPayrollRun', 'Approve:HrmPayrollRun', 'Post:HrmPayrollRun', 'Reconcile:HrmPayrollRun',
            'ViewAny:HrmPayrollPayment', 'View:HrmPayrollPayment', 'Process:HrmPayrollPayment', 'Confirm:HrmPayrollPayment', 'Reverse:HrmPayrollPayment',
            'ViewAny:HrmPayrollReconciliation', 'Resolve:HrmPayrollReconciliation',
            'ViewAny:HrmPayrollAdjustment', 'View:HrmPayrollAdjustment', 'Create:HrmPayrollAdjustment', 'Review:HrmPayrollAdjustment', 'Verify:HrmPayrollAdjustment', 'Approve:HrmPayrollAdjustment', 'Reject:HrmPayrollAdjustment',
            'Manage:HrmPayrollAccountMapping', 'View:PayrollReports', 'Export:PayrollReports',
            'ViewOwnHrmPayslip', 'DownloadOwnHrmPayslip',
            'ViewAny:HrmPerformanceCriterion', 'View:HrmPerformanceCriterion', 'Create:HrmPerformanceCriterion', 'Update:HrmPerformanceCriterion',
            'ViewAny:HrmPerformanceReview', 'View:HrmPerformanceReview', 'Create:HrmPerformanceReview', 'Update:HrmPerformanceReview', 'Submit:HrmPerformanceReview', 'Review:HrmPerformanceReview', 'Approve:HrmPerformanceReview', 'AcknowledgeOwn:HrmPerformanceReview', 'ViewOwn:HrmPerformanceReview',
            'ViewAny:HrmTrainingProgram', 'View:HrmTrainingProgram', 'Create:HrmTrainingProgram', 'Update:HrmTrainingProgram',
            'ViewAny:HrmEmployeeTraining', 'View:HrmEmployeeTraining', 'Register:HrmEmployeeTraining', 'Update:HrmEmployeeTraining', 'Upload:HrmEmployeeTrainingCertificate', 'Download:HrmEmployeeTrainingCertificate', 'DownloadOwn:HrmTrainingCertificate',
            'ViewAny:HrmDevelopmentPlan', 'View:HrmDevelopmentPlan', 'Create:HrmDevelopmentPlan', 'Update:HrmDevelopmentPlan', 'Review:HrmDevelopmentPlan',
            'ViewAny:HrmPromotion', 'View:HrmPromotion', 'Create:HrmPromotion', 'Submit:HrmPromotion', 'Review:HrmPromotion', 'Approve:HrmPromotion', 'Effective:HrmPromotion',
            'ViewAny:HrmTransfer', 'View:HrmTransfer', 'Create:HrmTransfer', 'Submit:HrmTransfer', 'Review:HrmTransfer', 'Approve:HrmTransfer', 'Effective:HrmTransfer', 'Approve:HrmTransferBudget',
            'View:DisciplinaryCase', 'ViewAny:HrmDisciplinaryCase', 'Create:HrmDisciplinaryCase', 'Update:HrmDisciplinaryCase', 'Close:HrmDisciplinaryCase', 'Download:DisciplinaryDocument',
            'ViewAny:HrmSeparation', 'View:HrmSeparation', 'Create:HrmSeparation', 'Review:HrmSeparation', 'Approve:HrmSeparation', 'Clear:HrmSeparation', 'Settle:HrmSeparation', 'Complete:HrmSeparation', 'Update:HrmSeparation',
            'ViewAny:HrmEmployeeClearance', 'Update:HrmEmployeeClearance', 'ViewAny:HrmEmployeeLifecycleHistory',
            'Confirm:HrmSeparationPayment',
        ])->unique()->values();

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach ([
            ['ATTENDANCE', 'Argama', 'attendance'],
            ['PUNCTUALITY', 'Yeroo eeguu', 'punctuality'],
            ['JOB_PERFORMANCE', 'Raawwii hojii', 'job_performance'],
            ['QUALITY', 'Qulqullina hojii', 'quality'],
            ['RESPONSIBILITY', 'Itti gaafatamummaa', 'responsibility'],
            ['COMMUNICATION', 'Walqunnamtii', 'communication'],
            ['TEAMWORK', 'Hojii garee', 'teamwork'],
            ['PROFESSIONAL_CONDUCT', 'Naamusa ogummaa', 'conduct'],
            ['ROLE_SPECIFIC', 'Dandeettii gahee hojii', 'role_specific'],
        ] as [$code, $name, $category]) {
            HrmPerformanceCriterion::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'category' => $category, 'description' => null, 'weight' => 1, 'maximum_score' => 5, 'is_active' => true],
            );
        }

        foreach (['super_admin', 'ADMIN'] as $roleName) {
            Role::findOrCreate($roleName, 'web')->givePermissionTo($permissions->all());
        }

        $hrOfficerPermissions = collect([
            ...HrmDashboard::permissionNames(),
            ...EmployeeManagement::permissionNames(),
            ...RecruitmentAndContracts::permissionNames(),
            ...AttendanceAndLeave::permissionNames(),
            'ViewAny:HrmEmployee', 'View:HrmEmployee', 'Create:HrmEmployee', 'Update:HrmEmployee',
            'ViewAny:HrmDepartment', 'View:HrmDepartment', 'Create:HrmDepartment', 'Update:HrmDepartment',
            'ViewAny:HrmPosition', 'View:HrmPosition', 'Create:HrmPosition', 'Update:HrmPosition',
            'ViewAny:HrmEmployeeDocument', 'View:HrmEmployeeDocument', 'Upload:HrmEmployeeDocument',
            'Download:HrmEmployeeDocument', 'Verify:HrmEmployeeDocument',
            'ViewAny:HrmEmployeeHistory',
            'ViewAny:HrmVacancy', 'View:HrmVacancy', 'Create:HrmVacancy', 'Update:HrmVacancy', 'Approve:HrmVacancy',
            'ViewAny:HrmApplication', 'View:HrmApplication', 'Create:HrmApplication', 'Update:HrmApplication',
            'Transition:HrmApplication', 'Select:HrmApplication',
            'ViewAny:HrmApplicationDocument', 'Upload:HrmApplicationDocument', 'Download:HrmApplicationDocument',
            'ViewAny:HrmInterview', 'View:HrmInterview', 'Create:HrmInterview', 'Update:HrmInterview',
            'Evaluate:HrmInterview', 'Finalize:HrmInterview',
            'ViewAny:HrmContract', 'View:HrmContract', 'Create:HrmContract', 'Update:HrmContract',
            'Submit:HrmContract', 'Approve:HrmContract', 'Renew:HrmContract', 'Terminate:HrmContract',
            'ViewAny:HrmContractRenewal', 'Approve:HrmContractRenewal',
            'Download:HrmContractAttachment',
            'ViewAny:HrmStaffAttendanceSession', 'View:HrmStaffAttendanceSession', 'Create:HrmStaffAttendanceSession',
            'Record:HrmStaffAttendance', 'Submit:HrmStaffAttendanceSession', 'Approve:HrmStaffAttendanceSession',
            'ViewAny:HrmStaffAttendanceRecord', 'View:HrmStaffAttendanceRecord',
            'ViewAny:HrmStaffAttendanceCorrection', 'Request:HrmStaffAttendanceCorrection', 'Approve:HrmStaffAttendanceCorrection',
            'ViewAny:HrmLeaveType', 'Create:HrmLeaveType', 'Update:HrmLeaveType',
            'ViewAny:HrmLeaveRequest', 'View:HrmLeaveRequest', 'Create:HrmLeaveRequest', 'Update:HrmLeaveRequest',
            'Submit:HrmLeaveRequest', 'Review:HrmLeaveRequest', 'Approve:HrmLeaveRequest',
            'Upload:HrmLeaveSupportingDocument', 'Download:HrmLeaveSupportingDocument',
            'ViewAny:HrmLeaveBalance', 'View:HrmLeaveBalance', 'Manage:HrmLeaveBalance', 'Accrue:HrmLeaveBalance',
            'ViewAny:HrmHoliday', 'Create:HrmHoliday', 'Update:HrmHoliday',
            PayrollManagement::permissionNames()[0],
            ...HrmReports::permissionNames(), 'Export:HrmReports', 'View:PayrollReports', 'Export:PayrollReports',
            'View:PayrollSalaryStructures', 'View:PayrollProcessing', 'View:PayrollApprovals',
            ...PerformanceAndDevelopment::permissionNames(),
            ...EmployeeRelationsAndLifecycle::permissionNames(),
            'ViewAny:HrmPerformanceCriterion', 'View:HrmPerformanceCriterion', 'Create:HrmPerformanceCriterion', 'Update:HrmPerformanceCriterion',
            'ViewAny:HrmPerformanceReview', 'View:HrmPerformanceReview', 'Create:HrmPerformanceReview', 'Update:HrmPerformanceReview', 'Submit:HrmPerformanceReview', 'Review:HrmPerformanceReview', 'Approve:HrmPerformanceReview', 'AcknowledgeOwn:HrmPerformanceReview', 'ViewOwn:HrmPerformanceReview',
            'ViewAny:HrmTrainingProgram', 'View:HrmTrainingProgram', 'Create:HrmTrainingProgram', 'Update:HrmTrainingProgram',
            'ViewAny:HrmEmployeeTraining', 'View:HrmEmployeeTraining', 'Register:HrmEmployeeTraining', 'Update:HrmEmployeeTraining', 'Upload:HrmEmployeeTrainingCertificate', 'Download:HrmEmployeeTrainingCertificate',
            'ViewAny:HrmDevelopmentPlan', 'View:HrmDevelopmentPlan', 'Create:HrmDevelopmentPlan', 'Update:HrmDevelopmentPlan', 'Review:HrmDevelopmentPlan',
            'ViewAny:HrmPromotion', 'View:HrmPromotion', 'Create:HrmPromotion', 'Submit:HrmPromotion', 'Review:HrmPromotion', 'Approve:HrmPromotion', 'Effective:HrmPromotion',
            'ViewAny:HrmTransfer', 'View:HrmTransfer', 'Create:HrmTransfer', 'Submit:HrmTransfer', 'Review:HrmTransfer', 'Approve:HrmTransfer', 'Effective:HrmTransfer', 'Approve:HrmTransferBudget',
            'View:DisciplinaryCase', 'ViewAny:HrmDisciplinaryCase', 'Create:HrmDisciplinaryCase', 'Update:HrmDisciplinaryCase', 'Close:HrmDisciplinaryCase', 'Download:DisciplinaryDocument',
            'ViewAny:HrmSeparation', 'View:HrmSeparation', 'Create:HrmSeparation', 'Review:HrmSeparation', 'Approve:HrmSeparation', 'Clear:HrmSeparation', 'Settle:HrmSeparation', 'Complete:HrmSeparation', 'Update:HrmSeparation',
            'ViewAny:HrmEmployeeClearance', 'Update:HrmEmployeeClearance', 'ViewAny:HrmEmployeeLifecycleHistory',
            'Confirm:HrmSeparationPayment',
            'ViewAny:HrmSalaryComponent', 'View:HrmSalaryComponent',
            'ViewAny:HrmSalaryStructure', 'View:HrmSalaryStructure', 'Create:HrmSalaryStructure', 'Update:HrmSalaryStructure', 'Approve:HrmSalaryStructure',
            'ViewAny:HrmEmployeeSalaryAllocation', 'View:HrmEmployeeSalaryAllocation', 'Create:HrmEmployeeSalaryAllocation', 'Update:HrmEmployeeSalaryAllocation', 'Review:HrmEmployeeSalaryAllocation',
            'ViewAny:HrmPayrollRun', 'View:HrmPayrollRun', 'Review:HrmPayrollRun', 'ViewOwnHrmPayslip', 'DownloadOwnHrmPayslip',
            'ViewAny:HrmPayrollAdjustment', 'View:HrmPayrollAdjustment', 'Review:HrmPayrollAdjustment', 'Reject:HrmPayrollAdjustment',
        ])->unique()->all();

        $attendanceOfficerPermissions = [
            'ViewAny:AttendanceAndLeave',
            'View:AttendanceAndLeaveTab.Staff-attendance',
            'View:AttendanceAndLeaveTab.Attendance-reports',
            'ViewAny:HrmStaffAttendanceSession', 'View:HrmStaffAttendanceSession', 'Create:HrmStaffAttendanceSession',
            'Record:HrmStaffAttendance', 'Submit:HrmStaffAttendanceSession',
            'ViewAny:HrmStaffAttendanceRecord', 'View:HrmStaffAttendanceRecord',
            'ViewAny:HrmStaffAttendanceCorrection', 'Request:HrmStaffAttendanceCorrection',
        ];

        $payrollOfficerPermissions = [
            ...PayrollManagement::permissionNames(),
            HrmDashboard::permissionNames()[0], 'View:HrmDashboardTab.Overview', 'View:HrmDashboardTab.Hr-alerts', 'View:HrmDashboardTab.Quick-actions',
            HrmReports::permissionNames()[0],
            'View:HrmReportsTab.Payroll-reports',
            'ViewAny:HrmSalaryGrade', 'Create:HrmSalaryGrade', 'Update:HrmSalaryGrade',
            'ViewAny:HrmSalaryComponent', 'View:HrmSalaryComponent', 'Create:HrmSalaryComponent', 'Update:HrmSalaryComponent', 'Approve:HrmSalaryComponent',
            'ViewAny:HrmSalaryStructure', 'View:HrmSalaryStructure', 'Create:HrmSalaryStructure', 'Update:HrmSalaryStructure', 'Approve:HrmSalaryStructure',
            'ViewAny:HrmPayrollPeriod', 'View:HrmPayrollPeriod', 'Create:HrmPayrollPeriod', 'Update:HrmPayrollPeriod',
            'ViewAny:HrmPayrollBudget', 'View:HrmPayrollBudget', 'Create:HrmPayrollBudget', 'Update:HrmPayrollBudget', 'Approve:HrmPayrollBudget',
            'ViewAny:HrmDepartmentPayrollBudget', 'Create:HrmDepartmentPayrollBudget', 'Update:HrmDepartmentPayrollBudget', 'Approve:HrmDepartmentPayrollBudget',
            'ViewAny:HrmEmployeeSalaryAllocation', 'View:HrmEmployeeSalaryAllocation', 'Create:HrmEmployeeSalaryAllocation', 'Update:HrmEmployeeSalaryAllocation',
            'Submit:HrmEmployeeSalaryAllocation', 'Review:HrmEmployeeSalaryAllocation', 'Verify:HrmEmployeeSalaryAllocation', 'Approve:HrmEmployeeSalaryAllocation',
            'ViewAny:HrmPayrollRun', 'View:HrmPayrollRun', 'Process:HrmPayrollRun', 'Review:HrmPayrollRun', 'Verify:HrmPayrollRun', 'Approve:HrmPayrollRun', 'Post:HrmPayrollRun', 'Reconcile:HrmPayrollRun',
            'ViewAny:HrmPayrollPayment', 'View:HrmPayrollPayment', 'Process:HrmPayrollPayment', 'Confirm:HrmPayrollPayment', 'Reverse:HrmPayrollPayment',
            'ViewAny:HrmPayrollReconciliation', 'Resolve:HrmPayrollReconciliation',
            'ViewAny:HrmPayrollAdjustment', 'View:HrmPayrollAdjustment', 'Create:HrmPayrollAdjustment',
            'View:PayrollReports', 'Export:PayrollReports', 'ViewOwnHrmPayslip', 'DownloadOwnHrmPayslip',
        ];

        foreach ([
            'HR_OFFICER' => $hrOfficerPermissions,
            'ATTENDANCE_OFFICER' => $attendanceOfficerPermissions,
            'PAYROLL_OFFICER' => $payrollOfficerPermissions,
            'DEPARTMENT_HEAD' => [
                EmployeeRelationsAndLifecycle::permissionNames()[0], 'View:PromotionTransfer', 'View:SeparationManagement', 'View:EmployeeClearance', 'View:EmploymentLifecycleHistory',
                PerformanceAndDevelopment::permissionNames()[0], 'View:PerformanceReviews', 'View:EmployeeTraining', 'View:DevelopmentPlans',
                'ViewAny:HrmPerformanceReview', 'View:HrmPerformanceReview', 'Review:HrmPerformanceReview', 'ViewAny:HrmEmployeeTraining', 'View:HrmEmployeeTraining', 'ViewAny:HrmDevelopmentPlan', 'View:HrmDevelopmentPlan', 'Review:HrmDevelopmentPlan',
                'ViewAny:HrmPromotion', 'View:HrmPromotion', 'Review:HrmPromotion', 'ViewAny:HrmTransfer', 'View:HrmTransfer', 'Review:HrmTransfer',
                'ViewAny:HrmSeparation', 'View:HrmSeparation', 'Review:HrmSeparation', 'ViewAny:HrmEmployeeClearance',
            ],
            'ATTENDANCE_OFFICER' => [
                ...$attendanceOfficerPermissions,
                HrmReports::permissionNames()[0], HrmReports::permissionNames()[3],
                HrmDashboard::permissionNames()[0], 'View:HrmDashboardTab.Overview', 'View:HrmDashboardTab.Workforce-summary', 'View:HrmDashboardTab.Hr-alerts', 'View:HrmDashboardTab.Upcoming-events',
            ],
        ] as $roleName => $rolePermissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($rolePermissions);
        }

        $employeeSelfServicePermissions = ['ViewOwnHrmPayslip', 'DownloadOwnHrmPayslip', 'ViewOwn:HrmPerformanceReview', 'AcknowledgeOwn:HrmPerformanceReview', 'DownloadOwn:HrmTrainingCertificate'];
        foreach (['HR_EMPLOYEE', 'TEACHER', 'HR_OFFICER', 'PAYROLL_OFFICER', 'ATTENDANCE_OFFICER', 'DEPARTMENT_HEAD', 'FINANCE_OFFICER'] as $roleName) {
            Role::findOrCreate($roleName, 'web')->givePermissionTo($employeeSelfServicePermissions);
        }
        Role::findOrCreate('FINANCE_OFFICER', 'web')->syncPermissions([
            HrmDashboard::permissionNames()[0], 'View:HrmDashboardTab.Overview', 'View:HrmDashboardTab.Hr-alerts',
            EmployeeRelationsAndLifecycle::permissionNames()[0],
            HrmReports::permissionNames()[4],
            'View:SeparationManagement', 'View:EmployeeClearance', 'Approve:HrmTransferBudget', 'ViewAny:HrmTransfer', 'View:HrmTransfer',
            'ViewAny:HrmSeparation', 'View:HrmSeparation', 'Settle:HrmSeparation', 'Confirm:HrmSeparationPayment',
            PayrollManagement::permissionNames()[0], 'View:PayrollBudgetPlanning', 'View:PayrollApprovals', 'View:PayrollPayments',
            'ViewAny:HrmPayrollBudget', 'View:HrmPayrollBudget', 'Create:HrmPayrollBudget', 'Update:HrmPayrollBudget', 'Approve:HrmPayrollBudget',
            'ViewAny:HrmDepartmentPayrollBudget', 'Create:HrmDepartmentPayrollBudget', 'Update:HrmDepartmentPayrollBudget', 'Approve:HrmDepartmentPayrollBudget',
            'ViewAny:HrmPayrollRun', 'View:HrmPayrollRun', 'Verify:HrmPayrollRun', 'Manage:HrmPayrollAccountMapping',
            'Reconcile:HrmPayrollRun', 'ViewAny:HrmPayrollReconciliation', 'Resolve:HrmPayrollReconciliation',
            'ViewAny:HrmPayrollAdjustment', 'View:HrmPayrollAdjustment', 'Verify:HrmPayrollAdjustment', 'Reject:HrmPayrollAdjustment',
            'View:PayrollReports', 'ViewOwnHrmPayslip', 'DownloadOwnHrmPayslip',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
