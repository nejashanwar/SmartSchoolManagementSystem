<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'ViewAny:Timetable',
'View:Timetable',
'Create:Timetable',
'Update:Timetable',
'Delete:Timetable',
'Publish:Timetable',
            'ViewAny:User', 'View:User', 'Create:User', 'Update:User',
            'ViewAny:Role', 'View:Role', 'Create:Role', 'Update:Role', 'Delete:Role', 'DeleteAny:Role',
            'Restore:Role', 'ForceDelete:Role', 'ForceDeleteAny:Role', 'RestoreAny:Role', 'Replicate:Role', 'Reorder:Role',
            'View:AdminOverview',
            'View:SchoolProfile',
            'ViewAny:AuditEvent', 'View:AuditEvent',
            'ViewAny:Grade', 'View:Grade', 'Create:Grade', 'Update:Grade', 'Delete:Grade', 'DeleteAny:Grade',
            'ViewAny:AcademicYear', 'View:AcademicYear', 'Create:AcademicYear', 'Update:AcademicYear', 'Delete:AcademicYear', 'DeleteAny:AcademicYear',
            'ViewAny:AdmissionApplication', 'View:AdmissionApplication', 'Review:AdmissionApplication', 'Update:AdmissionApplication',
            'ViewAny:Student', 'View:Student',
            'ViewAny:TeacherProfile', 'View:TeacherProfile', 'Update:TeacherProfile',
            'ViewAny:Term', 'View:Term', 'Create:Term', 'Update:Term', 'Delete:Term', 'DeleteAny:Term',
            'ViewAny:Section', 'View:Section', 'Create:Section', 'Update:Section', 'Delete:Section', 'DeleteAny:Section',
            'ViewAny:Subject', 'View:Subject', 'Create:Subject', 'Update:Subject', 'Delete:Subject', 'DeleteAny:Subject',
            'ViewAny:TeacherAssignment', 'View:TeacherAssignment', 'Create:TeacherAssignment', 'Update:TeacherAssignment', 'Delete:TeacherAssignment', 'DeleteAny:TeacherAssignment',
            'Update:Student',
            'ViewAny:AttendanceRecord', 'View:AttendanceRecord', 'Create:AttendanceRecord', 'Update:AttendanceRecord', 'Delete:AttendanceRecord', 'DeleteAny:AttendanceRecord',
            'ViewAny:Exam', 'View:Exam', 'Create:Exam', 'Update:Exam', 'Delete:Exam', 'DeleteAny:Exam',
            'ViewAny:ExamSubject', 'View:ExamSubject', 'Create:ExamSubject', 'Update:ExamSubject', 'Delete:ExamSubject', 'DeleteAny:ExamSubject',
            'ViewAny:ExamMark', 'View:ExamMark', 'Create:ExamMark', 'Update:ExamMark', 'Delete:ExamMark', 'DeleteAny:ExamMark',
            'ViewAny:AttendanceSession', 'View:AttendanceSession', 'Create:AttendanceSession', 'Update:AttendanceSession', 'Delete:AttendanceSession', 'DeleteAny:AttendanceSession',
            'ViewAny:ParentProfile', 'View:ParentProfile', 'Create:ParentProfile', 'Update:ParentProfile', 'Delete:ParentProfile', 'DeleteAny:ParentProfile',
            'ViewAny:ExamType', 'View:ExamType', 'Create:ExamType', 'Update:ExamType', 'Delete:ExamType', 'DeleteAny:ExamType',
            'ViewAny:GradeScale', 'View:GradeScale', 'Create:GradeScale', 'Update:GradeScale', 'Delete:GradeScale', 'DeleteAny:GradeScale',
            'ViewAny:Result', 'View:Result', 'Publish:Result',
            'Generate:Result',
            'Process:AcademicYearResults',
            'ViewAny:GradeMonthlyFee', 'View:GradeMonthlyFee', 'Create:GradeMonthlyFee',
            'ViewAny:GradeRegistrationFee', 'View:GradeRegistrationFee', 'Create:GradeRegistrationFee', 'Update:GradeRegistrationFee',
            'ViewAny:StudentFeeInvoice', 'View:StudentFeeInvoice', 'Create:StudentFeeInvoice',
            'ViewAny:FeePayment', 'View:FeePayment', 'Create:FeePayment',
            'ViewAny:FeeRefundRequest',
            'View:FeeRefundRequest',
            'Create:FeeRefundRequest',
            'Approve:FeeRefundRequest',
            'Reject:FeeRefundRequest',
            'Complete:FeeRefundRequest',
            'View:FeeOverview',

            // Finance Management permissions
            'ViewAny:FinanceManagement',
            'ViewAny:FiscalYear',
            'Create:FiscalYear',
            'Update:FiscalYear',
            'Close:FiscalYear',
            'ViewAny:ChartOfAccount',
            'Create:ChartOfAccount',
            'Update:ChartOfAccount',
            'ViewAny:JournalEntry',
            'Create:JournalEntry',
            'Update:JournalEntry',
            'Submit:JournalEntry',
            'Approve:JournalEntry',
            'Post:JournalEntry',
            'Reverse:JournalEntry',
            'ViewAny:FinanceReport',

            // Payroll Management permissions
            'ViewAny:HrmPayrollBudget', 'View:HrmPayrollBudget',
            'Create:HrmPayrollBudget', 'Update:HrmPayrollBudget', 'Approve:HrmPayrollBudget',

            'ViewAny:HrmSalaryStructure', 'View:HrmSalaryStructure',
            'Create:HrmSalaryStructure', 'Update:HrmSalaryStructure', 'Approve:HrmSalaryStructure',
            'Submit:HrmSalaryStructureVersion', 'Approve:HrmSalaryStructureVersion',
            'Reject:HrmSalaryStructureVersion',

            'ViewAny:HrmSalaryGrade', 'View:HrmSalaryGrade',
            'Create:HrmSalaryGrade', 'Update:HrmSalaryGrade',

            'ViewAny:HrmSalaryComponent', 'View:HrmSalaryComponent',
            'Create:HrmSalaryComponent', 'Update:HrmSalaryComponent', 'Approve:HrmSalaryComponent',

            'ViewAny:HrmEmployeeSalaryStructure', 'View:HrmEmployeeSalaryStructure',
            'Create:HrmEmployeeSalaryStructure', 'Update:HrmEmployeeSalaryStructure',
            'Approve:HrmEmployeeSalaryStructure',

            'ViewAny:HrmEmployeeSalaryAllocation', 'View:HrmEmployeeSalaryAllocation',
            'Create:HrmEmployeeSalaryAllocation', 'Update:HrmEmployeeSalaryAllocation',
            'Submit:HrmEmployeeSalaryAllocation', 'Review:HrmEmployeeSalaryAllocation',
            'Verify:HrmEmployeeSalaryAllocation', 'Approve:HrmEmployeeSalaryAllocation',

            'ViewAny:HrmPayrollPeriod', 'View:HrmPayrollPeriod',
            'Create:HrmPayrollPeriod', 'Update:HrmPayrollPeriod',
            'Open:HrmPayrollPeriod', 'Close:HrmPayrollPeriod',

            'ViewAny:HrmPayrollRun', 'View:HrmPayrollRun',
            'Create:HrmPayrollRun', 'Update:HrmPayrollRun',
            'Calculate:HrmPayrollRun', 'Submit:HrmPayrollRun',
            'Review:HrmPayrollRun', 'Verify:HrmPayrollRun',
            'Approve:HrmPayrollRun', 'Post:HrmPayrollRun',

            'ViewAny:HrmPayrollPayment', 'View:HrmPayrollPayment',
            'Create:HrmPayrollPayment', 'Confirm:HrmPayrollPayment',
            'Fail:HrmPayrollPayment', 'Reverse:HrmPayrollPayment',

            'ViewAny:HrmPayrollReconciliation', 'View:HrmPayrollReconciliation',
            'Create:HrmPayrollReconciliation', 'Resolve:HrmPayrollReconciliation',

            'ViewAny:HrmPayrollAdjustment', 'View:HrmPayrollAdjustment',
            'Create:HrmPayrollAdjustment', 'Update:HrmPayrollAdjustment',
            'Submit:HrmPayrollAdjustment', 'Approve:HrmPayrollAdjustment',

            'ViewAny:HrmPayrollReport', 'View:HrmPayrollReport',
            'Export:HrmPayrollReport',

            // Resource Management permissions
            'ViewAny:Store', 'View:Store', 'Create:Store', 'Update:Store',
            'ViewAny:InventoryCategory', 'View:InventoryCategory',
            'Create:InventoryCategory', 'Update:InventoryCategory',
            'ViewAny:MeasurementUnit', 'View:MeasurementUnit',
            'Create:MeasurementUnit', 'Update:MeasurementUnit',
            'ViewAny:InventoryItem', 'View:InventoryItem',
            'Create:InventoryItem', 'Update:InventoryItem',
            'ViewAny:StockBalance', 'View:StockBalance',
            'ViewAny:StockMovement', 'View:StockMovement', 'Create:StockMovement',
            'ViewAny:Supplier', 'View:Supplier', 'Create:Supplier', 'Update:Supplier',
            'ViewAny:PurchaseRequest', 'View:PurchaseRequest',
            'Create:PurchaseRequest', 'Update:PurchaseRequest',
            'Submit:PurchaseRequest', 'Approve:PurchaseRequest',
            'Reject:PurchaseRequest', 'Cancel:PurchaseRequest',
            'ViewAny:PurchaseOrder', 'View:PurchaseOrder',
            'Create:PurchaseOrder', 'Update:PurchaseOrder',
            'Order:PurchaseOrder', 'Cancel:PurchaseOrder',
            'ViewAny:GoodsReceipt', 'View:GoodsReceipt',
            'Create:GoodsReceipt', 'Update:GoodsReceipt',
            'Confirm:GoodsReceipt',
            'ViewAny:SupplierInvoice', 'View:SupplierInvoice',
            'Create:SupplierInvoice', 'Confirm:SupplierInvoice',
            'ViewAny:SupplierPayment', 'View:SupplierPayment',
            'Create:SupplierPayment', 'Confirm:SupplierPayment',

            // Store Distribution Management permissions
            'ViewAny:StoreDistribution',
            'Create:StoreDistribution',
            'Issue:StoreDistribution',
            'Return:StoreDistribution',
            'Transfer:StoreDistribution',

            // School Assets Management permissions
            'ViewAny:Asset', 'View:Asset',
            'Create:Asset', 'Update:Asset',
            'Assign:Asset', 'Transfer:Asset',
            'Maintain:Asset', 'Dispose:Asset',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $allPermissions = Permission::query()->where('guard_name', 'web')->get();

        foreach (['super_admin', 'ADMIN'] as $name) {
            Role::findOrCreate($name, 'web')->syncPermissions($allPermissions);
        }

        foreach (['TEACHER', 'STUDENT', 'PARENT', 'CASHIER'] as $name) {
            Role::findOrCreate($name, 'web');
        }

        // Allow all school users to view the public School Profile page.
        foreach (['TEACHER', 'STUDENT', 'PARENT'] as $name) {
            Role::findByName($name, 'web')->givePermissionTo('View:SchoolProfile');
        }

        Role::findByName('CASHIER', 'web')->syncPermissions([
            'ViewAny:StudentFeeInvoice',
            'View:StudentFeeInvoice',
            'Create:StudentFeeInvoice',
            'ViewAny:FeePayment',
            'View:FeePayment',
            'Create:FeePayment',
            'ViewAny:FeeRefundRequest',
            'View:FeeRefundRequest',
            'Create:FeeRefundRequest',
            'View:FeeOverview',
            'View:SchoolProfile',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
