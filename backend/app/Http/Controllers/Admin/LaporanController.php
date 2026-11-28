<?php

namespace App\Http\Controllers\Admin;

use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        // Pastikan Carbon menggunakan locale Indonesia agar isoFormat menampilkan nama hari/bulan dalam bahasa Indonesia
        Carbon::setLocale('id');

        $todayWib = Carbon::today('Asia/Jakarta')->toDateString();
        $tanggalMulai = $request->input('tanggal_mulai', $todayWib);
        $tanggalAkhir = $request->input('tanggal_akhir', $todayWib);
        $kelasFilter = $request->input('kelas');
        $kelasIdFilter = $request->input('kelas_id');
        $selectedKelas = $kelasIdFilter ? Kelas::find((int) $kelasIdFilter) : null;

        if ($request->has('tahun_ajaran_id')) {
            $tahunAjaranId = $request->input('tahun_ajaran_id');
        } elseif ($selectedKelas && $selectedKelas->tahun_ajaran_id) {
            $tahunAjaranId = $selectedKelas->tahun_ajaran_id;
        } else {
            $tahunAjaranId = TahunAjaran::getActive()?->id;
        }

        $baseQuery = DB::table('absensi')
            ->join('murid', 'absensi.murid_id', '=', 'murid.id')
            ->leftJoin('kelas', DB::raw('COALESCE(absensi.kelas_id, murid.kelas_id)'), '=', 'kelas.id')
            ->whereBetween('absensi.tanggal', [$tanggalMulai, $tanggalAkhir]);

        if ($tahunAjaranId) {
            $baseQuery->where('absensi.tahun_ajaran_id', $tahunAjaranId);
        }

        // Add class filter if specified
        if ($kelasFilter) {
            $baseQuery->where('kelas.nama_kelas', $kelasFilter);
        } elseif ($kelasIdFilter) {
            $baseQuery->where('kelas.id', (int) $kelasIdFilter);
        }

        $rawSummary = (clone $baseQuery)
            ->select('absensi.status', DB::raw('count(*) as total'))
            ->groupBy('absensi.status')
            ->pluck('total', 'status');

        $statusSummary = [
            'Hadir' => (int) ($rawSummary['Hadir'] ?? 0),
            'Terlambat' => (int) ($rawSummary['Terlambat'] ?? 0),
            'Sakit' => (int) ($rawSummary['Sakit'] ?? 0),
            'Izin' => (int) ($rawSummary['Izin'] ?? 0),
            'Alpha' => (int) ($rawSummary['Alpha'] ?? 0),
        ];

        $absensi = (clone $baseQuery)
            ->select('absensi.*', 'murid.nama as nama_murid', 'murid.nis', 'kelas.nama_kelas')
            ->orderBy('absensi.tanggal', 'desc')
            ->orderBy('kelas.nama_kelas', 'asc')
            ->orderBy('murid.nama', 'asc')
            ->paginate(20)
            ->appends([
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_akhir' => $tanggalAkhir,
                'kelas' => $kelasFilter,
                'kelas_id' => $kelasIdFilter,
                'tahun_ajaran_id' => $request->has('tahun_ajaran_id') ? ($tahunAjaranId ?? '') : $tahunAjaranId,
            ]);

        $tahunAjaranList = TahunAjaran::orderByDesc('tahun_mulai')->get();

        // Scope class dropdown to selected academic year
        $kelasList = Kelas::query()
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->orderBy('nama_kelas')
            ->get();

        return view('admin.laporan.index', compact(
            'absensi',
            'tanggalMulai',
            'tanggalAkhir',
            'kelasList',
            'tahunAjaranList',
            'tahunAjaranId',
            'kelasIdFilter',
            'statusSummary'
        ));
    }

    public function export(Request $request)
    {
        $todayWib = Carbon::today('Asia/Jakarta')->toDateString();
        $tanggalMulai = $request->input('tanggal_mulai', $todayWib);
        $tanggalAkhir = $request->input('tanggal_akhir', $todayWib);
        $kelasFilter = $request->input('kelas');
        $kelasIdFilter = $request->input('kelas_id');
        $selectedKelas = $kelasIdFilter ? Kelas::find((int) $kelasIdFilter) : null;

        if ($request->has('tahun_ajaran_id')) {
            $tahunAjaranId = $request->input('tahun_ajaran_id');
        } elseif ($selectedKelas && $selectedKelas->tahun_ajaran_id) {
            $tahunAjaranId = $selectedKelas->tahun_ajaran_id;
        } else {
            $tahunAjaranId = TahunAjaran::getActive()?->id;
        }

        return Excel::download(
            new LaporanExport($tanggalMulai, $tanggalAkhir, $kelasFilter, $tahunAjaranId, $kelasIdFilter),
            'laporan_absensi.xlsx'
        );
    }
}
