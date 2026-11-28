<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman utama dashboard admin.
     */
    public function index(Request $request)
    {
        // Set timezone to Indonesian Western Time (WIB)
        Carbon::setLocale('id');

        // Use the admin guard to get the authenticated admin user
        $user = Auth::guard('admin')->user();
        $today = Carbon::now('Asia/Jakarta');

        // If user is not authenticated, redirect to login
        if (!$user) {
            return redirect()->route('login');
        }

        $activeYear = TahunAjaran::getActive();

        $totalGuru = Guru::count();

        $totalMurid = Murid::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->active()
            ->count();

        $totalKelas = Kelas::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->count();

        // Menghitung absensi hari ini
        $hadirHariIni = Absensi::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->whereDate('tanggal', $today->toDateString())
            ->whereIn('status', ['Hadir', 'Terlambat'])
            ->count();

        // Menghitung persentase, aman dari pembagian dengan nol
        $persentaseAbsensi = 0;
        if ($totalMurid > 0) {
            $persentaseAbsensi = round(($hadirHariIni / $totalMurid) * 100);
        }

        // Get filter parameters
        $filterTingkat = $request->get('tingkat');
        $filterJurusan = $request->get('jurusan');
        $filterKelas = $request->get('kelas_id');

        // Base query for filtered data scoped to active academic year
        $kelasQuery = Kelas::with([
            'murid' => fn ($q) => $q->active(),
            'activeWaliKelasAssignment' => fn ($q) => $q
                ->when($activeYear, fn ($yq) => $yq->where('tahun_ajaran_id', $activeYear->id))
                ->with('guru'),
        ])->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id));

        $muridQuery = Murid::with(['kelas'])
            ->active()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id));

        // Apply filters if provided
        if ($filterTingkat) {
            $kelasQuery->where('tingkat', $filterTingkat);
            $muridQuery->whereHas('kelas', function ($q) use ($filterTingkat) {
                $q->where('tingkat', $filterTingkat);
            });
        }

        if ($filterJurusan) {
            $kelasQuery->where('jurusan', $filterJurusan);
            $muridQuery->whereHas('kelas', function ($q) use ($filterJurusan) {
                $q->where('jurusan', $filterJurusan);
            });
        }

        if ($filterKelas) {
            $muridQuery->where('kelas_id', $filterKelas);
        }

        // Get filtered data
        $filteredKelas = $kelasQuery->get();
        $filteredMurid = $muridQuery->get();

        // Get filter options for dropdowns
        $tingkatList = Kelas::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->distinct()->pluck('tingkat')->filter()->sort()->values();
        $jurusanList = Kelas::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->distinct()->pluck('jurusan')->filter()->sort()->values();
        $kelasList = Kelas::with(['murid' => fn ($q) => $q->active()])
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->orderBy('tingkat')->orderBy('nama_kelas')->get();

        // Statistics by filter using activeWaliKelasAssignment
        $denganWali = $filteredKelas->filter(
            fn (Kelas $kelas) => $kelas->activeWaliKelasAssignment->isNotEmpty()
        )->count();

        $kelasStats = [
            'total' => $filteredKelas->count(),
            'dengan_wali' => $denganWali,
            'tanpa_wali' => $filteredKelas->count() - $denganWali,
            'total_murid' => $filteredMurid->count(),
        ];

        $hasMuridFilter = (bool) ($filterTingkat || $filterJurusan || $filterKelas);
        $filteredMuridIds = $filteredMurid->pluck('id');

        // Data untuk chart absensi 7 hari terakhir (filtered jika ada)
        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);

            $hadirQuery = Absensi::query()
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->whereDate('tanggal', $date->toDateString())
                ->whereIn('status', ['Hadir', 'Terlambat']);

            // Apply filter to chart data if murid filter is active
            if ($hasMuridFilter) {
                $hadirQuery->whereIn('murid_id', $filteredMuridIds);
            }

            $hadir = $hadirQuery->count();
            $chartData[] = [
                'date' => $date->format('d/m'),
                'hadir' => $hadir,
                'total' => $hasMuridFilter ? $filteredMurid->count() : $totalMurid,
            ];
        }

        // Distribusi status absensi hari ini (filtered)
        $statusQuery = Absensi::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->whereDate('tanggal', $today->toDateString());

        if ($hasMuridFilter) {
            $statusQuery->whereIn('murid_id', $filteredMuridIds);
        }

        $statusTodayCounts = [
            'Hadir' => (clone $statusQuery)->where('status', 'Hadir')->count(),
            'Terlambat' => (clone $statusQuery)->where('status', 'Terlambat')->count(),
            'Izin' => (clone $statusQuery)->where('status', 'Izin')->count(),
            'Sakit' => (clone $statusQuery)->where('status', 'Sakit')->count(),
            'Alpha' => (clone $statusQuery)->where('status', 'Alpha')->count(),
        ];

        // Notifikasi berbasis data nyata
        $todayDate = $today->toDateString();
        $latestToday = Absensi::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->whereDate('tanggal', $todayDate)
            ->when($hasMuridFilter, fn ($q) => $q->whereIn('murid_id', $filteredMuridIds))
            ->latest('created_at')
            ->first();

        $distinctAbsenToday = Absensi::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->whereDate('tanggal', $todayDate)
            ->when($hasMuridFilter, fn ($q) => $q->whereIn('murid_id', $filteredMuridIds))
            ->distinct('murid_id')
            ->count('murid_id');
        $belumAbsen = max(($hasMuridFilter ? $filteredMurid->count() : $totalMurid) - $distinctAbsenToday, 0);

        $terlambatToday = $statusTodayCounts['Terlambat'];
        $latestTerlambat = Absensi::query()
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->whereDate('tanggal', $todayDate)
            ->when($hasMuridFilter, fn ($q) => $q->whereIn('murid_id', $filteredMuridIds))
            ->where('status', 'Terlambat')
            ->latest('created_at')
            ->first();

        $notifications = [];
        // Notif 1: Terakhir absen dicatat
        $notifications[] = [
            'type' => 'info',
            'message' => $latestToday
                ? 'Terakhir absen dicatat'
                : 'Belum ada absen yang tercatat hari ini',
            'time' => $latestToday
                ? Carbon::parse($latestToday->created_at)->timezone('Asia/Jakarta')->diffForHumans()
                : 'Hari ini'
        ];

        // Notif 2: Murid belum absen
        $notifications[] = [
            'type' => $belumAbsen > 0 ? 'warning' : 'success',
            'message' => $belumAbsen > 0
                ? $belumAbsen . ' murid belum absen hari ini'
                : 'Semua murid sudah tercatat absen',
            'time' => $latestToday
                ? Carbon::parse($latestToday->created_at)->timezone('Asia/Jakarta')->diffForHumans()
                : 'Hari ini'
        ];

        // Notif 3: Jumlah terlambat
        $notifications[] = [
            'type' => $terlambatToday > 0 ? 'warning' : 'success',
            'message' => 'Terlambat hari ini: ' . $terlambatToday . ' murid',
            'time' => $latestTerlambat
                ? Carbon::parse($latestTerlambat->created_at)->timezone('Asia/Jakarta')->diffForHumans()
                : 'Hari ini'
        ];

        return view('admin.dashboard', compact(
            'user',
            'totalGuru',
            'totalMurid',
            'totalKelas',
            'persentaseAbsensi',
            'today',
            'chartData',
            'notifications',
            'statusTodayCounts',
            'tingkatList',
            'jurusanList',
            'kelasList',
            'kelasStats',
            'filteredKelas',
            'filteredMurid'
        ));
    }
}