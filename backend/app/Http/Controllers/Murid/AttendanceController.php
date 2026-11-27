<?php

namespace App\Http\Controllers\Murid;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * Display a listing of the attendance history.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        
        // Get filter parameters
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $status = $request->get('status');
        
        // Build query
        $query = Absensi::where('user_id', $user->id)
            ->with('kelas')
            ->orderBy('created_at', 'desc');
        
        // Apply filters
        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }
        
        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }
        
        $attendanceHistory = $query->paginate(15);
        
        // Get statistics
        $statistics = [
            'total' => Absensi::where('user_id', $user->id)->count(),
            'hadir' => Absensi::where('user_id', $user->id)->where('status', 'hadir')->count(),
            'sakit' => Absensi::where('user_id', $user->id)->where('status', 'sakit')->count(),
            'izin' => Absensi::where('user_id', $user->id)->where('status', 'izin')->count(),
            'alpha' => Absensi::where('user_id', $user->id)->where('status', 'alpha')->count(),
        ];
        
        return view('murid.attendance.index', compact('attendanceHistory', 'statistics'));
    }
}