<?php

namespace App\Http\Controllers\Murid;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /**
     * Display a listing of the attendance history for the authenticated student.
     */
    public function index(Request $request)
    {
        $murid = Auth::guard('murid')->user();
        if (!$murid) {
            return redirect()->route('login');
        }

        // Get filter parameters
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $status = $request->get('status');

        // Build query scoped to authenticated murid_id and ordered by tanggal
        $query = Absensi::where('murid_id', $murid->id)
            ->with('kelas')
            ->orderBy('tanggal', 'desc')
            ->orderBy('created_at', 'desc');

        // Apply filters on tanggal column
        if ($startDate) {
            $query->whereDate('tanggal', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('tanggal', '<=', $endDate);
        }

        if ($status && $status !== 'all') {
            $normalizedStatus = ucfirst(strtolower(trim($status)));
            if (in_array($normalizedStatus, ['Hadir', 'Terlambat', 'Sakit', 'Izin', 'Alpha'], true)) {
                $query->where('status', $normalizedStatus);
            }
        }

        $attendanceHistory = $query->paginate(15);

        // Get statistics using exact enum casing
        $baseStatsQuery = Absensi::where('murid_id', $murid->id);
        $statistics = [
            'total' => (clone $baseStatsQuery)->count(),
            'hadir' => (clone $baseStatsQuery)->where('status', 'Hadir')->count(),
            'terlambat' => (clone $baseStatsQuery)->where('status', 'Terlambat')->count(),
            'sakit' => (clone $baseStatsQuery)->where('status', 'Sakit')->count(),
            'izin' => (clone $baseStatsQuery)->where('status', 'Izin')->count(),
            'alpha' => (clone $baseStatsQuery)->where('status', 'Alpha')->count(),
        ];

        return view('murid.attendance.index', compact('attendanceHistory', 'statistics'));
    }
}