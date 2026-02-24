<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Murid;
use App\Models\Kelas;
use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth; // Import Auth facade

class AbsenController extends Controller
{
    /**
     * Menampilkan form untuk mengisi absensi.
     */
    public function index()
    {
        // Logika ini sudah benar
        $kelas = Kelas::where('nama_kelas', 'XII RPL 1')->first();

        // OPTIMASI: Ambil hanya kolom yang diperlukan (id, nama, nis) dan gunakan eager loading
        $murid = $kelas ? $kelas->murid()->select('id', 'nama', 'nis')->get() : collect();

        return view('guru.absen.index', compact('murid', 'kelas'));
    }

    /**
     * Menyimpan data absensi yang dikirim dari form.
     */
    public function store(Request $request)
    {
        // 1. Validasi input
        $request->validate([
            'status' => 'required|array', // Pastikan 'status' ada dan berupa array
            'status.*' => 'nullable|string|in:Hadir,Terlambat,Sakit,Izin,Alpha', // Validasi setiap status
        ]);

        $today = Carbon::today();
        $now = Carbon::now();

        // 2. Looping untuk setiap murid yang diabsen
        foreach ($request->status as $muridId => $status) {
            // Hanya simpan jika status dipilih (bukan string kosong)
            if (!empty($status)) {

                // 3. Gunakan updateOrCreate untuk mencegah data ganda
                // Ini akan mencari absensi untuk muridId pada tanggal hari ini.
                // Jika ada, akan di-update. Jika tidak ada, akan dibuat baru.
                // Terapkan aturan terlambat 06:30 untuk status Hadir otomatis menjadi Terlambat jika lewat ambang
                $finalStatus = $status === 'Hadir' ? \App\Models\Absensi::statusFromCheckInTime($now) : $status;

                Absensi::updateOrCreate(
                    [
                        'murid_id' => $muridId,
                        'tanggal'  => $today,
                    ],
                    [
                        'user_id'    => Auth::id(), // Ambil ID guru yang sedang login
                        'status'     => $finalStatus,
                        'jam_datang' => (in_array($finalStatus, ['Hadir', 'Terlambat'])) ? $now : null,
                        'keterangan' => '', // Bisa ditambahkan jika ada field keterangan
                    ]
                );
            }
        }

        // 4. Redirect ke halaman riwayat dengan pesan sukses
        return redirect()->route('guru.riwayat.index')->with('success', 'Absensi hari ini berhasil disimpan!');
    }

    /**
     * Menampilkan halaman riwayat absensi dengan paginasi.
     */
    public function riwayat()
    {
        // Logika ini sudah benar
        $absensi = Absensi::with(['murid.kelas'])
                           ->latest('tanggal')
                           ->paginate(15);

        return view('guru.riwayat.index', compact('absensi'));
    }
}
