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
        $tahunAjaranId = $request->has('tahun_ajaran_id')
            ? $request->input('tahun_ajaran_id')
            : TahunAjaran::getActive()?->id;

        $query = DB::table('absensi')
            ->join('murid', 'absensi.murid_id', '=', 'murid.id')
            ->join('kelas', 'murid.kelas_id', '=', 'kelas.id')
            ->select('absensi.*', 'murid.nama as nama_murid', 'murid.nis', 'kelas.nama_kelas')
            ->whereBetween('absensi.tanggal', [$tanggalMulai, $tanggalAkhir]);

        if ($tahunAjaranId) {
            $query->where('absensi.tahun_ajaran_id', $tahunAjaranId);
        }

        // Add class filter if specified
        if ($kelasFilter) {
            $query->where('kelas.nama_kelas', $kelasFilter);
        } elseif ($kelasIdFilter) {
            $query->where('kelas.id', (int) $kelasIdFilter);
        }

        $absensi = $query->orderBy('absensi.tanggal', 'desc')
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
            'tahunAjaranId'
        ));
    }

    public function export(Request $request)
    {
        $todayWib = Carbon::today('Asia/Jakarta')->toDateString();
        $tanggalMulai = $request->input('tanggal_mulai', $todayWib);
        $tanggalAkhir = $request->input('tanggal_akhir', $todayWib);
        $kelasFilter = $request->input('kelas');
        $tahunAjaranId = $request->has('tahun_ajaran_id')
            ? $request->input('tahun_ajaran_id')
            : TahunAjaran::getActive()?->id;

        return Excel::download(
            new LaporanExport($tanggalMulai, $tanggalAkhir, $kelasFilter, $tahunAjaranId),
            'laporan_absensi.xlsx'
        );
    }
}
