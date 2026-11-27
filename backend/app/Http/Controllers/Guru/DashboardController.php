<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Kelas;
use App\Models\Absensi;
use App\Models\Murid;
use App\Models\WaliKelasAssignment;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // Set timezone to Indonesian Western Time (WIB)
        Carbon::setLocale('id');
        
        $user = Auth::user();
        $today = Carbon::now('Asia/Jakarta');
        
        // Get class information for this teacher (walikelas)
        // Using the new relationship system with WaliKelasAssignment
        $kelas = null;
        $activeAssignment = $user->activeWaliKelasAssignments()->with('kelas')->first();
        
        if ($activeAssignment) {
            $kelas = $activeAssignment->kelas;
        }
        
        // If no class assigned as wali kelas, try to find their teaching class through mapel assignments
        if (!$kelas) {
            $mapelAssignment = $user->activeMapelAssignments()->with('kelas')->first();
            if ($mapelAssignment) {
                $kelas = $mapelAssignment->kelas;
            }
        }
        
        // Get today's attendance data
        $attendanceData = [];
        $totalStudents = 0;
        $presentStudents = 0;
        $lateStudents = 0; // New counter for late students
        
        if ($kelas) {
            $students = $kelas->muridAktif; // Use muridAktif to get only active students
            $totalStudents = $students->count();
            
            // Get today's attendance records
            $todayAttendance = Absensi::whereDate('tanggal', $today->toDateString())
                                    ->whereIn('murid_id', $students->pluck('id'))
                                    ->get()
                                    ->keyBy('murid_id');
            
            foreach ($students as $student) {
                $attendance = $todayAttendance->get($student->id);
                $status = $attendance ? $attendance->status : 'Belum Absen';
                // Ambil waktu dari waktu_absen jika ada, jika tidak gunakan jam_datang
                $waktu = null;
                if ($attendance) {
                    if ($attendance->waktu_absen) {
                        $waktu = Carbon::parse($attendance->waktu_absen)->setTimezone('Asia/Jakarta')->format('H:i:s');
                    } elseif ($attendance->jam_datang) {
                        $waktu = Carbon::parse($attendance->jam_datang)->setTimezone('Asia/Jakarta')->format('H:i:s');
                    }
                }
                
                $attendanceData[] = [
                    'id' => $student->id,
                    'nama' => $student->nama,
                    'nis' => $student->nis,
                    'status' => $status,
                    'waktu' => $waktu
                ];
                
                if (in_array($status, ['Hadir', 'Terlambat'])) {
                    $presentStudents++;
                }
                
                if ($status === 'Terlambat') {
                    $lateStudents++;
                }
            }
        }
        
        $attendancePercentage = $totalStudents > 0 ? round(($presentStudents / $totalStudents) * 100) : 0;
        
        return view('guru.dashboard', compact(
            'user', 
            'kelas', 
            'attendanceData', 
            'totalStudents', 
            'presentStudents', 
            'lateStudents', // Pass late students count to view
            'attendancePercentage',
            'today'
        ));
    }

    /**
     * Menangani proses logout pengguna.
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Anda telah berhasil logout.');
    }
}