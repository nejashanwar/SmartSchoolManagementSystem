<?php

use App\Http\Controllers\AdmissionApplicationController;
use App\Http\Controllers\AdmissionApplicationReportController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\FeePaymentReceiptController;
use App\Http\Controllers\FeeReportController;
use App\Http\Controllers\FinanceReceiptPrintController;
use App\Http\Controllers\HrmAccountPasswordController;
use App\Http\Controllers\HrmApplicationDocumentController;
use App\Http\Controllers\HrmContractController;
use App\Http\Controllers\HrmEmployeeDocumentController;
use App\Http\Controllers\HrmLeaveDocumentController;
use App\Http\Controllers\HrmPayrollPayslipController;
use App\Http\Controllers\HrmPerformanceSelfServiceController;
use App\Http\Controllers\HrmTrainingCertificateController;
use App\Http\Controllers\ParentPortalController;
use App\Http\Controllers\PurchaseOrderPrintController;
use App\Http\Controllers\SchoolProfilePortalController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\TeacherPortalController;
use App\Http\Controllers\TimetableReportController;
use App\Http\Middleware\EnsureTeacherPasswordChanged;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $schoolName = SchoolSetting::query()->value('name') ?? 'Madrasaa Ifaa Islaamaa';

    return view('welcome', ['schoolName' => $schoolName]);
});
Route::get('lang/{locale}', function (string $locale) {
    if (in_array($locale, ['om', 'en'])) {
        session(['locale' => $locale]);
    }

    return back();
})->name('lang.switch');
Route::get('/admin/attendance-report.csv', [AttendanceReportController::class, 'downloadCsv'])->middleware('auth:web')->name('admin.attendance-report');
Route::middleware('auth:web')->group(function (): void {
    Route::get('/hrm/account/password/change', [HrmAccountPasswordController::class, 'edit'])
        ->name('hrm.account.password.edit');
    Route::put('/hrm/account/password/change', [HrmAccountPasswordController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('hrm.account.password.update');
    Route::get('/admin/hrm/employees/{employee}/documents/{document}/download', [HrmEmployeeDocumentController::class, 'download'])
        ->name('admin.hrm.employee-documents.download');
    Route::get('/admin/hrm/applications/documents/{document}/download', [HrmApplicationDocumentController::class, 'download'])
        ->name('admin.hrm.application-documents.download');
    Route::get('/admin/hrm/contracts/{contract}/download', [HrmContractController::class, 'download'])
        ->name('admin.hrm.contracts.download');
    Route::get('/admin/hrm/leave-requests/{request}/download', [HrmLeaveDocumentController::class, 'download'])
        ->name('admin.hrm.leave-requests.download');
    Route::get('/admin/hrm/employee-training/{training}/certificate', [HrmTrainingCertificateController::class, 'download'])
        ->name('admin.hrm.employee-training.certificate.download');
    Route::get('/hrm/my-payslips/{item}', [HrmPayrollPayslipController::class, 'show'])
        ->name('hrm.payslips.show');
    Route::get('/hrm/my-payslips/{item}/download', [HrmPayrollPayslipController::class, 'download'])
        ->name('hrm.payslips.download');
    Route::get('/hrm/my-payslips', [HrmPayrollPayslipController::class, 'index'])
        ->name('hrm.payslips.index');
    Route::get('/hrm/my-performance-reviews', [HrmPerformanceSelfServiceController::class, 'index'])
        ->name('hrm.performance.my-reviews');
    Route::post('/hrm/my-performance-reviews/{review}/acknowledge', [HrmPerformanceSelfServiceController::class, 'acknowledge'])
        ->name('hrm.performance.acknowledge');
    Route::get('/admin/admission-applications/{application}/files/{field}', [AdmissionApplicationController::class, 'downloadDocument'])
        ->name('admin.admission-applications.download');
    Route::get('/admin/admission-applications/reports/print', [AdmissionApplicationReportController::class, 'show'])
        ->name('admin.admission-applications.report');
    Route::get('/admin/admission-applications/reports/export.xlsx', [AdmissionApplicationReportController::class, 'downloadXlsx'])
        ->name('admin.admission-applications.report.xlsx');
    Route::get('/attendance/reports', [AttendanceReportController::class, 'show'])->name('attendance.reports.show');
    Route::get('/attendance/reports/export/{format}', [AttendanceReportController::class, 'download'])->name('attendance.reports.download');
});

Route::get('/admissions/apply', [AdmissionApplicationController::class, 'create'])->name('admissions.create');
Route::post('/admissions/apply', [AdmissionApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('admissions.store');
Route::get('/admissions/submitted/{reference}', [AdmissionApplicationController::class, 'submitted'])
    ->name('admissions.submitted');

Route::middleware('auth:web')->get(
    '/school-profile',
    [SchoolProfilePortalController::class, 'show']
)->name('school-profile.show');

Route::get('/student/login', [StudentPortalController::class, 'login'])->name('student.login');
Route::redirect('/login', '/student/login')->name('login');
Route::post('/student/login', [StudentPortalController::class, 'authenticate'])
    ->middleware('throttle:5,1')
    ->name('student.authenticate');
Route::middleware('auth:web')->prefix('student')->name('student.')->group(function (): void {
    Route::get('/dashboard', [StudentPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/attendance', [StudentPortalController::class, 'attendance'])->name('attendance');
    Route::get('/results/{result}', [StudentPortalController::class, 'reportCard'])->name('results.show');
    Route::get('/password', [StudentPortalController::class, 'editPassword'])->name('password.edit');
    Route::post('/password', [StudentPortalController::class, 'updatePassword'])->name('password.update');
    Route::put('/profile', [StudentPortalController::class, 'updateProfile'])
        ->name('profile.update');

    Route::post('/profile/photo', [StudentPortalController::class, 'updatePhoto'])
        ->name('profile.photo.update');

    Route::delete('/profile/photo', [StudentPortalController::class, 'deletePhoto'])
        ->name('profile.photo.delete');
    Route::post('/logout', [StudentPortalController::class, 'logout'])->name('logout');
});

Route::get('/parent/login', [ParentPortalController::class, 'login'])->name('parent.login');
Route::post('/parent/login', [ParentPortalController::class, 'authenticate'])->middleware('throttle:5,1')->name('parent.authenticate');
Route::middleware('auth:web')->prefix('parent')->name('parent.')->group(function (): void {
    Route::get('/dashboard', [ParentPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/children/{student}', [ParentPortalController::class, 'child'])->name('children.show');
    Route::get('/children/{student}/results/{result}', [ParentPortalController::class, 'reportCard'])->name('results.show');
    Route::get('/password', [ParentPortalController::class, 'editPassword'])->name('password.edit');
    Route::post('/password', [ParentPortalController::class, 'updatePassword'])->name('password.update');
    Route::post('/logout', [ParentPortalController::class, 'logout'])->name('logout');
});

Route::get('/teacher/login', [TeacherPortalController::class, 'login'])->name('teacher.login');
Route::post('/teacher/login', [TeacherPortalController::class, 'authenticate'])
    ->middleware('throttle:5,1')
    ->name('teacher.authenticate');
Route::middleware(['auth:web', EnsureTeacherPasswordChanged::class])->prefix('teacher')->name('teacher.')->group(function (): void {
    Route::get('/dashboard', [TeacherPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/password/change', [TeacherPortalController::class, 'editPassword'])->name('password.edit');
    Route::put('/profile', [TeacherPortalController::class, 'updateProfile'])
        ->name('profile.update');

    Route::post('/profile/photo', [TeacherPortalController::class, 'updatePhoto'])
        ->name('profile.photo.update');

    Route::delete('/profile/photo', [TeacherPortalController::class, 'deletePhoto'])
        ->name('profile.photo.delete');

    Route::put('/profile/password', [TeacherPortalController::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('profile.password.update');
    Route::post('/attendance', [TeacherPortalController::class, 'storeAttendance'])->middleware('throttle:60,1')->name('attendance.store');
    Route::post('/marks', [TeacherPortalController::class, 'storeMark'])->middleware('throttle:60,1')->name('marks.store');
    Route::post('/exam-subjects/{examSubject}/assessment-components', [TeacherPortalController::class, 'saveAssessmentComponents'])->middleware('throttle:30,1')->name('assessment-components.save');
    Route::post('/exam-subjects/{examSubject}/marks/submit', [TeacherPortalController::class, 'submitAssessmentMarks'])->middleware('throttle:20,1')->name('assessment-marks.submit');
    Route::post('/logout', [TeacherPortalController::class, 'logout'])->name('logout');
});

Route::middleware('auth:web')->group(function (): void {
    Route::get('/admin/fee-reports', [FeeReportController::class, 'show'])
        ->name('admin.fee-reports');

    Route::get('/admin/fee-reports/export.xlsx', [FeeReportController::class, 'downloadXlsx'])
        ->name('admin.fee-reports.xlsx');
});

Route::get('/admin/fee-payments/{feePayment}/receipt', [
    FeePaymentReceiptController::class,
    'show',
])->middleware('auth:web')->name('admin.fee-payments.receipt');

Route::get('/admin/finance-receipts/{financeReceipt}/print', [
    FinanceReceiptPrintController::class,
    'show',
])->middleware('auth:web')->name('admin.finance-receipts.print');

Route::get('/admin/purchase-orders/{purchaseOrder}/print', [
    PurchaseOrderPrintController::class,
    'show',
])->middleware('auth:web')->name('admin.purchase-orders.print');

Route::get('/admin/timetable-report/export.xlsx', [
    TimetableReportController::class,
    'downloadXlsx',
])->middleware('auth:web')->name('admin.timetable-report.xlsx');
