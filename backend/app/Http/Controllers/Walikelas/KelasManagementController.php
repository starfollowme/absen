<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\User;
use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KelasManagementController extends Controller
{
    /**
     * Get the main class for this wali kelas
     */
    private function getWaliKelasClass()
    {
        $user = Auth::user();
        
        // Get all classes where this user is wali kelas
        $kelasCollection = Kelas::where('wali_kelas_id', $user->id)
            ->with(['murid'])
            ->get();
        
        if ($kelasCollection->isEmpty()) {
            return null;
        }
        
        // Return the class with the most students for consistency
        return $kelasCollection->sortByDesc(function($kelas) {
            return $kelas->murid->count();
        })->first();
    }

    /**
     * Dashboard for walikelas class management
     */
    public function dashboard()
    {
        $user = Auth::user();
        $kelas = $this->getWaliKelasClass();
        
        if (!$kelas) {
            return view('walikelas.kelas.no-class');
        }
        
        // Get statistics
        $totalMurid = $kelas->murid()->count();
        $today = Carbon::today();
        
        // Today's attendance
        $hadirHariIni = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->whereDate('tanggal', $today)
            ->whereIn('status', ['Hadir', 'Terlambat'])
            ->count();
        
        $tidakHadirHariIni = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->whereDate('tanggal', $today)
            ->whereIn('status', ['Sakit', 'Izin', 'Alpha'])
            ->count();
        
        $belumAbsen = $totalMurid - ($hadirHariIni + $tidakHadirHariIni);
        
        // This week's attendance summary
        $weekStart = $today->copy()->startOfWeek();
        $weekEnd = $today->copy()->endOfWeek();
        
        $weeklyAttendance = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->whereBetween('tanggal', [$weekStart, $weekEnd])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status');
        
        return view('walikelas.kelas.dashboard', compact(
            'kelas', 'totalMurid', 'hadirHariIni', 'tidakHadirHariIni', 
            'belumAbsen', 'weeklyAttendance', 'today'
        ));
    }

    /**
     * View students in class
     */
    public function viewStudents(Request $request)
    {
        $kelas = $this->getWaliKelasClass();
        
        if (!$kelas) {
            return view('walikelas.kelas.no-class');
        }
        
        $query = $kelas->murid();
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            });
        }
        
        $students = $query->orderBy('nama')->paginate(15);
        $students->appends($request->query());
        
        return view('walikelas.kelas.students', compact('kelas', 'students'));
    }

    /**
     * View attendance reports
     */
    public function attendanceReports(Request $request)
    {
        $kelas = $this->getWaliKelasClass();
        
        if (!$kelas) {
            return view('walikelas.kelas.no-class');
        }
        
        $tanggalMulai = $request->input('tanggal_mulai', Carbon::today()->toDateString());
        $tanggalAkhir = $request->input('tanggal_akhir', Carbon::today()->toDateString());
        
        $query = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->with(['murid'])
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir]);
        
        // Filter by status if specified
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        $absensi = $query->orderBy('tanggal', 'desc')
            ->orderBy('murid_id')
            ->paginate(20);
        
        $absensi->appends($request->query());
        
        // Get attendance statistics
        $stats = [
            'Hadir' => Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
                ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
                ->where('status', 'Hadir')->count(),
            'Terlambat' => Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
                ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
                ->where('status', 'Terlambat')->count(),
            'Sakit' => Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
                ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
                ->where('status', 'Sakit')->count(),
            'Izin' => Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
                ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
                ->where('status', 'Izin')->count(),
            'Alpha' => Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
                ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
                ->where('status', 'Alpha')->count(),
        ];
        
        return view('walikelas.kelas.attendance-reports', compact(
            'kelas', 'absensi', 'tanggalMulai', 'tanggalAkhir', 'stats'
        ));
    }

    /**
     * Export attendance report to Excel
     */
    public function exportAttendance(Request $request)
    {
        $kelas = $this->getWaliKelasClass();
        
        if (!$kelas) {
            return redirect()->back()->with('error', 'Anda tidak memiliki kelas.');
        }
        
        $tanggalMulai = $request->input('tanggal_mulai', Carbon::today()->toDateString());
        $tanggalAkhir = $request->input('tanggal_akhir', Carbon::today()->toDateString());
        
        $absensi = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->with(['murid'])
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir])
            ->orderBy('tanggal', 'desc')
            ->orderBy('murid_id')
            ->get();
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set headers
        $headers = [
            'No', 'Tanggal', 'NIS', 'Nama Murid', 'Status', 
            'Waktu Absen', 'Keterangan'
        ];
        $sheet->fromArray($headers, null, 'A1');
        
        // Add data
        $row = 2;
        foreach ($absensi as $index => $data) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, Carbon::parse($data->tanggal)->format('d/m/Y'));
            $sheet->setCellValue('C' . $row, $data->murid->nis);
            $sheet->setCellValue('D' . $row, $data->murid->nama);
            $sheet->setCellValue('E' . $row, $data->status);
            $sheet->setCellValue('F' . $row, $data->waktu_absen ? Carbon::parse($data->waktu_absen)->format('H:i:s') : '-');
            $sheet->setCellValue('G' . $row, $data->keterangan ?? '-');
            $row++;
        }
        
        // Add summary at the bottom
        $row += 2;
        $sheet->setCellValue('A' . $row, 'RINGKASAN:');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true);
        
        $summaryData = [
            ['Status', 'Jumlah'],
            ['Hadir', $absensi->where('status', 'Hadir')->count()],
            ['Terlambat', $absensi->where('status', 'Terlambat')->count()],
            ['Sakit', $absensi->where('status', 'Sakit')->count()],
            ['Izin', $absensi->where('status', 'Izin')->count()],
            ['Alpha', $absensi->where('status', 'Alpha')->count()],
        ];
        
        $sheet->fromArray($summaryData, null, 'A' . ($row + 1));
        
        // Style the headers
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Style summary headers
        $summaryHeaderRow = $row + 1;
        $sheet->getStyle('A' . $summaryHeaderRow . ':B' . $summaryHeaderRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $summaryHeaderRow . ':B' . $summaryHeaderRow)->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFCCCC');
        
        // Auto-size columns
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $writer = new Xlsx($spreadsheet);
        
        $filename = 'laporan_absensi_' . $kelas->nama_kelas . '_' . 
                   Carbon::parse($tanggalMulai)->format('Y-m-d') . '_to_' . 
                   Carbon::parse($tanggalAkhir)->format('Y-m-d') . '.xlsx';
        
        $tempFile = storage_path('app/temp/' . $filename);
        
        // Create temp directory if it doesn't exist
        if (!file_exists(storage_path('app/temp/'))) {
            mkdir(storage_path('app/temp/'), 0755, true);
        }
        
        $writer->save($tempFile);
        
        return response()->download($tempFile, $filename)->deleteFileAfterSend(true);
    }

    /**
     * View class information
     */
    public function viewClassInfo()
    {
        $kelas = $this->getWaliKelasClass();
        
        if (!$kelas) {
            return view('walikelas.kelas.no-class');
        }
        
        // Get detailed statistics
        $totalMurid = $kelas->murid()->count();
        
        // This month's attendance
        $thisMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        
        $monthlyStats = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->whereBetween('tanggal', [$thisMonth, $endOfMonth])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status');
        
        // Recent attendance (last 7 days)
        $recentAttendance = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->where('tanggal', '>=', Carbon::now()->subDays(7))
            ->with(['murid'])
            ->orderBy('tanggal', 'desc')
            ->orderBy('waktu_absen', 'desc')
            ->limit(20)
            ->get();
        
        return view('walikelas.kelas.info', compact(
            'kelas', 'totalMurid', 'monthlyStats', 'recentAttendance'
        ));
    }
}