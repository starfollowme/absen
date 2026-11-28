<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        // Set timezone to Indonesian Western Time (WIB)
        Carbon::setLocale('id');

        $user = Auth::guard('guru')->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $today = Carbon::now('Asia/Jakarta');
        $activeYear = TahunAjaran::getActive();

        // Get class information for this teacher (walikelas) in active academic year
        $kelas = null;
        $activeAssignment = $user->activeWaliKelasAssignments()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->whereHas('kelas', fn ($q) => $q->where('is_hibernated', false))
            ->with('kelas')
            ->first();

        if ($activeAssignment) {
            $kelas = $activeAssignment->kelas;
        }

        // If no class assigned as wali kelas, try to find their teaching class through mapel assignments
        if (!$kelas) {
            $mapelAssignment = $user->activeMapelAssignments()
                ->whereHas('kelas', fn ($q) => $q->where('is_hibernated', false))
                ->with('kelas')
                ->first();
            if ($mapelAssignment) {
                $kelas = $mapelAssignment->kelas;
            }
        }

        // Get today's attendance data
        $attendanceData = [];
        $totalStudents = 0;
        $presentStudents = 0;
        $lateStudents = 0;

        if ($kelas) {
            $students = $kelas->murid()->active()->orderBy('nama')->get();
            $totalStudents = $students->count();

            // Get today's attendance records
            $todayAttendance = Absensi::whereDate('tanggal', $today->toDateString())
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->whereIn('murid_id', $students->pluck('id'))
                ->get()
                ->keyBy('murid_id');

            foreach ($students as $student) {
                $attendance = $todayAttendance->get($student->id);
                $status = $attendance ? $attendance->status : 'Belum Absen';
                $waktu = null;
                if ($attendance) {
                    $rawTime = $attendance->waktu_absen ?? $attendance->jam_datang;
                    if ($rawTime) {
                        $waktu = Carbon::parse($rawTime, 'Asia/Jakarta')->format('H:i:s');
                    }
                }

                $attendanceData[] = [
                    'id' => $student->id,
                    'nama' => $student->nama,
                    'nis' => $student->nis,
                    'status' => $status,
                    'waktu' => $waktu,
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
            'lateStudents',
            'attendancePercentage',
            'today'
        ));
    }

    /**
     * Menangani proses logout pengguna.
     */
    public function logout(Request $request)
    {
        Auth::guard('guru')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Anda telah berhasil logout.');
    }
}