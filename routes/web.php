<?php

declare(strict_types=1);

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaceProfileApprovalController;
use App\Http\Controllers\FaceProfileController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\MyAttendanceController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\SchoolSettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isFaceApproved()
        ? redirect()->route('attendance.scan')
        : redirect()->route('profile.enroll-face');
});

// Autentikasi Pengguna
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Rute Terproteksi
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Alur Pendaftaran Wajah (Face Enrollment)
    Route::get('/profile/enroll-face', [FaceProfileController::class, 'create'])->name('profile.enroll-face');
    Route::post('/profile/enroll-face', [FaceProfileController::class, 'store'])->name('profile.enroll-face.store');

    // Endpoint Alias sesuai PRD / SAD
    Route::post('/teacher/face-profile', [FaceProfileController::class, 'store'])->name('teacher.face-profile.store');

    // Ganti kata sandi mandiri
    Route::get('/profile/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/profile/password', [PasswordController::class, 'update'])->name('password.update');

    // Alur Presensi Harian (Check-in / Check-out)
    Route::get('/attendance/scan', [AttendanceController::class, 'scan'])->name('attendance.scan');
    Route::post('/attendance/record', [AttendanceController::class, 'record'])
        ->middleware('throttle:10,1')
        ->name('attendance.record');

    // Endpoint Alias sesuai PRD / SAD
    Route::post('/attendance/store', [AttendanceController::class, 'record'])
        ->middleware('throttle:10,1')
        ->name('attendance.store');

    // Riwayat presensi pribadi
    Route::get('/attendance/history', [MyAttendanceController::class, 'index'])->name('attendance.history');

    // Pemantauan & Rekapitulasi Presensi (Dashboard & Laporan)
    Route::middleware('role:admin,tu')->group(function () {
        Route::get('/reports', [AttendanceReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [AttendanceReportController::class, 'export'])->name('reports.export');

        // Pengaturan sekolah & hari libur
        Route::get('/settings', [SchoolSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SchoolSettingController::class, 'update'])->name('settings.update');
        Route::resource('/holidays', HolidayController::class)->except('show');

        // Verifikasi profil wajah
        Route::get('/face-profiles', [FaceProfileApprovalController::class, 'index'])->name('face-profiles.index');
        Route::post('/face-profiles/{profile}/approve', [FaceProfileApprovalController::class, 'approve'])->name('face-profiles.approve');
        Route::post('/face-profiles/{profile}/reject', [FaceProfileApprovalController::class, 'reject'])->name('face-profiles.reject');
        Route::delete('/face-profiles/{profile}', [FaceProfileApprovalController::class, 'reset'])->name('face-profiles.reset');
    });

    // Manajemen pengguna & audit log (khusus administrator)
    Route::middleware('role:admin')->group(function () {
        Route::resource('/users', UserController::class)->except('show');
        Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });
});
