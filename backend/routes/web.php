<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\UniversalLoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\KelasImportController;
use App\Http\Controllers\Admin\MuridController;
use App\Http\Controllers\Admin\ExcelCleanerController;
use App\Http\Controllers\Walikelas\KelasManagementController;
use App\Http\Controllers\Admin\TeachingAssignmentController;
use App\Http\Controllers\Admin\TahunAjaranController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [UniversalLoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [UniversalLoginController::class, 'login'])->name('login.post');
Route::post('/logout', [UniversalLoginController::class, 'logout'])->name('logout');

// Test route to check if admin dashboard route works
Route::get('/test-admin-route', function () {
    return redirect()->route('admin.dashboard');
});

// Test route to check admin auth
Route::get('/test-admin-check', function () {
    if (Auth::guard('admin')->check()) {
        return response()->json([
            'authenticated' => true,
            'user' => Auth::guard('admin')->user()
        ]);
    } else {
        return response()->json([
            'authenticated' => false
        ]);
    }
});

// --- GRUP RUTE ADMIN ---
Route::middleware(['admin.auth'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('guru', GuruController::class);

        // Guru Import routes
        Route::get('/guru-import', [GuruController::class, 'showImportForm'])->name('guru.import.form');
        Route::post('/guru-import', [GuruController::class, 'import'])->name('guru.import');
        Route::get('/guru-template', [GuruController::class, 'downloadTemplate'])->name('guru.download-template');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
        Route::resource('users', UserController::class);
        Route::resource('kelas', KelasController::class)->parameters(['kelas' => 'kelas']);
        Route::get('/kelas/{kelas}/students', [KelasController::class, 'getStudents'])->name('kelas.students');
        Route::get('/kelas-export', [KelasController::class, 'export'])->name('kelas.export');

        // Kelas Import routes
        Route::get('/kelas-import', [KelasImportController::class, 'showImportForm'])->name('kelas.import.form');
        Route::post('/kelas-import', [KelasImportController::class, 'importExcel'])->name('kelas.import');
        Route::get('/kelas-template', [KelasImportController::class, 'downloadTemplate'])->name('kelas.template');
        Route::post('/kelas-populate', [KelasImportController::class, 'populateClasses'])->name('kelas.populate');

        // Custom routes for Murid Import/Export (place BEFORE resource to avoid conflict with /murid/{murid})
        Route::post('/murid/import-excel', [MuridController::class, 'importExcel'])->name('murid.import-excel');
        Route::get('/murid/download-template', [MuridController::class, 'downloadTemplate'])->name('murid.download-template');
        Route::get('/murid/export', [MuridController::class, 'export'])->name('murid.export');
        Route::resource('murid', MuridController::class)->where(['murid' => '[0-9]+']);

        // Excel Cleaner routes
        Route::get('/excel-cleaner', [ExcelCleanerController::class, 'index'])->name('excel.cleaner');
        Route::post('/excel-clean', [ExcelCleanerController::class, 'clean'])->name('excel.clean');
        Route::get('/excel-download/{filename}', [ExcelCleanerController::class, 'download'])->name('excel.download');
    });

// --- GRUP RUTE GURU ---
Route::middleware(['guru.auth'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Guru\DashboardController::class, 'index'])->name('dashboard');
        // Use existing controllers: ProfilController (profil) and AbsenController (absen/attendance)
        Route::get('/profile', [\App\Http\Controllers\Guru\ProfilController::class, 'index'])->name('profile.index');
        // If you have an update method, ensure it's defined in ProfilController; otherwise remove/adjust
        // Route::put('/profile', [\App\Http\Controllers\Guru\ProfilController::class, 'update'])->name('profile.update');

        // Attendance (absen) routes handled by AbsenController and RiwayatController
        Route::get('/attendance', [\App\Http\Controllers\Guru\AbsenController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [\App\Http\Controllers\Guru\AbsenController::class, 'store'])->name('attendance.store');
        // Riwayat (history) route
        Route::get('/riwayat', [\App\Http\Controllers\Guru\RiwayatController::class, 'index'])->name('riwayat.index');
    });

// --- GRUP RUTE WALIKELAS ---
Route::middleware(['guru.auth'])
    ->prefix('walikelas')
    ->name('walikelas.')
    ->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Guru\DashboardController::class, 'index'])->name('dashboard');

        // Kelas Management Routes
        Route::prefix('kelas')->name('kelas.')->group(function () {
            Route::get('/dashboard', [KelasManagementController::class, 'dashboard'])->name('dashboard');
            Route::get('/students', [KelasManagementController::class, 'viewStudents'])->name('students');
            Route::get('/attendance-reports', [KelasManagementController::class, 'attendanceReports'])->name('attendance-reports');
            Route::get('/export-attendance', [KelasManagementController::class, 'exportAttendance'])->name('export-attendance');
            Route::get('/info', [KelasManagementController::class, 'viewClassInfo'])->name('info');
        });

        // Excel Import/Export Routes for Walikelas (limited access)
        Route::get('/murid/export', [MuridController::class, 'export'])
            ->name('murid.export')
            ->middleware('can:export,App\\Models\\Murid');

        // Other walikelas routes
        Route::get('/profile', [\App\Http\Controllers\Guru\ProfilController::class, 'index'])->name('profile.index');
        Route::get('/attendance', [\App\Http\Controllers\Guru\AbsenController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [\App\Http\Controllers\Guru\AbsenController::class, 'store'])->name('attendance.store');
        Route::get('/riwayat', [\App\Http\Controllers\Guru\RiwayatController::class, 'index'])->name('riwayat.index');
    });

// --- GRUP RUTE MURID ---
Route::middleware(['murid.auth'])
    ->prefix('murid')
    ->name('murid.')
    ->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Murid\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [\App\Http\Controllers\Murid\ProfileController::class, 'index'])->name('profile.index');
        Route::put('/profile', [\App\Http\Controllers\Murid\ProfileController::class, 'update'])->name('profile.update');
        Route::get('/attendance-history', [\App\Http\Controllers\Murid\AttendanceController::class, 'index'])->name('attendance.index');
    });

// Tambahkan route admin untuk penugasan guru mapel
Route::middleware(['web','auth','role:super-admin'])->prefix('admin')->group(function () {
    Route::get('/assignments', [TeachingAssignmentController::class, 'index'])->name('admin.assignments.index');
    Route::post('/assignments', [TeachingAssignmentController::class, 'store'])->name('admin.assignments.store');
    Route::patch('/assignments/{id}/toggle', [TeachingAssignmentController::class, 'toggle'])->name('admin.assignments.toggle');
    Route::delete('/assignments/{id}', [TeachingAssignmentController::class, 'destroy'])->name('admin.assignments.destroy');
});

// Tambahkan route admin untuk tahun ajaran
Route::middleware(['admin.auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('tahun-ajaran', TahunAjaranController::class);
    Route::post('tahun-ajaran/{id}/activate', [TahunAjaranController::class, 'activate'])->name('tahun-ajaran.activate');
    Route::post('tahun-ajaran/{id}/hibernate', [TahunAjaranController::class, 'hibernate'])->name('tahun-ajaran.hibernate');
    Route::get('tahun-ajaran/{id}/migrate-teachers', [TahunAjaranController::class, 'migrateTeachers'])->name('tahun-ajaran.migrate-teachers');
    Route::post('tahun-ajaran/{id}/process-migrate-teachers', [TahunAjaranController::class, 'processMigrateTeachers'])->name('tahun-ajaran.process-migrate-teachers');
    Route::get('tahun-ajaran/{id}/migration-report', [TahunAjaranController::class, 'migrationReport'])->name('tahun-ajaran.migration-report');
    
    // API routes
    Route::get('api/tahun-ajaran', [TahunAjaranController::class, 'apiIndex'])->name('api.tahun-ajaran.index');
    Route::post('api/tahun-ajaran/set-active', [TahunAjaranController::class, 'setActive'])->name('api.tahun-ajaran.set-active');
});