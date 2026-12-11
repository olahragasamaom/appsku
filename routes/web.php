<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BpjsKesSettingController;
use App\Http\Controllers\BpjsTkSettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoSettingController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\EmployeeExitController;
use App\Http\Controllers\Keuangan\DashboardController as KeuanganDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PembuatSoal\DashboardController as PembuatSoalDashboardController;
use App\Http\Controllers\Pengajar\AuthController;
use App\Http\Controllers\Peserta\AuthController as PesertaAuthController;
use App\Http\Controllers\Peserta\DashboardController as PesertaDashboardController;
use App\Http\Controllers\Peserta\LanggananController as PesertaLanggananController;
use App\Http\Controllers\Peserta\OAuthController as PesertaOAuthController;
use App\Http\Controllers\Peserta\OfflinePortalController;
use App\Http\Controllers\Peserta\UjianController as PesertaUjianController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Settings\PermissionController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\SessionController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\Superadmin\AbsensiController;
use App\Http\Controllers\Superadmin\AuditLogController;
use App\Http\Controllers\Superadmin\BlockedIpController;
use App\Http\Controllers\Superadmin\ChangePasswordController;
use App\Http\Controllers\Superadmin\CompanyController;
use App\Http\Controllers\Superadmin\Dashboard2Controller;
use App\Http\Controllers\Superadmin\DataPesertaOfflineController;
use App\Http\Controllers\Superadmin\EmailLogController;
use App\Http\Controllers\Superadmin\HasilUjianController;
use App\Http\Controllers\Superadmin\JenisUjianController;
use App\Http\Controllers\Superadmin\KelasController;
use App\Http\Controllers\Superadmin\LatihanDetailController;
use App\Http\Controllers\Superadmin\LatihanSederhanaController;
use App\Http\Controllers\Superadmin\NotificationLogController;
use App\Http\Controllers\Superadmin\OfflineMonitoringController;
use App\Http\Controllers\Superadmin\PaketController;
use App\Http\Controllers\Superadmin\PaketUjianController;
use App\Http\Controllers\Superadmin\PaymentController;
use App\Http\Controllers\Superadmin\PaymentGatewayController;
use App\Http\Controllers\Superadmin\PembayaranController;
use App\Http\Controllers\Superadmin\PengawasActionController;
use App\Http\Controllers\Superadmin\PesertaController;
use App\Http\Controllers\Superadmin\PesertaOfflineController;
use App\Http\Controllers\Superadmin\PesertaOfflineKodeAksesController;
use App\Http\Controllers\Superadmin\PesertaOfflineUjianController;
use App\Http\Controllers\Superadmin\PlanController;
use App\Http\Controllers\Superadmin\QueueMonitorController;
use App\Http\Controllers\Superadmin\RateLimitLogController;
use App\Http\Controllers\Superadmin\SecurityLogController;
use App\Http\Controllers\Superadmin\SessionManagementController;
use App\Http\Controllers\Superadmin\SoalController;
use App\Http\Controllers\Superadmin\SubIndikatorController;
use App\Http\Controllers\Superadmin\SubJenisUjianController;
use App\Http\Controllers\Superadmin\SubscriptionController;
use App\Http\Controllers\Superadmin\SuperadminAuthController;
use App\Http\Controllers\Superadmin\SuperadminDashboardController;
use App\Http\Controllers\Superadmin\SystemHealthController;
use App\Http\Controllers\Superadmin\UjianController;
use App\Http\Controllers\Superadmin\UjianMonitoringController;
use App\Http\Controllers\Superadmin\UjianPesertaController;
use App\Http\Controllers\Superadmin\UjianSoalController;
use App\Http\Controllers\Superadmin\UserLevelController;
use App\Models\Paket;
use App\Models\Ujian;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('superadmin.dashboard');
        } elseif ($user->isPengawas()) {
            return redirect()->route('pengawas.dashboard');
        } elseif ($user->isPembuatSoal()) {
            return redirect()->route('pembuat-soal.dashboard');
        } elseif ($user->isKeuangan()) {
            return redirect()->route('keuangan.dashboard');
        } elseif ($user->is_peserta) {
            return redirect()->route('peserta.dashboard');
        } else {
            return redirect()->route('dashboard');
        }
    }

    $pakets = Paket::where('is_active', true)
        ->orderBy('urutan')
        ->orderBy('harga')
        ->get();

    return view('pages.landing', compact('pakets'));
})->name('home');

Route::get('/terms', function () {
    return view('pages.terms');
})->name('terms');

Route::get('/privacy', function () {
    return view('pages.privacy');
})->name('privacy');

Route::get('/subscription-expired', function () {
    return view('pages.subscription-expired');
})->name('subscription.expired');

/*
|--------------------------------------------------------------------------
| Guest Routes (Auth)
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])
        ->name('register');

    // Register: 5 attempts per minute (spam protection)
    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:5,1');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    // Login: 5 attempts per minute (brute-force protection)
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1');

    // Password Reset Routes
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])
        ->name('password.request');

    // Forgot password: 3 attempts per minute (email enumeration protection)
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:3,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');

    // Reset password: 5 attempts per minute
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Preview Route (TEMPORARY - Remove after Phase 1)
|--------------------------------------------------------------------------
*/
Route::get('/preview/dashboard', function () {
    return view('dashboard');
})->name('preview.dashboard');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

// Logout - accessible by all authenticated users
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});

// Admin routes - redirect employees to portal
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::get('/notifications/recent', [NotificationController::class, 'recent'])->name('notifications.recent');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Employee Management
    Route::resource('employees', EmployeeController::class);

    // Employee Password Reset (Admin)
    Route::get('employees/{employee}/reset-password', [EmployeeController::class, 'showResetPasswordForm'])
        ->name('employees.reset-password');
    Route::post('employees/{employee}/reset-password', [EmployeeController::class, 'resetPassword'])
        ->name('employees.reset-password.update');
    Route::post('employees/{employee}/generate-password', [EmployeeController::class, 'generatePassword'])
        ->name('employees.reset-password.generate');

    // Employee Documents
    Route::prefix('employees/{employee}/documents')->name('employees.documents.')->group(function () {
        Route::get('/', [EmployeeDocumentController::class, 'index'])->name('index');
        Route::get('/create', [EmployeeDocumentController::class, 'create'])->name('create');
        Route::post('/', [EmployeeDocumentController::class, 'store'])->name('store');
        Route::get('/{document}', [EmployeeDocumentController::class, 'show'])->name('show');
        Route::get('/{document}/download', [EmployeeDocumentController::class, 'download'])->name('download');
        Route::delete('/{document}', [EmployeeDocumentController::class, 'destroy'])->name('destroy');
        Route::post('/{document}/verify', [EmployeeDocumentController::class, 'verify'])->name('verify');
        Route::post('/{document}/unverify', [EmployeeDocumentController::class, 'unverify'])->name('unverify');
    });

    // Employee Exit Management
    Route::post('employee-exits/{employee_exit}/approve', [EmployeeExitController::class, 'approve'])->name('employee-exits.approve');
    Route::post('employee-exits/{employee_exit}/reject', [EmployeeExitController::class, 'reject'])->name('employee-exits.reject');
    Route::post('employee-exits/{employee_exit}/complete', [EmployeeExitController::class, 'complete'])->name('employee-exits.complete');
    Route::put('employee-exits/{employee_exit}/checklist', [EmployeeExitController::class, 'updateChecklist'])->name('employee-exits.checklist');
    Route::resource('employee-exits', EmployeeExitController::class);

    // Organization Chart
    Route::get('organization-chart', [OrganizationChartController::class, 'index'])->name('organization-chart.index');
    Route::get('organization-chart/department-tree', [OrganizationChartController::class, 'departmentTree'])->name('organization-chart.department-tree');
    Route::get('organization-chart/employee-tree', [OrganizationChartController::class, 'employeeTree'])->name('organization-chart.employee-tree');

    // Department Management
    Route::resource('departments', DepartmentController::class)->except(['show']);

    // Position Management
    Route::resource('positions', PositionController::class)->except(['show']);

    // Work Schedule Management
    Route::resource('work-schedules', WorkScheduleController::class);

    // Holiday Management
    Route::get('holidays/calendar', [HolidayController::class, 'calendar'])->name('holidays.calendar');
    Route::get('holidays/events', [HolidayController::class, 'events'])->name('holidays.events');
    Route::post('holidays/generate', [HolidayController::class, 'generate'])->name('holidays.generate');
    Route::resource('holidays', HolidayController::class)->except(['show']);

    // Office Location Management
    Route::patch('office-locations/{officeLocation}/toggle-status', [OfficeLocationController::class, 'toggleStatus'])->name('office-locations.toggle-status');
    Route::post('office-locations/{officeLocation}/assign-employees', [OfficeLocationController::class, 'assignEmployees'])->name('office-locations.assign-employees');
    Route::delete('office-locations/{officeLocation}/remove-employee/{employee}', [OfficeLocationController::class, 'removeEmployee'])->name('office-locations.remove-employee');
    Route::resource('office-locations', OfficeLocationController::class);

    // Face Recognition Management
    Route::get('face-recognition', [FaceRecognitionController::class, 'index'])->name('face-recognition.index');
    Route::get('face-recognition/{employee}', [FaceRecognitionController::class, 'show'])->name('face-recognition.show');
    Route::post('face-recognition/{employee}', [FaceRecognitionController::class, 'store'])->name('face-recognition.store');
    Route::delete('face-recognition/{employee}', [FaceRecognitionController::class, 'destroy'])->name('face-recognition.destroy');

    // Attendance Management
    Route::get('attendances/report', [AttendanceController::class, 'report'])->name('attendances.report');
    Route::get('attendances/export', [AttendanceController::class, 'export'])->name('attendances.export');
    Route::resource('attendances', AttendanceController::class);
    Route::post('attendances/clock-in', [AttendanceController::class, 'clockIn'])->name('attendances.clock-in');
    Route::post('attendances/clock-out', [AttendanceController::class, 'clockOut'])->name('attendances.clock-out');

    // Leave Type Management
    Route::patch('leave-types/{leave_type}/toggle-status', [LeaveTypeController::class, 'toggleStatus'])->name('leave-types.toggle-status');
    Route::resource('leave-types', LeaveTypeController::class);

    // Leave Balance Management
    Route::post('leave-balances/generate-bulk', [LeaveBalanceController::class, 'generateBulk'])->name('leave-balances.generate-bulk');
    Route::resource('leave-balances', LeaveBalanceController::class)->except(['show']);

    // Leave Request Management
    Route::post('leave-requests/{leave_request}/approve', [LeaveRequestController::class, 'approve'])->name('leave-requests.approve');
    Route::post('leave-requests/{leave_request}/reject', [LeaveRequestController::class, 'reject'])->name('leave-requests.reject');
    Route::post('leave-requests/{leave_request}/cancel', [LeaveRequestController::class, 'cancel'])->name('leave-requests.cancel');
    Route::resource('leave-requests', LeaveRequestController::class);

    // Salary Component Management
    Route::patch('salary-components/{salary_component}/toggle-status', [SalaryComponentController::class, 'toggleStatus'])->name('salary-components.toggle-status');
    Route::resource('salary-components', SalaryComponentController::class);

    // Employee Salary Management
    Route::resource('employee-salaries', EmployeeSalaryController::class);

    // Payroll Management
    Route::post('payrolls/{payroll}/process', [PayrollController::class, 'process'])->name('payrolls.process');
    Route::post('payrolls/{payroll}/approve', [PayrollController::class, 'approve'])->name('payrolls.approve');
    Route::post('payrolls/{payroll}/pay', [PayrollController::class, 'pay'])->name('payrolls.pay');
    Route::post('payrolls/{payroll}/cancel', [PayrollController::class, 'cancel'])->name('payrolls.cancel');
    Route::get('payrolls/{payroll}/export-bank', [PayrollController::class, 'exportBank'])->name('payrolls.export-bank');
    Route::resource('payrolls', PayrollController::class);

    // Payroll Item (Slip Gaji & Riwayat)
    Route::get('payroll-items', [PayrollItemController::class, 'index'])->name('payroll-items.index');
    Route::get('payroll-items/{payroll_item}', [PayrollItemController::class, 'show'])->name('payroll-items.show');
    Route::get('payroll-items/{payroll_item}/pdf', [PayrollItemController::class, 'pdf'])->name('payroll-items.pdf');

    // Demo Mode Settings
    Route::prefix('demo')->name('demo.')->group(function () {
        Route::get('/', [DemoSettingController::class, 'index'])->name('settings');
        Route::post('/switch-to-production', [DemoSettingController::class, 'switchToProduction'])->name('switch-to-production');
        Route::post('/reset', [DemoSettingController::class, 'resetDemoData'])->name('reset');
    });

    // PPh 21 Settings
    Route::prefix('pph21-settings')->name('pph21-settings.')->group(function () {
        Route::get('/', [Pph21SettingController::class, 'index'])->name('index');
        Route::put('/update-setting', [Pph21SettingController::class, 'updateSetting'])->name('update-setting');
        Route::post('/initialize-ptkp', [Pph21SettingController::class, 'initializePtkp'])->name('initialize-ptkp');
        Route::post('/initialize-rates', [Pph21SettingController::class, 'initializeRates'])->name('initialize-rates');
        Route::put('/ptkp/{ptkpSetting}', [Pph21SettingController::class, 'updatePtkp'])->name('update-ptkp');
        Route::put('/rates/{pph21Rate}', [Pph21SettingController::class, 'updateRate'])->name('update-rate');
    });

    // BPJS Ketenagakerjaan Settings
    Route::prefix('bpjs-tk-settings')->name('bpjs-tk-settings.')->group(function () {
        Route::get('/', [BpjsTkSettingController::class, 'index'])->name('index');
        Route::put('/update', [BpjsTkSettingController::class, 'update'])->name('update');
        Route::post('/initialize-jkk-rates', [BpjsTkSettingController::class, 'initializeJkkRates'])->name('initialize-jkk-rates');
        Route::post('/calculate', [BpjsTkSettingController::class, 'calculate'])->name('calculate');
    });

    // BPJS Kesehatan Settings
    Route::prefix('bpjs-kes-settings')->name('bpjs-kes-settings.')->group(function () {
        Route::get('/', [BpjsKesSettingController::class, 'index'])->name('index');
        Route::put('/update', [BpjsKesSettingController::class, 'update'])->name('update');
        Route::post('/calculate', [BpjsKesSettingController::class, 'calculate'])->name('calculate');
    });

    // THR Settings
    Route::prefix('thr-settings')->name('thr-settings.')->group(function () {
        Route::get('/', [ThrSettingController::class, 'index'])->name('index');
        Route::put('/', [ThrSettingController::class, 'update'])->name('update');
    });

    // THR Management
    Route::prefix('thr')->name('thr.')->group(function () {
        Route::get('/', [ThrController::class, 'index'])->name('index');
        Route::get('/calculate', [ThrController::class, 'calculate'])->name('calculate');
        Route::post('/calculate', [ThrController::class, 'doCalculate'])->name('do-calculate');
        Route::post('/process', [ThrController::class, 'process'])->name('process');
        Route::post('/{thr}/pay', [ThrController::class, 'pay'])->name('pay');
        Route::post('/{thr}/cancel', [ThrController::class, 'cancel'])->name('cancel');
    });

    // Overtime Settings
    Route::prefix('overtime-settings')->name('overtime-settings.')->group(function () {
        Route::get('/', [OvertimeSettingController::class, 'index'])->name('index');
        Route::put('/', [OvertimeSettingController::class, 'update'])->name('update');
    });

    // Payroll Settings
    Route::prefix('payroll-settings')->name('payroll-settings.')->group(function () {
        Route::get('/', [PayrollSettingController::class, 'edit'])->name('edit');
        Route::put('/', [PayrollSettingController::class, 'update'])->name('update');
    });

    // Overtime Requests
    Route::prefix('overtime-requests')->name('overtime-requests.')->group(function () {
        Route::get('/', [OvertimeRequestController::class, 'index'])->name('index');
        Route::get('/create', [OvertimeRequestController::class, 'create'])->name('create');
        Route::post('/', [OvertimeRequestController::class, 'store'])->name('store');
        Route::get('/{overtimeRequest}', [OvertimeRequestController::class, 'show'])->name('show');
        Route::post('/{overtimeRequest}/approve', [OvertimeRequestController::class, 'approve'])->name('approve');
        Route::post('/{overtimeRequest}/reject', [OvertimeRequestController::class, 'reject'])->name('reject');
    });

    // Announcements
    Route::resource('announcements', AnnouncementController::class);
    Route::post('announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])->name('announcements.publish');
    Route::post('announcements/{announcement}/unpublish', [AnnouncementController::class, 'unpublish'])->name('announcements.unpublish');

    // Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        // Company Profile
        Route::get('company-profile', [CompanyProfileController::class, 'index'])->name('company-profile.index');
        Route::put('company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');
        Route::delete('company-profile/logo', [CompanyProfileController::class, 'deleteLogo'])->name('company-profile.delete-logo');
        Route::put('company-profile/settings', [CompanyProfileController::class, 'updateSettings'])->name('company-profile.update-settings');

        // User Management
        Route::resource('users', UserController::class);
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        // Approval Workflows
        Route::resource('approval-workflows', ApprovalWorkflowController::class);
        Route::patch('approval-workflows/{approval_workflow}/toggle-status', [ApprovalWorkflowController::class, 'toggleStatus'])->name('approval-workflows.toggle-status');
        Route::post('approval-workflows/{approval_workflow}/steps', [ApprovalWorkflowController::class, 'storeStep'])->name('approval-workflows.steps.store');
        Route::put('approval-workflows/{approval_workflow}/steps/{step}', [ApprovalWorkflowController::class, 'updateStep'])->name('approval-workflows.steps.update');
        Route::delete('approval-workflows/{approval_workflow}/steps/{step}', [ApprovalWorkflowController::class, 'destroyStep'])->name('approval-workflows.steps.destroy');

        // Billing
        Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
        Route::get('billing/upgrade', [BillingController::class, 'upgrade'])->name('billing.upgrade');
        Route::post('billing/upgrade', [BillingController::class, 'processUpgrade'])->name('billing.process-upgrade');
        Route::post('billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
        Route::get('billing/invoices/{payment}', [BillingController::class, 'invoice'])->name('billing.invoice');

        // Activity Logs
        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/{activity}', [ActivityLogController::class, 'show'])->name('activity-logs.show');

        // Session Management
        Route::get('sessions', [SessionController::class, 'index'])->name('sessions.index');
        Route::delete('sessions/{id}', [SessionController::class, 'destroy'])->name('sessions.destroy');

        // Attendance Settings
        Route::get('attendance', [AttendanceSettingController::class, 'index'])->name('attendance.index');
        Route::put('attendance', [AttendanceSettingController::class, 'update'])->name('attendance.update');

        // Role Management
        Route::resource('roles', RoleController::class)
            ->except(['show'])
            ->middleware('permission:manage roles');

        // Permission Management
        Route::resource('permissions', PermissionController::class)
            ->except(['show'])
            ->middleware('permission:manage roles');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        // Employee Reports
        Route::get('employees', [EmployeeReportController::class, 'index'])->name('employees');
        Route::get('employees/export', [EmployeeReportController::class, 'export'])->name('employees.export');
        Route::get('employees/by-department', [EmployeeReportController::class, 'byDepartment'])->name('employees.by-department');

        // Attendance Reports
        Route::get('attendance', [AttendanceReportController::class, 'index'])->name('attendance');
        Route::get('attendance/daily', [AttendanceReportController::class, 'daily'])->name('attendance.daily');
        Route::get('attendance/lateness', [AttendanceReportController::class, 'lateness'])->name('attendance.lateness');
        Route::get('attendance/export', [AttendanceReportController::class, 'export'])->name('attendance.export');

        // Leave Reports
        Route::get('leave', [LeaveReportController::class, 'index'])->name('leave');
        Route::get('leave/balance', [LeaveReportController::class, 'balance'])->name('leave.balance');
        Route::get('leave/by-type', [LeaveReportController::class, 'byType'])->name('leave.by-type');
        Route::get('leave/export', [LeaveReportController::class, 'export'])->name('leave.export');

        // Payroll Reports
        Route::get('payroll', [PayrollReportController::class, 'index'])->name('payroll');
        Route::get('payroll/by-department', [PayrollReportController::class, 'byDepartment'])->name('payroll.by-department');
        Route::get('payroll/tax-summary', [PayrollReportController::class, 'taxSummary'])->name('payroll.tax-summary');
        Route::get('payroll/export', [PayrollReportController::class, 'export'])->name('payroll.export');
    });

    // Tax Forms - Bukti Potong 1721-A1
    Route::prefix('tax-forms/1721a1')->name('tax-forms.1721a1.')->group(function () {
        Route::get('/', [TaxForm1721A1Controller::class, 'index'])->name('index');
        Route::get('/create', [TaxForm1721A1Controller::class, 'create'])->name('create');
        Route::post('/', [TaxForm1721A1Controller::class, 'store'])->name('store');
        Route::post('/generate-bulk', [TaxForm1721A1Controller::class, 'generateBulk'])->name('generate-bulk');
        Route::get('/pdf-bulk', [TaxForm1721A1Controller::class, 'pdfBulk'])->name('pdf-bulk');
        Route::get('/{taxForm1721a1}', [TaxForm1721A1Controller::class, 'show'])->name('show');
        Route::get('/{taxForm1721a1}/pdf', [TaxForm1721A1Controller::class, 'pdf'])->name('pdf');
        Route::post('/{taxForm1721a1}/regenerate', [TaxForm1721A1Controller::class, 'regenerate'])->name('regenerate');
        Route::delete('/{taxForm1721a1}', [TaxForm1721A1Controller::class, 'destroy'])->name('destroy');
    });

    // SPT Tahunan 1721
    Route::prefix('spt-1721')->name('spt-1721.')->group(function () {
        Route::get('/', [Spt1721Controller::class, 'index'])->name('index');
        Route::get('/create', [Spt1721Controller::class, 'create'])->name('create');
        Route::post('/', [Spt1721Controller::class, 'store'])->name('store');
        Route::get('/{spt1721}', [Spt1721Controller::class, 'show'])->name('show');
        Route::post('/{spt1721}/calculate', [Spt1721Controller::class, 'calculate'])->name('calculate');
        Route::post('/{spt1721}/sync-tax-forms', [Spt1721Controller::class, 'syncTaxForms'])->name('sync-tax-forms');
        Route::post('/{spt1721}/submit', [Spt1721Controller::class, 'submit'])->name('submit');
        Route::post('/{spt1721}/report', [Spt1721Controller::class, 'report'])->name('report');
        Route::post('/{spt1721}/create-pembetulan', [Spt1721Controller::class, 'createPembetulan'])->name('create-pembetulan');
        Route::put('/{spt1721}/update-signer', [Spt1721Controller::class, 'updateSigner'])->name('update-signer');
        Route::get('/{spt1721}/export/{type?}', [Spt1721Controller::class, 'exportExcel'])->name('export');
        Route::delete('/{spt1721}', [Spt1721Controller::class, 'destroy'])->name('destroy');
    });

    // Data Import
    Route::prefix('imports')->name('imports.')->group(function () {
        // Department Import
        Route::get('departments', [DepartmentImportController::class, 'index'])->name('departments.index');
        Route::get('departments/template', [DepartmentImportController::class, 'template'])->name('departments.template');
        Route::post('departments', [DepartmentImportController::class, 'store'])->name('departments.store');

        // Position Import
        Route::get('positions', [PositionImportController::class, 'index'])->name('positions.index');
        Route::get('positions/template', [PositionImportController::class, 'template'])->name('positions.template');
        Route::post('positions', [PositionImportController::class, 'store'])->name('positions.store');

        // Work Schedule Import
        Route::get('work-schedules', [WorkScheduleImportController::class, 'index'])->name('work-schedules.index');
        Route::get('work-schedules/template', [WorkScheduleImportController::class, 'template'])->name('work-schedules.template');
        Route::post('work-schedules', [WorkScheduleImportController::class, 'store'])->name('work-schedules.store');

        // Leave Type Import
        Route::get('leave-types', [LeaveTypeImportController::class, 'index'])->name('leave-types.index');
        Route::get('leave-types/template', [LeaveTypeImportController::class, 'template'])->name('leave-types.template');
        Route::post('leave-types', [LeaveTypeImportController::class, 'store'])->name('leave-types.store');

        // Employee Import
        Route::get('employees', [EmployeeImportController::class, 'index'])->name('employees.index');
        Route::get('employees/template', [EmployeeImportController::class, 'template'])->name('employees.template');
        Route::post('employees', [EmployeeImportController::class, 'store'])->name('employees.store');
        Route::get('employees/status/{importId}', [EmployeeImportController::class, 'status'])->name('employees.status');

        // Holiday Import
        Route::get('holidays', [HolidayImportController::class, 'index'])->name('holidays.index');
        Route::get('holidays/template', [HolidayImportController::class, 'template'])->name('holidays.template');
        Route::post('holidays', [HolidayImportController::class, 'store'])->name('holidays.store');
    });
});

/*
|--------------------------------------------------------------------------
| Employee Portal Routes
|--------------------------------------------------------------------------
*/

Route::prefix('portal')->name('portal.')->middleware(['auth', 'employee'])->group(function () {
    // Dashboard
    Route::get('/', [PortalDashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [PortalProfileController::class, 'index'])->name('profile.index');
    Route::put('/profile', [PortalProfileController::class, 'update'])->name('profile.update');

    // Attendance
    Route::get('/attendance', [PortalAttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/clock-in', [PortalAttendanceController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [PortalAttendanceController::class, 'clockOut'])->name('attendance.clock-out');

    // Leave
    Route::get('/leave', [PortalLeaveController::class, 'index'])->name('leave.index');
    Route::get('/leave/create', [PortalLeaveController::class, 'create'])->name('leave.create');
    Route::post('/leave', [PortalLeaveController::class, 'store'])->name('leave.store');
    Route::post('/leave/{leaveRequest}/cancel', [PortalLeaveController::class, 'cancel'])->name('leave.cancel');

    // Payslips
    Route::get('/payslips', [PortalPayslipController::class, 'index'])->name('payslips.index');
    Route::get('/payslips/{payrollItem}', [PortalPayslipController::class, 'show'])->name('payslips.show');
    Route::get('/payslips/{payrollItem}/pdf', [PortalPayslipController::class, 'pdf'])->name('payslips.pdf');

    // Overtime
    Route::get('/overtime', [PortalOvertimeController::class, 'index'])->name('overtime.index');
    Route::get('/overtime/create', [PortalOvertimeController::class, 'create'])->name('overtime.create');
    Route::post('/overtime', [PortalOvertimeController::class, 'store'])->name('overtime.store');
    Route::post('/overtime/{overtimeRequest}/cancel', [PortalOvertimeController::class, 'cancel'])->name('overtime.cancel');

    // Reimbursements
    Route::get('/reimbursements', [PortalReimbursementController::class, 'index'])->name('reimbursements.index');
    Route::get('/reimbursements/create', [PortalReimbursementController::class, 'create'])->name('reimbursements.create');
    Route::post('/reimbursements', [PortalReimbursementController::class, 'store'])->name('reimbursements.store');
    Route::get('/reimbursements/{reimbursement}', [PortalReimbursementController::class, 'show'])->name('reimbursements.show');

    // Announcements
    Route::get('/announcements', [PortalAnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/{announcement}', [PortalAnnouncementController::class, 'show'])->name('announcements.show');

    // Face Recognition Status
    Route::get('/face-recognition/status', [PortalAttendanceController::class, 'faceRecognitionStatus'])->name('face-recognition.status');
});

/*
|--------------------------------------------------------------------------
| Superadmin Routes
|--------------------------------------------------------------------------
*/

// Superadmin Auth (Guest)
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/', [SuperadminAuthController::class, 'indexLoginRedirect'])->name('index');
        Route::get('login', [SuperadminAuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [SuperadminAuthController::class, 'login']);
    });

    Route::middleware(['auth', 'superadmin'])->group(function () {
        Route::post('logout', [SuperadminAuthController::class, 'logout'])->name('logout');

        // Dashboard
        Route::get('/', [SuperadminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard2', [Dashboard2Controller::class, 'index'])->name('dashboard2');

        // User Management
        Route::resource('users', App\Http\Controllers\Superadmin\UserController::class)->only(['index', 'show', 'create', 'store']);
        Route::get('users/{user}/edit-password', [App\Http\Controllers\Superadmin\UserController::class, 'editPassword'])->name('users.edit-password');
        Route::put('users/{user}/update-password', [App\Http\Controllers\Superadmin\UserController::class, 'updatePassword'])->name('users.update-password');

        // Change Password
        Route::get('change-password', [ChangePasswordController::class, 'index'])->name('change-password.index');
        Route::put('change-password', [ChangePasswordController::class, 'update'])->name('change-password.update');

        // Company Management (View Only)
        Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');

        // Plan Management
        Route::patch('plans/{plan}/toggle-status', [PlanController::class, 'toggleStatus'])->name('plans.toggle-status');
        Route::resource('plans', PlanController::class);

        // Pembayaran Peserta
        Route::get('pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('pembayaran/{pembayaran}', [PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::post('pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])->name('pembayaran.verifikasi');
        Route::post('pembayaran/{pembayaran}/tolak', [PembayaranController::class, 'tolak'])->name('pembayaran.tolak');

        // jenis ujian management
        Route::resource('jenis-ujian', JenisUjianController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['jenis-ujian' => 'jenisUjian']);

        // sub jenis ujian management
        Route::resource('sub-jenis-ujian', SubJenisUjianController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['sub-jenis-ujian' => 'subJenisUjian']);

        // sub indikator management
        Route::resource('sub-indikator', SubIndikatorController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['sub-indikator' => 'subIndikator']);

        // bank soal management
        Route::get('soal/options/sub-jenis-ujian/{jenisUjian}', [SoalController::class, 'subJenisUjianOptions'])->name('soal.options.sub-jenis-ujian');
        Route::get('soal/options/sub-indikator/{subJenisUjian}', [SoalController::class, 'subIndikatorOptions'])->name('soal.options.sub-indikator');
        Route::get('soal/template-import/{subJenisUjian?}/{ujian?}/{subIndikator?}', [SoalController::class, 'downloadTemplate'])->name('soal.template');
        Route::post('soal/upload-gambar-editor', [SoalController::class, 'uploadGambarEditor'])->name('soal.upload-editor');
        Route::get('soal/{soal}/preview', [SoalController::class, 'preview'])->name('soal.preview');
        Route::resource('soal', SoalController::class)
            ->except(['show'])
            ->parameters(['soal' => 'soal']);

        // ujian management
        Route::resource('ujian', UjianController::class)
            ->except(['show'])
            ->parameters(['ujian' => 'ujian']);

        // kelola soal di ujian
        Route::get('ujian/{ujian}/soal', [UjianSoalController::class, 'index'])->name('ujian.soal.index');
        Route::get('ujian/{ujian}/soal/cetak', [UjianSoalController::class, 'cetak'])->name('ujian.soal.cetak');
        Route::get('ujian/{ujian}/remaining', [UjianSoalController::class, 'remaining'])->name('ujian.soal.remaining');
        Route::get('ujian/{ujian}/bank-soal-options', [UjianSoalController::class, 'bankSoalOptions'])->name('ujian.soal.bank-options');
        Route::get('ujian/{ujian}/bank-soal-lengkap', [UjianSoalController::class, 'bankSoalLengkap'])->name('ujian.soal.bank-lengkap');
        Route::post('ujian/{ujian}/soal/attach', [UjianSoalController::class, 'attach'])->name('ujian.soal.attach');
        Route::post('ujian/{ujian}/soal/reorder', [UjianSoalController::class, 'reorder'])->name('ujian.soal.reorder');
        Route::get('ujian/{ujian}/finalisasi', [UjianSoalController::class, 'finalisasi'])->name('ujian.soal.finalisasi');
        Route::post('ujian/{ujian}/finalisasi', [UjianSoalController::class, 'finalize'])->name('ujian.soal.finalize');
        Route::delete('ujian/{ujian}/finalisasi', [UjianSoalController::class, 'unfinalize'])->name('ujian.soal.unfinalize');
        Route::post('ujian/{ujian}/soal/import', [UjianSoalController::class, 'importExcel'])->name('ujian.soal.import');
        Route::delete('ujian/{ujian}/soal/{ujianSoal}/detach', [UjianSoalController::class, 'detach'])->name('ujian.soal.detach');
        Route::post('ujian/{ujian}/activate', [UjianController::class, 'activate'])->name('ujian.activate');
        Route::post('ujian/{ujian}/update-status', [UjianController::class, 'updateStatus'])->name('ujian.update-status');

        // hasil ujian management
        Route::prefix('hasil-ujian')->name('hasil-ujian.')->group(function () {
            Route::get('/', [HasilUjianController::class, 'index'])->name('index');
            Route::get('/{ujian}', [HasilUjianController::class, 'show'])->name('show');
            Route::get('/{ujian}/live-score', [HasilUjianController::class, 'liveScore'])->name('live-score');
            Route::get('/{ujian}/final-score', [HasilUjianController::class, 'finalScore'])->name('final-score');
            Route::get('/{ujian}/soal-analysis', [HasilUjianController::class, 'soalAnalysis'])->name('soal-analysis');
            Route::get('/{ujian}/peserta', [HasilUjianController::class, 'pesertaList'])->name('peserta-list');
            Route::get('/{ujian}/peserta/{peserta}/riwayat', [HasilUjianController::class, 'pesertaRiwayat'])->name('peserta-riwayat');
            Route::get('/{ujian}/peserta/{peserta}/riwayat/pdf', [HasilUjianController::class, 'exportRiwayatPdf'])->name('peserta-riwayat-pdf');
            Route::get('/{ujian}/peserta/{peserta}/hasil', [HasilUjianController::class, 'detailHasilPeserta'])->name('peserta-hasil');
            Route::get('/{ujian}/peserta/{peserta}/hasil/pdf', [HasilUjianController::class, 'exportHasilPdf'])->name('peserta-hasil-pdf');
            Route::post('/{ujian}/peserta/{peserta}/reset', [HasilUjianController::class, 'resetPeserta'])->name('peserta-reset');
            Route::get('/{ujian}/peserta/{peserta}/review', [HasilUjianController::class, 'reviewPeserta'])->name('review-peserta');
            Route::post('/{ujian}/peserta/{peserta}/force-finalize', [HasilUjianController::class, 'forceFinalize'])->name('force-finalize');
            Route::get('/{ujian}/management', [HasilUjianController::class, 'management'])->name('management');
            Route::get('/{ujian}/management/data', [HasilUjianController::class, 'getManagementData'])->name('management.data');
            Route::post('/{ujian}/peserta/{peserta}/toggle-pause', [HasilUjianController::class, 'togglePause'])->name('toggle-pause');
            Route::post('/{ujian}/peserta/{peserta}/force-stop', [HasilUjianController::class, 'forceStop'])->name('force-stop');
            Route::get('/{ujian}/peserta/{peserta}/detail-pengerjaan', [HasilUjianController::class, 'detailPengerjaan'])->name('detail-pengerjaan');
            Route::get('/{ujian}/peserta/{peserta}/detail-pengerjaan/data', [HasilUjianController::class, 'detailPengerjaanData'])->name('detail-pengerjaan-data');
        });

        // absensi management (activation only, no attendance)
        Route::get('absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::get('absensi/ujian/{ujian}/activation', [AbsensiController::class, 'activation'])->name('absensi.activation');
        Route::patch('absensi/ujian/{ujian}/peserta/{pesertaOffline}/toggle', [AbsensiController::class, 'toggleActivation'])->name('absensi.toggle');
        Route::post('absensi/ujian/{ujian}/bulk-toggle', [AbsensiController::class, 'bulkToggleActivation'])->name('absensi.bulk-toggle');

        // legacy redirect ujian peserta-offline to subheader peserta-offline-ujian
        Route::get('ujian/{ujian}/peserta-offline', fn (Ujian $ujian) => redirect()->route('superadmin.peserta-offline-ujian.peserta', $ujian))->name('ujian.peserta-offline.index');

        // data kelas / gelombang peserta offline
        Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas']);

        // ujian peserta offline (fokus kelola peserta ujian)
        Route::prefix('peserta-offline-ujian')->as('peserta-offline-ujian.')->group(function () {
            Route::get('/', [PesertaOfflineUjianController::class, 'index'])->name('index');
            Route::get('{ujian}/peserta', [PesertaOfflineController::class, 'index'])->name('peserta');
            Route::post('{ujian}/attach', [PesertaOfflineController::class, 'attach'])->name('attach');
            Route::post('{ujian}/peserta/store', [PesertaOfflineController::class, 'store'])->name('store');
            Route::delete('{ujian}/peserta/{pesertaOffline}', [PesertaOfflineController::class, 'destroy'])->name('destroy');
            Route::post('{ujian}/peserta/bulk-destroy', [PesertaOfflineController::class, 'bulkDestroy'])->name('bulk-destroy');
            Route::post('{ujian}/peserta/{pesertaOffline}/reset-kode', [PesertaOfflineKodeAksesController::class, 'reset'])->name('reset-kode');
            Route::post('{ujian}/peserta/bulk-reset-kode', [PesertaOfflineKodeAksesController::class, 'bulkReset'])->name('bulk-reset-kode');
            Route::get('{ujian}/export', [PesertaOfflineController::class, 'export'])->name('export');
            Route::get('{ujian}/import', [PesertaOfflineController::class, 'importForm'])->name('import.form');
            Route::post('{ujian}/import', [PesertaOfflineController::class, 'import'])->name('import');
        });

        // master data peserta offline (CRUD per kelas/gelombang)
        Route::get('data-peserta-offline/template', [DataPesertaOfflineController::class, 'downloadTemplate'])
            ->name('data-peserta-offline.template');
        Route::post('data-peserta-offline/import', [DataPesertaOfflineController::class, 'import'])
            ->name('data-peserta-offline.import');
        Route::post('data-peserta-offline/bulk-delete', [DataPesertaOfflineController::class, 'bulkDestroy'])
            ->name('data-peserta-offline.bulk-delete');
        Route::match(['POST', 'DELETE'], 'data-peserta-offline/{data_peserta_offline}/reset-password', [DataPesertaOfflineController::class, 'resetPassword'])
            ->name('data-peserta-offline.reset-password');
        Route::resource('data-peserta-offline', DataPesertaOfflineController::class);

        // monitoring pengawas offline (real-time) - P8-T1
        Route::get('ujian/{ujian}/pengawas', [OfflineMonitoringController::class, 'index'])
            ->name('ujian.pengawas.index');
        Route::get('ujian/{ujian}/pengawas/live', [OfflineMonitoringController::class, 'live'])
            ->name('ujian.pengawas.live');
        Route::post('ujian/{ujian}/pengawas/force-logout/{session}', [OfflineMonitoringController::class, 'forceLogout'])
            ->name('ujian.pengawas.force-logout');

        // pengawas actions: block/unblock peserta, add time extension
        Route::post('ujian/{ujian}/pengawas/peserta/{pesertaOffline}/block', [PengawasActionController::class, 'block'])
            ->name('ujian.pengawas.block');
        Route::post('ujian/{ujian}/pengawas/peserta/{pesertaOffline}/unblock', [PengawasActionController::class, 'unblock'])
            ->name('ujian.pengawas.unblock');
        Route::post('ujian/{ujian}/pengawas/attempt/{ujianPeserta}/extend-time', [PengawasActionController::class, 'addTimeExtension'])
            ->name('ujian.pengawas.extend-time');

        // reset kode akses peserta
        Route::post('ujian/{ujian}/peserta-offline/{pesertaOffline}/reset-kode', [PesertaOfflineKodeAksesController::class, 'reset'])
            ->name('ujian.peserta-offline.reset-kode');
        Route::post('ujian/{ujian}/peserta-offline/bulk-reset-kode', [PesertaOfflineKodeAksesController::class, 'bulkReset'])
            ->name('ujian.peserta-offline.bulk-reset-kode');

        // paket member management
        Route::resource('paket', PaketController::class)
            ->except(['show'])
            ->parameters(['paket' => 'paket']);

        Route::put('paket/{paket}/ujian', [PaketUjianController::class, 'sync'])
            ->name('paket.ujian.sync');

        // manajemen modul (level user)
        Route::resource('user-levels', UserLevelController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['user-levels' => 'userLevel']);

        // master peserta
        Route::post('peserta/import', [PesertaController::class, 'import'])->name('peserta.import');
        Route::resource('peserta', PesertaController::class)
            ->except(['show'])
            ->parameters(['peserta' => 'peserta']);

        // alokasi peserta ke ujian
        Route::get('ujian/{ujian}/peserta', [UjianPesertaController::class, 'index'])->name('ujian.peserta.index');
        Route::get('ujian/{ujian}/peserta/available', [UjianPesertaController::class, 'available'])->name('ujian.peserta.available');
        Route::post('ujian/{ujian}/peserta', [UjianPesertaController::class, 'store'])->name('ujian.peserta.store');
        Route::patch('ujian/{ujian}/peserta/{peserta}/blokir', [UjianPesertaController::class, 'toggleBlokir'])->name('ujian.peserta.blokir');
        Route::delete('ujian/{ujian}/peserta/{peserta}', [UjianPesertaController::class, 'destroy'])->name('ujian.peserta.destroy');
        Route::get('ujian/{ujian}/peserta/export/pdf', [UjianPesertaController::class, 'exportPdf'])->name('ujian.peserta.export.pdf');
        Route::get('ujian/{ujian}/peserta/export/excel', [UjianPesertaController::class, 'exportExcel'])->name('ujian.peserta.export.excel');

        // monitoring & live scoring
        Route::get('ujian/{ujian}/live', [UjianMonitoringController::class, 'liveScoring'])->name('ujian.monitoring.live');
        Route::get('ujian/{ujian}/live/data', [UjianMonitoringController::class, 'liveData'])->name('ujian.monitoring.live-data');
        Route::get('ujian/{ujian}/ranking', [UjianMonitoringController::class, 'ranking'])->name('ujian.monitoring.ranking');
        Route::get('ujian/{ujian}/ranking/export/excel', [UjianMonitoringController::class, 'exportRankingExcel'])->name('ujian.monitoring.ranking.export.excel');
        Route::get('ujian/{ujian}/ranking/export/pdf', [UjianMonitoringController::class, 'exportRankingPdf'])->name('ujian.monitoring.ranking.export.pdf');
        Route::get('ujian/{ujian}/review/{peserta}', [UjianMonitoringController::class, 'review'])->name('ujian.monitoring.review');
        Route::get('ujian/{ujian}/simulasi', [UjianMonitoringController::class, 'simulasi'])->name('ujian.monitoring.simulasi');

        // Latihan (Training Modules) - untuk belajar Laravel
        // Latihan Sederhana: CRUD sederhana dengan 4 input text
        Route::resource('latihan-sederhana', LatihanSederhanaController::class)
            ->parameters(['latihan-sederhana' => 'latihan_sederhana']);

        // Latihan Detail: Form kompleks dengan relasi antar tabel dan modal picker
        Route::get('latihan-detail/search-produk', [LatihanDetailController::class, 'searchProduk'])
            ->name('latihan-detail.search-produk');
        Route::resource('latihan-detail', LatihanDetailController::class)
            ->parameters(['latihan-detail' => 'latihan_detail']);

        // Subscription Management
        Route::patch('subscriptions/{subscription}/activate', [SubscriptionController::class, 'activate'])->name('subscriptions.activate');
        Route::patch('subscriptions/{subscription}/suspend', [SubscriptionController::class, 'suspend'])->name('subscriptions.suspend');
        Route::patch('subscriptions/{subscription}/extend', [SubscriptionController::class, 'extend'])->name('subscriptions.extend');
        Route::patch('subscriptions/{subscription}/change-plan', [SubscriptionController::class, 'changePlan'])->name('subscriptions.change-plan');
        Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'show']);

        // Payment Gateway Management
        Route::patch('payment-gateways/{payment_gateway}/toggle-status', [PaymentGatewayController::class, 'toggleStatus'])->name('payment-gateways.toggle-status');
        Route::resource('payment-gateways', PaymentGatewayController::class);

        // Payment History
        Route::patch('payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
        Route::patch('payments/{payment}/refund', [PaymentController::class, 'refund'])->name('payments.refund');
        Route::resource('payments', PaymentController::class)->only(['index', 'show']);

        // System Monitoring
        Route::prefix('system')->name('system.')->group(function () {
            Route::get('health', [SystemHealthController::class, 'index'])->name('health');

            // Queue Monitor
            Route::post('queue/retry-all', [QueueMonitorController::class, 'retryAll'])->name('queue.retry-all');
            Route::post('queue/flush', [QueueMonitorController::class, 'flush'])->name('queue.flush');
            Route::post('queue/{id}/retry', [QueueMonitorController::class, 'retry'])->name('queue.retry');
            Route::delete('queue/{id}', [QueueMonitorController::class, 'destroy'])->name('queue.destroy');
            Route::get('queue/{id}', [QueueMonitorController::class, 'show'])->name('queue.show');
            Route::get('queue', [QueueMonitorController::class, 'index'])->name('queue.index');

            // Email Logs
            Route::post('email-logs/{emailLog}/resend', [EmailLogController::class, 'resend'])->name('email-logs.resend');
            Route::get('email-logs/{emailLog}', [EmailLogController::class, 'show'])->name('email-logs.show');
            Route::get('email-logs', [EmailLogController::class, 'index'])->name('email-logs.index');

            // Notifications
            Route::get('notifications', [NotificationLogController::class, 'index'])->name('notifications.index');

            // Audit Logs
            Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('audit-logs/{id}', [AuditLogController::class, 'show'])->name('audit-logs.show');

            // Session Management
            Route::get('sessions', [SessionManagementController::class, 'index'])->name('sessions.index');
            Route::delete('sessions/{id}', [SessionManagementController::class, 'destroy'])->name('sessions.destroy');

            // Rate Limit Logs
            Route::post('rate-limits/clear', [RateLimitLogController::class, 'clear'])->name('rate-limits.clear');
            Route::get('rate-limits', [RateLimitLogController::class, 'index'])->name('rate-limits.index');
        });

        // Security - Attack Logs
        Route::prefix('security')->name('security.')->group(function () {
            Route::post('logs/clear', [SecurityLogController::class, 'clear'])->name('logs.clear');
            Route::post('logs/{securityLog}/block-ip', [SecurityLogController::class, 'blockIp'])->name('logs.block-ip');
            Route::resource('logs', SecurityLogController::class)->only(['index', 'show', 'destroy'])->parameters(['logs' => 'securityLog']);

            // Blocked IPs
            Route::post('blocked-ips/{blockedIp}/unblock', [BlockedIpController::class, 'unblock'])->name('blocked-ips.unblock');
            Route::resource('blocked-ips', BlockedIpController::class)->only(['index', 'create', 'store', 'destroy']);
        });
    });
});

/*
|--------------------------------------------------------------------------
| Pengajar (Teacher) Routes
|--------------------------------------------------------------------------
*/
Route::prefix('pengajar')->name('pengajar.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('/login-pengajar', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login-pengajar', [AuthController::class, 'login']);
    });

    Route::middleware(['auth', 'pengajar'])->group(function () {
        Route::post('/logout-pengajar', [AuthController::class, 'logout'])->name('logout');

        // Dashboard
        Route::get('/', [App\Http\Controllers\Pengajar\DashboardController::class, 'index'])->name('dashboard');

        // Soal Management
        Route::resource('soal', App\Http\Controllers\Pengajar\SoalController::class);

        // Change Password
        Route::get('change-password', [App\Http\Controllers\Pengajar\ChangePasswordController::class, 'index'])->name('change-password.index');
        Route::put('change-password', [App\Http\Controllers\Pengajar\ChangePasswordController::class, 'update'])->name('change-password.update');
    });
});

/*
|--------------------------------------------------------------------------
| Pembuat Soal Routes
|--------------------------------------------------------------------------
*/
Route::prefix('pembuat-soal')->name('pembuat-soal.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [App\Http\Controllers\PembuatSoal\AuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [App\Http\Controllers\PembuatSoal\AuthController::class, 'login']);
    });

    Route::middleware(['auth', 'pembuat_soal'])->group(function () {
        Route::get('/', [PembuatSoalDashboardController::class, 'index'])->name('dashboard');

        Route::resource('ujian', App\Http\Controllers\PembuatSoal\UjianController::class)->except(['destroy']);
        Route::post('ujian/{ujian}/update-status', [App\Http\Controllers\PembuatSoal\UjianController::class, 'updateStatus'])->name('ujian.update-status');
        Route::resource('soal', App\Http\Controllers\PembuatSoal\SoalController::class)->except(['destroy']);
        Route::get('soal/{soal}/preview', [App\Http\Controllers\PembuatSoal\SoalController::class, 'preview'])->name('soal.preview');
        Route::get('soal/options/sub-jenis-ujian/{jenisUjian}', [App\Http\Controllers\PembuatSoal\SoalController::class, 'subJenisUjianOptions'])->name('soal.options.sub-jenis-ujian');
        Route::get('soal/options/sub-indikator/{subJenisUjian}', [App\Http\Controllers\PembuatSoal\SoalController::class, 'subIndikatorOptions'])->name('soal.options.sub-indikator');
        Route::get('soal/template-import/{subJenisUjian?}/{ujian?}/{subIndikator?}', [App\Http\Controllers\PembuatSoal\SoalController::class, 'downloadTemplate'])->name('soal.template');
        Route::post('soal/upload-gambar-editor', [App\Http\Controllers\PembuatSoal\SoalController::class, 'uploadGambarEditor'])->name('soal.upload-editor');
        Route::get('ujian/{ujian}/soal', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'index'])->name('ujian.soal.index');
        Route::get('ujian/{ujian}/soal/cetak', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'cetak'])->name('ujian.soal.cetak');
        Route::get('ujian/{ujian}/remaining', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'remaining'])->name('ujian.soal.remaining');
        Route::get('ujian/{ujian}/bank-soal-options', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'bankSoalOptions'])->name('ujian.soal.bank-options');
        Route::get('ujian/{ujian}/bank-soal-lengkap', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'bankSoalLengkap'])->name('ujian.soal.bank-lengkap');
        Route::post('ujian/{ujian}/soal', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'store'])->name('ujian.soal.store');
        Route::post('ujian/{ujian}/soal/attach', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'attach'])->name('ujian.soal.attach');
        Route::delete('ujian/{ujian}/soal/{ujianSoal}', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'detach'])->name('ujian.soal.detach');
        Route::post('ujian/{ujian}/soal/{ujianSoal}/detach', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'detach'])->name('ujian.soal.detach.post');
        Route::get('ujian/{ujian}/soal/create', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'create'])->name('ujian.soal.create');
        Route::post('ujian/{ujian}/soal/import', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'import'])->name('ujian.soal.import');
        Route::get('ujian/{ujian}/finalisasi', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'finalisasi'])->name('ujian.soal.finalisasi');
        Route::post('ujian/{ujian}/finalisasi', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'finalize'])->name('ujian.soal.finalize');
        Route::delete('ujian/{ujian}/finalisasi', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'unfinalize'])->name('ujian.soal.unfinalize');
        Route::post('ujian/{ujian}/soal/reorder', [App\Http\Controllers\PembuatSoal\UjianSoalController::class, 'reorder'])->name('ujian.soal.reorder');
        Route::post('sub-indikator', [App\Http\Controllers\PembuatSoal\SubIndikatorController::class, 'store'])->name('sub-indikator.store');
        Route::resource('peserta', App\Http\Controllers\PembuatSoal\PesertaController::class)->only(['index', 'show']);

        Route::get('change-password', [App\Http\Controllers\PembuatSoal\ChangePasswordController::class, 'index'])->name('change-password.index');
        Route::put('change-password', [App\Http\Controllers\PembuatSoal\ChangePasswordController::class, 'update'])->name('change-password.update');

        Route::post('logout', function () {
            auth()->logout();

            return redirect()->route('pembuat-soal.login');
        })->name('logout');
    });
});

/*
|--------------------------------------------------------------------------
| Keuangan Routes
|--------------------------------------------------------------------------
*/
Route::prefix('keuangan')->name('keuangan.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [App\Http\Controllers\Keuangan\AuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [App\Http\Controllers\Keuangan\AuthController::class, 'login']);
    });

    Route::middleware(['auth', 'keuangan'])->group(function () {
        Route::get('/', [KeuanganDashboardController::class, 'index'])->name('dashboard');

        Route::resource('peserta', App\Http\Controllers\Keuangan\PesertaController::class);
        Route::resource('paket', App\Http\Controllers\Keuangan\PaketController::class);
        Route::get('pembayaran', [App\Http\Controllers\Keuangan\PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('pembayaran/{pembayaran}', [App\Http\Controllers\Keuangan\PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::post('pembayaran/{pembayaran}/verify', [App\Http\Controllers\Keuangan\PembayaranController::class, 'verify'])->name('pembayaran.verify');
        Route::post('pembayaran/{pembayaran}/reject', [App\Http\Controllers\Keuangan\PembayaranController::class, 'reject'])->name('pembayaran.reject');

        Route::get('change-password', [App\Http\Controllers\Keuangan\ChangePasswordController::class, 'index'])->name('change-password.index');
        Route::put('change-password', [App\Http\Controllers\Keuangan\ChangePasswordController::class, 'update'])->name('change-password.update');

        Route::post('logout', function () {
            auth()->logout();

            return redirect()->route('keuangan.login');
        })->name('logout');
    });
});

Route::prefix('pengawas')->name('pengawas.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [App\Http\Controllers\Pengawas\AuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [App\Http\Controllers\Pengawas\AuthController::class, 'login']);
    });

    Route::middleware(['auth', 'pengawas'])->group(function () {
        Route::get('/', App\Http\Controllers\Pengawas\DashboardController::class)->name('dashboard');

        Route::get('absensi', [App\Http\Controllers\Pengawas\AbsensiController::class, 'index'])->name('absensi.index');
        Route::get('absensi/ujian/{ujian}/activation', [App\Http\Controllers\Pengawas\AbsensiController::class, 'activation'])->name('absensi.activation');
        Route::patch('absensi/ujian/{ujian}/peserta/{pesertaOffline}/toggle', [App\Http\Controllers\Pengawas\AbsensiController::class, 'toggleActivation'])->name('absensi.toggle');
        Route::post('absensi/ujian/{ujian}/bulk-toggle', [App\Http\Controllers\Pengawas\AbsensiController::class, 'bulkToggleActivation'])->name('absensi.bulk-toggle');

        Route::get('hasil-ujian', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'index'])->name('hasil-ujian.index');
        Route::get('hasil-ujian/{ujian}', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'show'])->name('hasil-ujian.show');
        Route::get('hasil-ujian/{ujian}/final-score', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'finalScore'])->name('hasil-ujian.final-score');
        Route::get('hasil-ujian/{ujian}/peserta/{peserta}/riwayat', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'pesertaRiwayat'])->name('hasil-ujian.peserta-riwayat');
        Route::get('hasil-ujian/{ujian}/peserta/{peserta}/riwayat/pdf', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'exportRiwayatPdf'])->name('hasil-ujian.peserta-riwayat-pdf');
        Route::get('hasil-ujian/{ujian}/peserta/{peserta}/hasil', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'detailHasilPeserta'])->name('hasil-ujian.peserta-hasil');
        Route::get('hasil-ujian/{ujian}/peserta/{peserta}/hasil/pdf', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'exportHasilPdf'])->name('hasil-ujian.peserta-hasil-pdf');
        Route::post('hasil-ujian/{ujian}/peserta/{peserta}/reset', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'resetPeserta'])->name('hasil-ujian.peserta-reset');
        Route::get('hasil-ujian/{ujian}/peserta/{peserta}/review', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'reviewPeserta'])->name('hasil-ujian.review-peserta');
        Route::get('hasil-ujian/{ujian}/peserta/{pesertaUjian}', [App\Http\Controllers\Pengawas\HasilUjianController::class, 'showPeserta'])->name('hasil-ujian.peserta.show');

        Route::get('change-password', [App\Http\Controllers\Pengawas\ChangePasswordController::class, 'index'])->name('change-password.index');
        Route::put('change-password', [App\Http\Controllers\Pengawas\ChangePasswordController::class, 'update'])->name('change-password.update');

        Route::post('logout', function () {
            auth()->logout();

            return redirect()->route('pengawas.login');
        })->name('logout');
    });
});

/*
|--------------------------------------------------------------------------
| Peserta Ujian Routes
|--------------------------------------------------------------------------
*/
Route::prefix('peserta')->name('peserta.')->group(function () {
    // Portal & Login Offline Participant (No Auth Required) - P5-T6 revised flow
    Route::get('ujian-offline', [OfflinePortalController::class, 'index'])->name('ujian.offline.portal');
    Route::post('ujian-offline/login', [OfflinePortalController::class, 'login'])->name('ujian.offline.login');
    Route::get('offline/daftar', [OfflinePortalController::class, 'exams'])->name('offline.exams');
    Route::post('ujian/{ujian}/offline/mulai', [OfflinePortalController::class, 'start'])->name('offline.start');
    Route::post('ujian-offline/logout', [OfflinePortalController::class, 'logout'])->name('ujian.offline.logout');

    Route::middleware('guest')->group(function () {
        Route::get('login', [PesertaAuthController::class, 'showLoginForm'])->name('login');
        Route::post('login', [PesertaAuthController::class, 'login']);
        Route::get('register', [PesertaAuthController::class, 'showRegisterForm'])->name('register');
        Route::post('register', [PesertaAuthController::class, 'register']);
        Route::get('auth/google', [PesertaOAuthController::class, 'redirect'])->name('auth.google');
        Route::get('auth/google/callback', [PesertaOAuthController::class, 'callback'])->name('auth.google.callback');
    });

    Route::middleware(['auth', 'peserta'])->group(function () {
        Route::post('logout', [PesertaAuthController::class, 'logout'])->name('logout');
        Route::get('email/verify/{id}/{hash}', [PesertaAuthController::class, 'verify'])->name('verification.verify');
        Route::post('email/resend', [PesertaAuthController::class, 'resendVerification'])->name('verification.resend');

        Route::get('/', [PesertaDashboardController::class, 'index'])->name('dashboard');

        Route::get('langganan', [PesertaLanggananController::class, 'index'])->name('langganan.index');
        Route::post('langganan/{paket}/pilih', [PesertaLanggananController::class, 'pilih'])->name('langganan.pilih');
        Route::get('langganan/bayar/{pembayaran}', [PesertaLanggananController::class, 'bayar'])->name('langganan.bayar');
        Route::post('langganan/bayar/{pembayaran}/upload', [PesertaLanggananController::class, 'uploadBukti'])->name('langganan.upload-bukti');
        Route::get('langganan/status/{pembayaran}', [PesertaLanggananController::class, 'statusPembayaran'])->name('langganan.status');

        // Notifikasi Peserta
        Route::get('notifications', [App\Http\Controllers\Peserta\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('notifications/{notification}', [App\Http\Controllers\Peserta\NotificationController::class, 'show'])->name('notifications.show');
        Route::post('notifications/mark-all-read', [App\Http\Controllers\Peserta\NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

        Route::get('ujian/{ujian}', [PesertaUjianController::class, 'show'])->name('ujian.show');
        Route::post('ujian/{ujian}/start', [PesertaUjianController::class, 'start'])->name('ujian.start');
    });

    // Exam execution: accessible by authenticated peserta OR offline participant session (C-4/§8.3)
    Route::middleware('exam.access')->group(function () {
        Route::get('ujian/{ujian}/kerjakan', [PesertaUjianController::class, 'kerjakan'])->name('ujian.kerjakan');
        Route::post('ujian/{ujian}/jawaban', [PesertaUjianController::class, 'saveAnswer'])->name('ujian.jawaban');
        Route::get('ujian/{ujian}/heartbeat', [PesertaUjianController::class, 'heartbeat'])->name('ujian.heartbeat');
        Route::post('ujian/{ujian}/submit', [PesertaUjianController::class, 'submit'])->name('ujian.submit');
        Route::get('ujian/{ujian}/hasil-summary', [PesertaUjianController::class, 'hasilSummary'])->name('ujian.hasil-summary');
        Route::get('ujian/{ujian}/hasil', [PesertaUjianController::class, 'hasil'])->name('ujian.hasil');
        Route::get('ujian/{ujian}/analisis', [PesertaUjianController::class, 'analisis'])->name('ujian.analisis');
        Route::get('ujian/{ujian}/pembahasan', [PesertaUjianController::class, 'pembahasan'])->name('ujian.pembahasan');
        Route::get('ujian/{ujian}/leaderboard', [PesertaUjianController::class, 'leaderboard'])->name('ujian.leaderboard');
        Route::get('ujian/{ujian}/riwayat', [PesertaUjianController::class, 'riwayat'])->name('ujian.riwayat');
        Route::post('ujian/{ujian}/retry', [PesertaUjianController::class, 'retry'])->name('ujian.retry');
        Route::post('logout-temporary', [PesertaUjianController::class, 'logoutTemporary'])->name('logout');
    });
});
