<?php

use App\Http\Controllers\Api\Admin\AssignmentManagementController;
use App\Http\Controllers\Api\Admin\CompanyManagementController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\InternManagementController;
use App\Http\Controllers\Api\Admin\ReportExportController;
use App\Http\Controllers\Api\Admin\SystemSettingController;
use App\Http\Controllers\Api\Admin\UserManagementController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DailyReportController;
use App\Http\Controllers\Api\DtrController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\StudentDashboardController;
use App\Http\Controllers\Api\Supervisor\DashboardController as SupervisorDashboardController;
use App\Http\Controllers\Api\Supervisor\DtrReviewController;
use App\Http\Controllers\Api\VerificationController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api');
Route::post('/password/forgot', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:api');
Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:api');
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::post('/email/verification-notification', [VerificationController::class, 'resend'])->middleware('throttle:6,1');

    Route::middleware(['verified', 'role:student,intern'])->group(function () {
        Route::get('/student/dashboard', [StudentDashboardController::class, 'index']);

        Route::post('/dtr/time-in', [DtrController::class, 'timeIn']);
        Route::post('/dtr/time-out', [DtrController::class, 'timeOut']);
        Route::get('/dtr/history', [DtrController::class, 'history']);

        Route::post('/attendance/time-in', [AttendanceController::class, 'timeIn']);
        Route::post('/attendance/time-out', [AttendanceController::class, 'timeOut']);
        Route::get('/dtr/my-records', [DtrController::class, 'myRecords']);
        Route::get('/dtr/monthly', [DtrController::class, 'monthly']);
        Route::get('/dtr/monthly/pdf', [DtrController::class, 'monthlyPdf']);
        Route::post('/dtr/past-progress', [DtrController::class, 'addPastProgress']);

        Route::post('/daily-report', [DailyReportController::class, 'store']);
        Route::get('/daily-report', [DailyReportController::class, 'index']);
    });

    Route::middleware(['verified', 'role:supervisor'])->group(function () {
        Route::get('/supervisor/dashboard', [SupervisorDashboardController::class, 'index']);
        Route::get('/supervisor/daily-reports', [SupervisorDashboardController::class, 'reports']);
        Route::get('/supervisor/dtr/pending', [DtrReviewController::class, 'pending']);

        Route::post('/dtr/approve', [DtrReviewController::class, 'approve']);
        Route::post('/dtr/reject', [DtrReviewController::class, 'reject']);
    });

    Route::prefix('admin')->middleware(['verified', 'role:admin'])->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);
        Route::get('/interns', [AdminController::class, 'interns']);
        Route::get('/dtr-reports', [AdminController::class, 'dtrReports']);

        Route::apiResource('users', UserManagementController::class);
        Route::apiResource('companies', CompanyManagementController::class);
        Route::get('/roles', [UserManagementController::class, 'roles']);

        Route::get('/students', [InternManagementController::class, 'students']);
        Route::get('/supervisors', [InternManagementController::class, 'supervisors']);
        Route::get('/settings', [SystemSettingController::class, 'index']);
        Route::put('/settings', [SystemSettingController::class, 'update']);

        Route::get('/assignments', [AssignmentManagementController::class, 'index']);
        Route::post('/assignments', [AssignmentManagementController::class, 'store']);
        Route::put('/assignments/{assignment}', [AssignmentManagementController::class, 'update']);
        Route::delete('/assignments/{assignment}', [AssignmentManagementController::class, 'destroy']);

        Route::get('/reports/dtr/excel', [ReportExportController::class, 'dtrExcel']);
        Route::get('/reports/attendance/excel', [ReportExportController::class, 'attendanceExcel']);
        Route::get('/reports/progress/excel', [ReportExportController::class, 'progressExcel']);
        Route::get('/reports/dtr/pdf', [ReportExportController::class, 'dtrPdf']);
    });
});
