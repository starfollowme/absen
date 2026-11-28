<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AbsenController extends Controller
{
    /**
     * Retrieve classes taught by the authenticated teacher via active WaliKelas and GuruMapel assignments.
     */
    private function getTaughtClasses(Guru $guru, ?TahunAjaran $activeYear): Collection
    {
        $waliKelasIds = WaliKelasAssignment::query()
            ->where('guru_id', $guru->id)
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->pluck('kelas_id');

        $mapelKelasIds = GuruMapelAssignment::query()
            ->where('guru_id', $guru->id)
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->where('is_active', true)
            ->pluck('kelas_id');

        $kelasIds = $waliKelasIds->merge($mapelKelasIds)->unique()->values();

        if ($kelasIds->isEmpty()) {
            return collect();
        }

        return Kelas::whereIn('id', $kelasIds)
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->where('is_hibernated', false)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();
    }

    /**
     * Menampilkan form untuk mengisi absensi berdasarkan kelas yang diampu guru.
     */
    public function index(Request $request)
    {
        $guru = Auth::guard('guru')->user();
        if (!$guru) {
            return redirect()->route('login');
        }

        $activeYear = TahunAjaran::getActive();
        $kelasList = $this->getTaughtClasses($guru, $activeYear);

        $requestedKelasId = $request->query('kelas_id');
        if ($requestedKelasId !== null && $requestedKelasId !== '') {
            $kelas = $kelasList->firstWhere('id', (int) $requestedKelasId);
            if (!$kelas) {
                abort(403, 'Anda tidak mengampu kelas ini.');
            }
        } else {
            $kelas = $kelasList->first();
        }

        $murid = $kelas
            ? $kelas->murid()->active()->select('id', 'nama', 'nis')->orderBy('nama')->get()
            : collect();

        $todayAttendanceMap = collect();
        if ($kelas && $murid->isNotEmpty()) {
            $todayDate = Carbon::today('Asia/Jakarta')->toDateString();
            $todayAttendanceMap = Absensi::whereIn('murid_id', $murid->pluck('id'))
                ->whereDate('tanggal', $todayDate)
                ->get()
                ->keyBy('murid_id');
        }

        return view('guru.absen.index', compact('murid', 'kelas', 'kelasList', 'todayAttendanceMap'));
    }

    /**
     * Menyimpan data absensi yang dikirim dari form.
     */
    public function store(Request $request)
    {
        $guru = Auth::guard('guru')->user();
        if (!$guru) {
            return redirect()->route('login');
        }

        $activeYear = TahunAjaran::getActive();
        $kelasList = $this->getTaughtClasses($guru, $activeYear);

        $requestedKelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        if ($requestedKelasId !== null && !$kelasList->contains('id', $requestedKelasId)) {
            abort(403, 'Anda tidak berhak mengisi absensi untuk kelas ini.');
        }

        $validated = $request->validate([
            'kelas_id' => ['nullable', 'integer'],
            'status' => ['required', 'array'],
            'status.*' => ['nullable', 'string', 'in:Hadir,Terlambat,Sakit,Izin,Alpha'],
        ]);

        $submittedStatuses = array_filter(
            $validated['status'],
            fn ($status) => !empty($status)
        );

        $students = Murid::whereIn('id', array_keys($submittedStatuses))
            ->get()
            ->keyBy('id');

        $recordsToSave = [];
        foreach ($submittedStatuses as $muridId => $status) {
            $murid = $students->get((int) $muridId);

            if (!$murid) {
                abort(403, 'Murid tidak ditemukan atau tidak berada dalam kelas ampu Anda.');
            }

            if ($requestedKelasId !== null) {
                if ((int) $murid->kelas_id !== $requestedKelasId) {
                    abort(403, 'Murid tidak terdaftar pada kelas yang dipilih.');
                }
            } elseif (!$kelasList->contains('id', (int) $murid->kelas_id)) {
                abort(403, 'Anda tidak berhak mengisi absensi untuk murid di luar kelas ampu Anda.');
            }

            if (($murid->status ?? 'aktif') !== 'aktif' || (bool) $murid->is_hibernated) {
                throw ValidationException::withMessages([
                    'status' => 'Siswa tidak aktif atau sudah lulus.',
                ]);
            }

            $tahunAjaranId = $activeYear?->id ?? $murid->tahun_ajaran_id;
            if (!$tahunAjaranId) {
                throw ValidationException::withMessages([
                    'tahun_ajaran_id' => 'Tahun ajaran aktif tidak ditemukan.',
                ]);
            }

            $recordsToSave[] = [
                'murid' => $murid,
                'status' => $status,
                'tahun_ajaran_id' => $tahunAjaranId,
            ];
        }

        if (empty($recordsToSave)) {
            return back()
                ->withInput()
                ->with('error', 'Pilih minimal satu status absensi siswa.');
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        DB::transaction(function () use ($recordsToSave, $guru, $now, $today) {
            foreach ($recordsToSave as $entry) {
                $finalStatus = $entry['status'] === 'Hadir'
                    ? Absensi::statusFromCheckInTime($now)
                    : $entry['status'];

                Absensi::updateOrCreate(
                    [
                        'murid_id' => $entry['murid']->id,
                        'tanggal' => $today,
                    ],
                    [
                        'kelas_id' => $entry['murid']->kelas_id,
                        'guru_id' => $guru->id,
                        'tahun_ajaran_id' => $entry['tahun_ajaran_id'],
                        'status' => $finalStatus,
                        'jam_datang' => in_array($finalStatus, ['Hadir', 'Terlambat']) ? $now->format('H:i:s') : null,
                        'waktu_absen' => $now->format('H:i:s'),
                        'keterangan' => '',
                    ]
                );
            }
        });

        $redirectRoute = $request->routeIs('walikelas.*') ? 'walikelas.riwayat.index' : 'guru.riwayat.index';

        return redirect()->route($redirectRoute)->with('success', 'Absensi hari ini berhasil disimpan!');
    }

    /**
     * Menampilkan halaman riwayat absensi untuk kelas yang diampu guru.
     */
    public function riwayat(Request $request)
    {
        $guru = Auth::guard('guru')->user();
        if (!$guru) {
            return redirect()->route('login');
        }

        $activeYear = TahunAjaran::getActive();
        $taughtClassIds = $this->getTaughtClasses($guru, $activeYear)->pluck('id');

        $query = Absensi::with(['murid.kelas', 'kelas'])
            ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
            ->where(function ($sub) use ($taughtClassIds) {
                $sub->whereIn('kelas_id', $taughtClassIds)
                    ->orWhere(function ($legacy) use ($taughtClassIds) {
                        $legacy->whereNull('kelas_id')
                            ->whereHas('murid', fn ($q) => $q->whereIn('kelas_id', $taughtClassIds));
                    });
            });

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        $absensi = $query->latest('tanggal')
            ->latest('created_at')
            ->paginate(15);

        $absensi->appends($request->query());

        return view('guru.riwayat.index', compact('absensi'));
    }
}
