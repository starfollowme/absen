<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;

class RiwayatController extends Controller
{
    /**
     * Menampilkan halaman riwayat absensi dengan filter dan paginasi.
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // 1. Memulai query builder dengan relasi yang dibutuhkan
        $query = Absensi::with(['murid.kelas']);

        // 2. Cek apakah ada input tanggal dari request untuk filtering
        if ($request->has('tanggal') && $request->tanggal != '') {
            // Jika ada, tambahkan kondisi whereDate untuk memfilter berdasarkan tanggal
            $query->whereDate('tanggal', $request->tanggal);
        }

        // 3. Urutkan berdasarkan tanggal terbaru dan lakukan paginasi
        $riwayat = $query->latest('tanggal')->paginate(15);

        // 4. Mengirim variabel dengan nama 'absensi' ke view
        // Ini cocok dengan variabel yang digunakan di file Blade Anda
        return view('guru.riwayat.index', ['absensi' => $riwayat]);
    }
}
