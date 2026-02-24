<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\User;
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

        // Menggunakan Eloquent Model untuk mengambil data (lebih bersih dan standar)
        // Menghitung total guru (users yang bukan super admin)
        $totalGuru = User::whereHas('roles', function($query) {
            $query->whereIn('role_name', ['guru', 'walikelas']);
        })->count();

        $totalMurid = Murid::count();
        $totalKelas = Kelas::count();

        // Menghitung absensi hari ini
        $hadirHariIni = Absensi::whereDate('tanggal', $today->toDateString())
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

        // Base query for filtered data
        $kelasQuery = Kelas::with(['murid', 'waliKelas']);
        $muridQuery = Murid::with(['kelas']);

        // Apply filters if provided
        if ($filterTingkat) {
            $kelasQuery->where('tingkat', $filterTingkat);
            $muridQuery->whereHas('kelas', function($q) use ($filterTingkat) {
                $q->where('tingkat', $filterTingkat);
            });
        }

        if ($filterJurusan) {
            $kelasQuery->where('jurusan', $filterJurusan);
            $muridQuery->whereHas('kelas', function($q) use ($filterJurusan) {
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
        $tingkatList = Kelas::distinct()->pluck('tingkat')->filter()->sort()->values();
        $jurusanList = Kelas::distinct()->pluck('jurusan')->filter()->sort()->values();
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get();

        // Statistics by filter
        $kelasStats = [
            'total' => $filteredKelas->count(),
            'dengan_wali' => $filteredKelas->where('wali_kelas_id', '!=', null)->count(),
            'tanpa_wali' => $filteredKelas->where('wali_kelas_id', null)->count(),
            'total_murid' => $filteredMurid->count(),
        ];

        // Data untuk chart absensi 7 hari terakhir (filtered jika ada)
        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = $today->copy()->subDays($i);
            
            $hadirQuery = Absensi::whereDate('tanggal', $date->toDateString())
                                ->whereIn('status', ['Hadir', 'Terlambat']);
            
            // Apply filter to chart data if murid filter is active
            if ($filterTingkat || $filterJurusan || $filterKelas) {
                $hadirQuery->whereIn('murid_id', $filteredMurid->pluck('id'));
            }
            
            $hadir = $hadirQuery->count();
            $chartData[] = [
                'date' => $date->format('d/m'),
                'hadir' => $hadir,
                'total' => $filterTingkat || $filterJurusan || $filterKelas ? $filteredMurid->count() : $totalMurid
            ];
        }

        
        // Distribusi status absensi hari ini (filtered)
        $statusQuery = Absensi::whereDate('tanggal', $today->toDateString());
        
        if ($filterTingkat || $filterJurusan || $filterKelas) {
            $statusQuery->whereIn('murid_id', $filteredMurid->pluck('id'));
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
        $latestToday = Absensi::whereDate('tanggal', $todayDate)
            ->latest('created_at')
            ->first();

        $distinctAbsenToday = Absensi::whereDate('tanggal', $todayDate)
            ->distinct('murid_id')
            ->count('murid_id');
        $belumAbsen = max(($filterTingkat || $filterJurusan || $filterKelas ? $filteredMurid->count() : $totalMurid) - $distinctAbsenToday, 0);

        $terlambatToday = $statusTodayCounts['Terlambat'];
        $latestTerlambat = Absensi::whereDate('tanggal', $todayDate)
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