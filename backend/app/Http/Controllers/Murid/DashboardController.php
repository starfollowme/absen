<?php

namespace App\Http\Controllers\Murid;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $murid = Auth::user();
        
        // Get student's attendance data
        $totalAbsensi = $murid->absensi()->count();
        $absensiHadir = $murid->absensi()->where('status', 'hadir')->count();
        $absensiSakit = $murid->absensi()->where('status', 'sakit')->count();
        $absensiIzin = $murid->absensi()->where('status', 'izin')->count();
        $absensiAlpha = $murid->absensi()->where('status', 'alpha')->count();
        
        // Get today's attendance status
        $today = Carbon::today();
        $todayAttendance = $murid->absensi()->whereDate('tanggal', $today)->first();
        $currentStatus = $todayAttendance ? $todayAttendance->status : 'belum_absen';
        
        // Get recent attendance records
        $recentAbsensi = $murid->absensi()
            ->with('kelas')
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