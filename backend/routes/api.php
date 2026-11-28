<?php

use Illuminate\Support\Facades\Route;

// Auth Controllers
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AuthMeController;
use App\Http\Controllers\Api\MuridAuthController;
use App\Http\Controllers\Api\WalikelasAuthController;

// Domain Controllers
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\KelasController;
use App\Http\Controllers\Api\AbsensiController;
use App\Http\Controllers\Api\MuridController;
use App\Http\Controllers\Api\GuruMapelAssignmentController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\WaliKelas\WaliKelasController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Konvensi umum:
| - Semua endpoint yang membutuhkan akun/login berada di dalam middleware auth:sanctum
| - Logout selalu POST & butuh token
| - Hindari duplikasi path yang sama dengan prefix berbeda
| - Gunakan prefix yang jelas: /auth, /murid, /walikelas, /absensi, /kelas
*/

// ===================
// PUBLIC (tanpa token)
// ===================

// Health-check sederhana
Route::get('/ping', function () {
    return response()->json([
        'success' => true,
        'message' => 'pong',
        'time'    => now()->toISOString(),
    ]);
});

// Auth umum (opsional, untuk kompatibilitas lama aplikasi admin)
Route::prefix('auth')->group(function () {
    Route::post('/login',  [AuthController::class, 'login']); // Universal login for all user types
    // Also add walikelas login for compatibility
    Route::post('/walikelas-login', [WalikelasAuthController::class, 'login']);
    // Alternative route that matches Flutter expectation
    Route::post('/login/walikelas', [WalikelasAuthController::class, 'login']);
    // /auth/logout & /auth/user dipindah ke protected di bawah
});

// Login khusus per peran (public)
Route::post('/murid/login',     [MuridAuthController::class, 'login']);
Route::post('/walikelas/login', [WalikelasAuthController::class, 'login']);

// Additional login routes for compatibility
Route::post('/auth/walikelas-login', [WalikelasAuthController::class, 'login']);
Route::post('/auth/murid-login', [MuridAuthController::class, 'login']);

// ===================
// PROTECTED (butuh token Sanctum)
// ===================
Route::middleware(['auth:sanctum'])->group(function () {

    // Debug endpoint for configuration (authenticated only)
    Route::get('/debug-config', function () {
        return response()->json([
            'success' => true,
            'app_url' => config('app.url'),
            'timestamp' => now()->toISOString(),
            'recent_bukti' => \App\Models\Absensi::whereNotNull('bukti')->latest()->take(2)->pluck('bukti'),
        ]);
    });

    // ---- Auth umum (kompatibilitas lama admin) ----
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user',    AuthMeController::class);
        Route::put('/change-password', [AuthMeController::class, 'changePassword']);
    });

    // ---- Auth murid ----
    Route::prefix('murid')->group(function () {
        Route::post('/logout', [MuridAuthController::class, 'logout']);
        Route::get('/me',      [MuridAuthController::class, 'me']); // alias: /murid/user
        Route::get('/user',    [MuridAuthController::class, 'me']);
        Route::put('/change-password', [MuridAuthController::class, 'changePassword']);

        // Status absensi hari ini (gunakan AbsensiController yang mendukung token Murid dan legacy)
        Route::get('/today-status', [AbsensiController::class, 'myTodayStatus']);

        // Riwayat absensi milik murid yang login
        Route::get('/riwayat',             [AbsensiController::class, 'myRiwayat']);
        Route::get('/absensi/hari-ini',    [AbsensiController::class, 'myTodayStatus']); // jika ada
        Route::get('/absensi/riwayat',     [AbsensiController::class, 'myRiwayat']);     // alias

        // Scan & upload bukti oleh murid
        Route::post('/absensi/scan',          [AbsensiController::class, 'scan']);
        Route::post('/absensi/upload-bukti',  [AbsensiController::class, 'uploadBukti']);
        // (opsional alias lama)
        Route::post('/upload-bukti',          [AbsensiController::class, 'uploadBukti']);
    });

    // ---- Guru (penugasan mapel) ----
    Route::prefix('guru')->group(function () {
        Route::get('/mapel/assignments', [GuruMapelAssignmentController::class, 'index']);
        Route::post('/mapel/assignments', [GuruMapelAssignmentController::class, 'store']);
        Route::patch('/mapel/assignments/{id}/toggle', [GuruMapelAssignmentController::class, 'toggle'])->whereNumber('id');
        Route::delete('/mapel/assignments/{id}', [GuruMapelAssignmentController::class, 'destroy'])->whereNumber('id');
        Route::get('/kelas-saya', [GuruMapelAssignmentController::class, 'kelasSaya']);
    });

    // ---- Walikelas ----
    Route::prefix('walikelas')->group(function () {
        // Info akun walikelas
        Route::post('/logout', [WalikelasAuthController::class, 'logout']);
        Route::get('/user',    [WalikelasAuthController::class, 'me']);
        Route::get('/me',      [WaliKelasController::class, 'getAuthenticatedUser']);
        Route::put('/change-password', [WalikelasAuthController::class, 'changePassword']);

        // Data kelas & murid dalam kelas walikelas
        Route::get('/kelas',        [KelasController::class, 'index']);
        Route::get('/students',     [WaliKelasController::class, 'getStudentsInClass']);

        // Absensi rekap walikelas
        Route::get('/attendance/daily',   [WaliKelasController::class, 'getDailyAttendance']);
        Route::get('/attendance/history', [WaliKelasController::class, 'getAttendanceHistory']);
        Route::get('/stats/monthly',      [WaliKelasController::class, 'getMonthlyStats']);

        // Dokumen yang diunggah murid (jika ada fiturnya)
        Route::get('/documents', [WaliKelasController::class, 'getUploadedDocuments']);

        // (opsional) rekap absensi per kelas
        Route::get('/absensi/kelas', [AbsensiController::class, 'getAbsensiByKelas']);
    });

    // ---- Kelas (umum untuk role yang diizinkan) ----
    Route::get('/kelas', [KelasController::class, 'index']);

    // ---- Akun: ganti password (Murid/Guru/Admin yang punya field password) ----
    Route::post('/account/change-password', [PasswordController::class, 'change']);

    // ---- Murid (data master) ----
    Route::prefix('murid')->group(function () {
        Route::get('/',            [MuridController::class, 'index']);
        Route::get('/{id}',        [MuridController::class, 'show'])->whereNumber('id');
        Route::get('/nis/{nis}',   [MuridController::class, 'getByNis']);
    });

    // ---- Absensi (umum) ----
    Route::prefix('absensi')->group(function () {
        Route::get('/daily',           [AbsensiController::class, 'getDailyAttendance']); // jika ada
        Route::get('/history',         [AbsensiController::class, 'getRiwayat']);         // rekap umum
        Route::post('/scan',           [AbsensiController::class, 'scan']);
        Route::post('/upload-bukti',   [AbsensiController::class, 'uploadBukti']);
        Route::get('/detail/{id}',     [AbsensiController::class, 'getDetail'])->whereNumber('id');
        Route::put('/update/{id}',     [AbsensiController::class, 'update'])->whereNumber('id');
        Route::put('/{id}',            [AbsensiController::class, 'update'])->whereNumber('id');
        Route::post('/manual',         [AbsensiController::class, 'absensiManual']);
        Route::get('/stats',           [AbsensiController::class, 'getStats']);           // jika ada
        Route::get('/stats/monthly',   [AbsensiController::class, 'getMonthlyStats']);    // jika ada
        Route::get('/kelas/{id_kelas}',[AbsensiController::class, 'getAbsensiByKelas'])
            ->middleware('canTeach')
            ->whereNumber('id_kelas');
    });

    // ---- Documents (placeholder aman) ----
    Route::prefix('documents')->group(function () {
        Route::get('/', function () {
            return response()->json(['success' => true, 'data' => []]);
        });
        Route::post('/upload', function () {
            return response()->json(['success' => true, 'message' => 'Document uploaded successfully']);
        });
    });
});
