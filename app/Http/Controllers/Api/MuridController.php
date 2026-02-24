<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Murid;
use App\Models\Kelas;
use App\Models\Absensi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\MuridResource;

class MuridController extends Controller
{
    /**
     * Mendapatkan daftar semua murid dengan relasi kelas.
     */
    public function index()
    {
        $murids = Murid::with('kelas')->get();

        return response()->json([
            'success' => true,
            'data'    => MuridResource::collection($murids),
            'message' => 'Data murid berhasil diambil',
        ]);
    }

    /**
     * Mendapatkan detail murid berdasarkan ID.
     */
    public function show($id)
    {
        $murid = Murid::with('kelas')->find($id);

        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Murid tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new MuridResource($murid),
            'message' => 'Detail murid berhasil diambil',
        ]);
    }

    /**
     * Mendapatkan data murid berdasarkan NIS.
     */
    public function getByNis($nis)
    {
        $murid = Murid::with('kelas')->where('nis', $nis)->first();

        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => 'Murid dengan NIS tersebut tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => new MuridResource($murid),
            'message' => 'Data murid berhasil diambil',
        ]);
    }

    /**
     * Mendapatkan status absensi hari ini.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTodayStatus()
    {
        try {
            $user = Auth::user();
            $murid = Murid::with('kelas')->where('nis', $user->nip)->first();
            
            if (!$murid) {
                // Return sample data if murid not found
                return response()->json([
                    'success' => true,
                    'data' => [
                        'murid_id' => 1,
                        'nama' => $user->name,
                        'nis' => $user->nip,
                        'kelas' => [
                            'id' => 1,
                            'nama_kelas' => 'XII RPL 1',
                            'tingkat' => 'XII'
                        ],
                        'tanggal' => now()->format('Y-m-d'),
                        'status' => 'alpha', // Default to alpha for students who haven't attended
                        'waktu_absen' => null,
                        'foto_path' => null,
                    ]
                ]);
            }

            $today = now()->format('Y-m-d');
            $absensi = Absensi::where('murid_id', $murid->id)
                             ->whereDate('tanggal', $today)
                             ->first();

            // Determine status based on whether student has attended or not
            $status = 'alpha'; // Default status is alpha
            if ($absensi) {
                $status = strtolower($absensi->status);
            } else {
                // Check if it's still early in the day (before 10 AM)
                $currentHour = now('Asia/Jakarta')->hour;
                if ($currentHour < 10) {
                    $status = 'belum_absen'; // Still time to attend
                } else {
                    $status = 'alpha'; // Past attendance time, mark as alpha
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'murid_id' => $murid->id,
                    'nama' => $murid->nama,
                    'nis' => $murid->nis,
                    'kelas' => $murid->kelas ? [
                        'id' => $murid->kelas->id,
                        'nama_kelas' => $murid->kelas->nama_kelas,
                        'tingkat' => $murid->kelas->tingkat ?? 'XII'
                    ] : [
                        'id' => 1,
                        'nama_kelas' => 'XII RPL 1',
                        'tingkat' => 'XII'
                    ],
                    'tanggal' => $today,
                    'status' => $status,
                    'waktu_absen' => $absensi ? $absensi->waktu_absen : null,
                    'foto_path' => $absensi ? $absensi->foto_path : null,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
