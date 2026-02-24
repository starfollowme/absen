<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanExport;
use App\Models\Kelas;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        // Pastikan Carbon menggunakan locale Indonesia agar isoFormat menampilkan nama hari/bulan dalam bahasa Indonesia
        Carbon::setLocale('id');

        $tanggalMulai = $request->input('tanggal_mulai', Carbon::today()->toDateString());
        $tanggalAkhir = $request->input('tanggal_akhir', Carbon::today()->toDateString());
        $kelasFilter = $request->input('kelas');

        $query = DB::table('absensi')
            ->join('murid', 'absensi.murid_id', '=', 'murid.id')
            ->join('kelas', 'murid.kelas_id', '=', 'kelas.id')
            ->select('absensi.*', 'murid.nama as nama_murid', 'murid.nis', 'kelas.nama_kelas')
            ->whereBetween('absensi.tanggal', [$tanggalMulai, $tanggalAkhir]);

        // Add class filter if specified
        if ($kelasFilter) {
            $query->where('kelas.nama_kelas', $kelasFilter);
        }

        $absensi = $query->orderBy('absensi.tanggal', 'desc')
            ->orderBy('kelas.nama_kelas', 'asc')
            ->orderBy('murid.nama', 'asc')
            ->paginate(20)
            ->appends([
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_akhir' => $tanggalAkhir,
                'kelas' => $kelasFilter
            ]);

        // Get all classes for the filter dropdown
        $kelasList = Kelas::orderBy('nama_kelas')->get();

        return view('admin.laporan.index', compact('absensi', 'tanggalMulai', 'tanggalAkhir', 'kelasList'));
    }

    public function export(Request $request)
    {
        $tanggalMulai = $request->input('tanggal_mulai', Carbon::today()->toDateString());
        $tanggalAkhir = $request->input('tanggal_akhir', Carbon::today()->toDateString());
        $kelasFilter = $request->input('kelas');

        return Excel::download(new LaporanExport($tanggalMulai, $tanggalAkhir, $kelasFilter), 'laporan_absensi.xlsx');
    }
}
