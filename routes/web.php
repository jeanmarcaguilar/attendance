<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Ceo\DashboardController as CeoDashboard;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\Employee\DashboardController as EmployeeDashboard;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OvertimeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PayslipController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrCodeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::get('/', [DashboardController::class, 'index'])->middleware('auth');

// Authenticated area
Route::middleware(['auth', 'active'])->group(function () {

    // Shared
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // Personal QR (any role with employee profile)
    Route::get('/my-qr', function (\Illuminate\Http\Request $r) {
        $emp = $r->user()->employee;
        abort_unless($emp, 404);
        return redirect()->route('qr.show', $emp);
    })->name('my.qr');
    Route::get('/employees/{employee}/qr', [QrCodeController::class, 'show'])->name('qr.show');
    Route::get('/employees/{employee}/qr/image', [QrCodeController::class, 'download'])->name('qr.image');

    // ---------- CEO ----------
    Route::middleware('role:ceo')->prefix('ceo')->name('ceo.')->group(function () {
        Route::get('/dashboard', [CeoDashboard::class, 'index'])->name('dashboard');
        Route::get('/admins', [AdminUserController::class, 'index'])->name('admins.index');
        Route::post('/admins', [AdminUserController::class, 'store'])->name('admins.store');
        Route::post('/admins/{user}/toggle', [AdminUserController::class, 'toggleActive'])->name('admins.toggle');
        Route::post('/admins/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('admins.resetPassword');
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/audit-logs', function () {
            $logs = \App\Models\AuditLog::with('user')->latest()->paginate(30);
            return view('ceo.audit-logs', compact('logs'));
        })->name('audit-logs');
    });

    // ---------- ADMIN / HR (CEO has read access per executive oversight) ----------
    Route::middleware('role:admin,ceo')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');

        Route::resource('employees', EmployeeController::class)->except(['destroy']);
        Route::delete('employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
        Route::post('employees/{employee}/qr', [QrCodeController::class, 'generate'])->name('employees.qr.generate');
        Route::get('employees/{employee}/id-card', [QrCodeController::class, 'idCard'])->name('employees.idcard');
        Route::post('qr/{qrCode}/revoke', [QrCodeController::class, 'revoke'])->name('qr.revoke');

        Route::resource('departments', DepartmentController::class)->except(['show']);
        Route::resource('positions', PositionController::class)->except(['show']);
        Route::resource('schedules', ScheduleController::class)->except(['show'])->parameters(['schedules' => 'schedule']);
        Route::resource('holidays', HolidayController::class)->except(['show']);

        Route::get('/leave', [LeaveController::class, 'manage'])->name('leave.index');
        Route::post('/leave/{leaveRequest}/approve', [LeaveController::class, 'approve'])->name('leave.approve');
        Route::post('/leave/{leaveRequest}/reject', [LeaveController::class, 'reject'])->name('leave.reject');
        Route::get('/leave-balances', [LeaveController::class, 'balances'])->name('leave.balances');
        Route::post('/leave-balances', [LeaveController::class, 'adjustBalance'])->name('leave.balances.adjust');

        Route::get('/overtime', [OvertimeController::class, 'manage'])->name('overtime.index');
        Route::post('/overtime/{overtimeRequest}/approve', [OvertimeController::class, 'approve'])->name('overtime.approve');
        Route::post('/overtime/{overtimeRequest}/reject', [OvertimeController::class, 'reject'])->name('overtime.reject');
        Route::post('/overtime/{overtimeRequest}/verify', [OvertimeController::class, 'verify'])->name('overtime.verify');

        Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/events', [AttendanceController::class, 'events'])->name('attendance.events');
        Route::get('/attendance/{attendanceRecord}', [AttendanceController::class, 'show'])->name('attendance.show');
        Route::post('/attendance/{attendanceRecord}/adjust', [AttendanceController::class, 'adjust'])->name('attendance.adjust');
        Route::post('/attendance/reprocess', [AttendanceController::class, 'reprocess'])->name('attendance.reprocess');

        Route::get('/scanner', [ScannerController::class, 'index'])->name('scanner');
        Route::post('/scanner/scan', [ScannerController::class, 'scan'])->name('scanner.scan')->middleware('throttle:60,1');

        Route::get('/kiosks', [KioskController::class, 'index'])->name('kiosks.index');
        Route::post('/kiosks', [KioskController::class, 'store'])->name('kiosks.store');
        Route::post('/kiosks/{kiosk}/deactivate', [KioskController::class, 'destroy'])->name('kiosks.destroy');

        Route::resource('payroll', PayrollController::class)->only(['index', 'create', 'store', 'show'])->parameters(['payroll' => 'payrollPeriod']);
        Route::post('/payroll/{payrollPeriod}/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
        Route::post('/payroll/{payrollPeriod}/submit', [PayrollController::class, 'submit'])->name('payroll.submit');
        Route::post('/payroll/{payrollPeriod}/release', [PayrollController::class, 'release'])->name('payroll.release');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
        Route::get('/reports/attendance/export', [ReportController::class, 'attendanceExport'])->name('reports.attendance.export');
        Route::get('/reports/leave', [ReportController::class, 'leaveReport'])->name('reports.leave');
        Route::get('/reports/overtime', [ReportController::class, 'overtimeReport'])->name('reports.overtime');
        Route::get('/reports/payroll', [ReportController::class, 'payrollSummary'])->name('reports.payroll');
        Route::get('/reports/payroll/{payrollPeriod}', [ReportController::class, 'payrollDetail'])->name('reports.payroll.detail');
        Route::get('/reports/payroll/{payrollPeriod}/export', [ReportController::class, 'payrollExport'])->name('reports.payroll.export');
    });

    // ---------- CEO also gets HR-level view for review ----------
    Route::middleware('role:ceo,admin')->prefix('hr')->name('hr.')->group(function () {
        Route::get('/payroll/{payrollPeriod}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::post('/payroll/{payrollPeriod}/approve', [PayrollController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/{payrollPeriod}/reject', [PayrollController::class, 'reject'])->name('payroll.reject');
        Route::post('/payroll/{payrollPeriod}/lock', [PayrollController::class, 'lock'])->name('payroll.lock');
    });

    // CEO leave approvals that require executive sign-off
    Route::middleware('role:ceo')->prefix('ceo')->name('ceo.')->group(function () {
        Route::get('/leave', [LeaveController::class, 'manage'])->name('leave.index');
        Route::post('/leave/{leaveRequest}/approve', [LeaveController::class, 'approve'])->name('leave.approve');
        Route::post('/leave/{leaveRequest}/reject', [LeaveController::class, 'reject'])->name('leave.reject');
        Route::get('/overtime', [OvertimeController::class, 'manage'])->name('overtime.index');
        Route::post('/overtime/{overtimeRequest}/approve', [OvertimeController::class, 'approve'])->name('overtime.approve');
        Route::post('/overtime/{overtimeRequest}/reject', [OvertimeController::class, 'reject'])->name('overtime.reject');
    });

    // ---------- EMPLOYEE ----------
    Route::middleware('role:employee')->prefix('me')->name('employee.')->group(function () {
        Route::get('/dashboard', [EmployeeDashboard::class, 'index'])->name('dashboard');
        Route::get('/attendance', function (\Illuminate\Http\Request $r) {
            $emp = $r->user()->employee;
            abort_unless($emp, 403);
            $records = \App\Models\AttendanceRecord::where('employee_id', $emp->id)
                ->latest('work_date')->paginate(20);
            return view('employee.attendance', compact('records', 'emp'));
        })->name('attendance');
        Route::get('/leave', [LeaveController::class, 'index'])->name('leave.index');
        Route::post('/leave', [LeaveController::class, 'store'])->name('leave.store');
        Route::delete('/leave/{leaveRequest}', [LeaveController::class, 'cancel'])->name('leave.cancel');
        Route::get('/overtime', [OvertimeController::class, 'index'])->name('overtime.index');
        Route::post('/overtime', [OvertimeController::class, 'store'])->name('overtime.store');
        Route::get('/payslips', function (\Illuminate\Http\Request $r) {
            $emp = $r->user()->employee;
            abort_unless($emp, 403);
            $records = \App\Models\PayrollRecord::where('employee_id', $emp->id)
                ->whereHas('period', fn ($q) => $q->whereIn('status', ['approved', 'released', 'locked']))
                ->with('period')->latest('id')->paginate(12);
            return view('employee.payslips', compact('records', 'emp'));
        })->name('payslips');
    });

    // Payslips shared (authorization inside controller)
    Route::get('/payslips/{payrollRecord}', [PayslipController::class, 'show'])->name('payslips.show');
    Route::get('/payslips/{payrollRecord}/pdf', [PayslipController::class, 'pdf'])->name('payslips.pdf');
});

// Public QR scanner kiosk — no login required; scans need a kiosk device token or admin session
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/scanner', [ScannerController::class, 'index'])->name('scanner.kiosk');
    Route::post('/scanner/scan', [ScannerController::class, 'scan'])->name('scanner.kiosk.scan');
});
