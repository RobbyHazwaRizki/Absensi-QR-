<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ClassController;
use App\Http\Controllers\Admin\ConsentController;
use App\Http\Controllers\Admin\FlagController;
use App\Http\Controllers\Admin\ScanDeviceController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
});

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Private student photo (policy-checked: admin, petugas_scan, or wali_kelas of the class)
    Route::get('/students/{student}/photo', [StudentController::class, 'photo'])
        ->name('students.photo');

    // Scan QR — Petugas + Admin
    Route::middleware('role:admin,petugas_scan')->group(function () {
        Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
        Route::post('/scan', [ScanController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('scan.store');
        Route::post('/scan/sync', [ScanController::class, 'syncOffline'])
            ->middleware('throttle:30,1')
            ->name('scan.sync');
    });

    // Admin only (specific student routes placed before resource route)
    Route::middleware('role:admin')->group(function () {
        Route::get('/students/cards/pdf', [StudentController::class, 'cardsPdf'])
            ->name('students.cards-pdf');
        Route::post('/students/import', [StudentController::class, 'import'])
            ->name('students.import');
        Route::post('/students/{student}/photo', [StudentController::class, 'uploadPhoto'])
            ->name('students.upload-photo');

        Route::resource('classes', ClassController::class)->names('classes');
        Route::resource('academic-years', AcademicYearController::class)->only(['store', 'update', 'destroy']);

        Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::resource('scan-devices', ScanDeviceController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('/students/{student}/consents', [ConsentController::class, 'store'])->name('students.consents.store');
        Route::delete('/students/{student}/consents', [ConsentController::class, 'revoke'])->name('students.consents.revoke');
    });

    // Data master & laporan — Admin + Wali Kelas
    Route::middleware('role:admin,wali_kelas')->group(function () {
        Route::resource('students', StudentController::class);
        Route::post('students/{student}/regenerate-qr', [StudentController::class, 'regenerateQr'])
            ->name('students.regenerate-qr');

        Route::resource('attendances', AttendanceController::class)->only(['index', 'show', 'update']);
        Route::post('/attendances/manual', [AttendanceController::class, 'storeManual'])
            ->name('attendances.manual');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

        Route::get('/flags', [FlagController::class, 'index'])->name('flags.index');
        Route::put('/flags/{flag}', [FlagController::class, 'update'])->name('flags.update');
    });
});
