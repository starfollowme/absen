<?php

namespace App\Http\Controllers\Walikelas;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KelasManagementController extends Controller
{
    /**
     * Get the active class assigned to this wali kelas for the active academic year.
     */
    private function getWaliKelasClass(): ?Kelas
    {
        $guru = Auth::guard('guru')->user();
        if (!$guru) {
            return null;
        }

        $activeYear = TahunAjaran::getActive();
        if (!$activeYear) {
            return null;
        }

        $kelasIds = WaliKelasAssignment::query()
            ->where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->pluck('kelas_id');

        if ($kelasIds->isEmpty()) {
            return null;
        }

        $kelasCollection = Kelas::whereIn('id', $kelasIds)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_hibernated', false)
            ->with(['murid' => fn ($q) => $q->active()])
            ->get();

        if ($kelasCollection->isEmpty()) {
            return null;
        }

        // Return the class with the most active students for consistency
        return $kelasCollection->sortByDesc(function ($kelas) {
            return $kelas->murid->count();
        })->first();
    }

    /**
     * Dashboard for walikelas class management
     */
    public function dashboard()
    {
        $kelas = $this->getWaliKelasClass();
        
        if (!$kelas) {
            return view('walikelas.kelas.no-class');
        }
        
        // Get statistics
        $muridIds = $kelas->murid->pluck('id');
        $totalMurid = $muridIds->count();
        $today = Carbon::today('Asia/Jakarta');
        
        // Today's attendance
        $hadirHariIni = Absensi::whereIn('murid_id', $muridIds)
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->whereDate('tanggal', $today->toDateString())
            ->whereIn('status', ['Hadir', 'Terlambat'])
            ->count();
        
        $tidakHadirHariIni = Absensi::whereIn('murid_id', $muridIds)
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->whereDate('tanggal', $today->toDateString())
            ->whereIn('status', ['Sakit', 'Izin', 'Alpha'])
            ->count();
        
        $belumAbsen = max($totalMurid - ($hadirHariIni + $tidakHadirHariIni), 0);
        
        // This week's attendance summary
        $weekStart = $today->copy()->startOfWeek()->toDateString();
        $weekEnd = $today->copy()->endOfWeek()->toDateString();
        
        $weeklyAttendance = Absensi::whereIn('murid_id', $muridIds)
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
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
        
        $todayDate = Carbon::today('Asia/Jakarta')->toDateString();

        $query = $kelas->murid()->active()->with([
            'absensi' => fn ($q) => $q->whereDate('tanggal', $todayDate)
                ->when($kelas->tahun_ajaran_id, fn ($sub) => $sub->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)),
        ]);
        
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
        
        return view('walikelas.kelas.students', compact('kelas', 'students', 'todayDate'));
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
        
        $tanggalMulai = $request->input('tanggal_mulai', Carbon::today('Asia/Jakarta')->toDateString());
        $tanggalAkhir = $request->input('tanggal_akhir', Carbon::today('Asia/Jakarta')->toDateString());
        $muridIds = $kelas->murid->pluck('id');
        
        $query = Absensi::whereIn('murid_id', $muridIds)
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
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
        $statsBase = Absensi::whereIn('murid_id', $muridIds)
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->whereBetween('tanggal', [$tanggalMulai, $tanggalAkhir]);

        $stats = [
            'Hadir' => (clone $statsBase)->where('status', 'Hadir')->count(),
            'Terlambat' => (clone $statsBase)->where('status', 'Terlambat')->count(),
            'Sakit' => (clone $statsBase)->where('status', 'Sakit')->count(),
            'Izin' => (clone $statsBase)->where('status', 'Izin')->count(),
            'Alpha' => (clone $statsBase)->where('status', 'Alpha')->count(),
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
        
        $tanggalMulai = $request->input('tanggal_mulai', Carbon::today('Asia/Jakarta')->toDateString());
        $tanggalAkhir = $request->input('tanggal_akhir', Carbon::today('Asia/Jakarta')->toDateString());
        
        $absensi = Absensi::whereIn('murid_id', $kelas->murid->pluck('id'))
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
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
            $waktu = Absensi::formatWibTime($data->waktu_absen ?: $data->jam_datang, 'H:i:s');

            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, Carbon::parse($data->tanggal, 'Asia/Jakarta')->format('d/m/Y'));
            $sheet->setCellValue('C' . $row, $data->murid->nis);
            $sheet->setCellValue('D' . $row, $data->murid->nama);
            $sheet->setCellValue('E' . $row, $data->status);
            $sheet->setCellValue('F' . $row, $waktu ?? '-');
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
            Carbon::parse($tanggalMulai, 'Asia/Jakarta')->format('Y-m-d') . '_to_' .
            Carbon::parse($tanggalAkhir, 'Asia/Jakarta')->format('Y-m-d') . '.xlsx';
        
        $tempFile = storage_path('app/temp/' . $filename);
        
        // Create temp directory if it doesn't exist
        if (!file_exists(storage_path('app/temp/'))) {
            mkdir(storage_path('app/temp/'), 0755, true);
        }
        
        $writer->save($tempFile);
        
        return response()->download($tempFile, $filename)->deleteFileAfterSend(true);
    }

    /**
     * Export active students in the assigned wali kelas class to Excel.
     */
    public function exportStudents()
    {
        $kelas = $this->getWaliKelasClass();

        if (!$kelas) {
            return redirect()->back()->with('error', 'Anda tidak memiliki kelas.');
        }

        $kelas->loadMissing('tahunAjaran');
        $students = $kelas->murid()->active()->orderBy('nama')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['No', 'NIS', 'Nama', 'Jenis Kelamin', 'Kelas', 'Tahun Ajaran'];
        $sheet->fromArray($headers, null, 'A1');

        $tahunAjaranNama = $kelas->tahunAjaran?->nama_tahun ?? '-';
        $row = 2;
        foreach ($students as $index => $student) {
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValueExplicit('B' . $row, (string) $student->nis, DataType::TYPE_STRING);
            $sheet->setCellValue('C' . $row, $student->nama);
            $sheet->setCellValue('D' . $row, $student->jenis_kelamin ?? '-');
            $sheet->setCellValue('E' . $row, $kelas->nama_kelas);
            $sheet->setCellValue('F' . $row, $tahunAjaranNama);
            $row++;
        }

        $sheet->getStyle('A1:F1')->getFont()->setBold(true);
        $sheet->getStyle('A1:F1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $safeClassName = Str::slug($kelas->nama_kelas, '_') ?: 'kelas';
        $filename = 'data_murid_' . $safeClassName . '_' . Carbon::now('Asia/Jakarta')->format('Y-m-d') . '.xlsx';

        $tempDir = storage_path('app/temp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $tempFile = $tempDir . '/' . uniqid('murid_export_', true) . '_' . $filename;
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
        $muridIds = $kelas->murid->pluck('id');
        $totalMurid = $muridIds->count();
        
        // This month's attendance
        $now = Carbon::now('Asia/Jakarta');
        $thisMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth = $now->copy()->endOfMonth()->toDateString();
        
        $monthlyStats = Absensi::whereIn('murid_id', $muridIds)
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->whereBetween('tanggal', [$thisMonth, $endOfMonth])
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status');
        
        // Recent attendance (last 7 days)
        $recentAttendance = Absensi::whereIn('murid_id', $muridIds)
            ->when($kelas->tahun_ajaran_id, fn ($q) => $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id))
            ->where('tanggal', '>=', $now->copy()->subDays(7)->toDateString())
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