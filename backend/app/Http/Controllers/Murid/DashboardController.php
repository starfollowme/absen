<?php

namespace App\Http\Controllers\Murid;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Display the student's dashboard summary.
     */
    public function index()
    {
        $murid = Auth::guard('murid')->user();
        if (!$murid) {
            return redirect()->route('login');
        }

        $murid->loadMissing('kelas');

        // Get student's attendance data using murid_id relation
        $totalAbsensi = $murid->absensi()->count();
        $absensiHadir = $murid->absensi()->where('status', 'Hadir')->count();
        $absensiSakit = $murid->absensi()->where('status', 'Sakit')->count();
        $absensiIzin = $murid->absensi()->where('status', 'Izin')->count();
        $absensiAlpha = $murid->absensi()->where('status', 'Alpha')->count();

        // Get today's attendance status in WIB
        $today = Carbon::today('Asia/Jakarta');
        $todayAttendance = $murid->absensi()->whereDate('tanggal', $today->toDateString())->first();
        $currentStatus = $todayAttendance ? $todayAttendance->status : 'belum_absen';

        // Get recent attendance records
        $recentAbsensi = $murid->absensi()
            ->with('kelas')
            ->orderBy('tanggal', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('murid.dashboard_murid', compact(
            'totalAbsensi',
            'absensiHadir',
            'absensiSakit',
            'absensiIzin',
            'absensiAlpha',
            'recentAbsensi',
            'currentStatus'
        ));
    }
}