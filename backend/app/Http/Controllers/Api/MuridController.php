<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MuridResource;
use App\Models\Absensi;
use App\Models\Admin;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaliKelasAssignment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class MuridController extends Controller
{
    /**
     * Collect active class IDs taught by a teacher in the given academic year.
     */
    private function getTaughtKelasIds(Guru $guru, ?TahunAjaran $activeYear): Collection
    {
        if (!$activeYear) {
            return collect();
        }

        $waliIds = WaliKelasAssignment::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->pluck('kelas_id');

        $mapelIds = GuruMapelAssignment::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('is_active', true)
            ->pluck('kelas_id');

        return $waliIds->merge($mapelIds)->unique()->values();
    }

    /**
     * Check whether a teacher may access the target student's data.
     */
    private function guruCanAccessStudent(Guru $guru, Murid $murid): bool
    {
        $activeYear = TahunAjaran::getActive();
        if (!$activeYear || !$murid->kelas_id) {
            return false;
        }

        if ($murid->tahun_ajaran_id && (int) $murid->tahun_ajaran_id !== (int) $activeYear->id) {
            return false;
        }

        return $this->getTaughtKelasIds($guru, $activeYear)->contains((int) $murid->kelas_id);
    }

    /**
     * Authorize single-student retrieval across show() and getByNis().
     */
    private function authorizeStudentDetailResponse($user, ?Murid $murid, string $notFoundMessage, string $successMessage): JsonResponse
    {
        if (!$murid) {
            return response()->json([
                'success' => false,
                'message' => $notFoundMessage,
            ], 404);
        }

        if ($user instanceof Admin) {
            return response()->json([
                'success' => true,
                'data' => new MuridResource($murid),
                'message' => $successMessage,
            ]);
        }

        if ($user instanceof Murid) {
            if ((int) $murid->id !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki izin melihat data siswa lain.',
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => new MuridResource($murid),
                'message' => $successMessage,
            ]);
        }

        if ($user instanceof Guru && $this->guruCanAccessStudent($user, $murid)) {
            return response()->json([
                'success' => true,
                'data' => new MuridResource($murid),
                'message' => $successMessage,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Anda tidak memiliki izin mengakses data murid ini.',
        ], 403);
    }

    /**
     * Mendapatkan daftar murid sesuai hak akses aktor dan tahun ajaran aktif.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $activeYear = TahunAjaran::getActive();

        if ($user instanceof Murid) {
            $murids = Murid::with(['kelas', 'tahunAjaran'])
                ->active()
                ->whereKey($user->id)
                ->get();

            return response()->json([
                'success' => true,
                'data' => MuridResource::collection($murids),
                'message' => 'Data murid berhasil diambil',
            ]);
        }

        if ($user instanceof Guru) {
            $taughtKelasIds = $this->getTaughtKelasIds($user, $activeYear);
            if (!$activeYear || $taughtKelasIds->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'data' => [],
                    'message' => 'Data murid berhasil diambil',
                ]);
            }

            $murids = Murid::with(['kelas', 'tahunAjaran'])
                ->active()
                ->where('tahun_ajaran_id', $activeYear->id)
                ->whereIn('kelas_id', $taughtKelasIds)
                ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', (int) $request->input('kelas_id')))
                ->orderBy('nama')
                ->get();

            return response()->json([
                'success' => true,
                'data' => MuridResource::collection($murids),
                'message' => 'Data murid berhasil diambil',
            ]);
        }

        if ($user instanceof Admin) {
            $murids = Murid::with(['kelas', 'tahunAjaran'])
                ->active()
                ->when($activeYear, fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                ->when($request->filled('kelas_id'), fn ($q) => $q->where('kelas_id', (int) $request->input('kelas_id')))
                ->orderBy('nama')
                ->get();

            return response()->json([
                'success' => true,
                'data' => MuridResource::collection($murids),
                'message' => 'Data murid berhasil diambil',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Akses ditolak.',
        ], 403);
    }

    /**
     * Mendapatkan detail murid berdasarkan ID.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        if ($user instanceof Murid && (int) $id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin melihat data siswa lain.',
            ], 403);
        }

        $murid = Murid::with(['kelas', 'tahunAjaran'])->find($id);

        return $this->authorizeStudentDetailResponse(
            $user,
            $murid,
            'Murid tidak ditemukan',
            'Detail murid berhasil diambil'
        );
    }

    /**
     * Mendapatkan data murid berdasarkan NIS.
     */
    public function getByNis(Request $request, $nis)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        if ($user instanceof Murid && (string) $nis !== (string) $user->nis) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin melihat data siswa lain.',
            ], 403);
        }

        $murid = Murid::with(['kelas', 'tahunAjaran'])->where('nis', $nis)->first();

        return $this->authorizeStudentDetailResponse(
            $user,
            $murid,
            'Murid dengan NIS tersebut tidak ditemukan',
            'Data murid berhasil diambil'
        );
    }

    /**
     * Mendapatkan status absensi hari ini untuk murid yang terautentikasi.
     */
    public function getTodayStatus(Request $request)
    {
        $user = $request->user() ?? Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        if ($user instanceof Murid) {
            $murid = $user->load('kelas');
        } elseif ($user instanceof User && !empty($user->nip)) {
            $murid = Murid::with('kelas')->where('nis', $user->nip)->first();
            if (!$murid) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data murid tidak ditemukan',
                ], 404);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Endpoint ini hanya untuk murid.',
            ], 403);
        }

        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $tahunAjaranId = TahunAjaran::getActive()?->id ?? $murid->tahun_ajaran_id;

        $absensi = Absensi::where('murid_id', $murid->id)
            ->whereDate('tanggal', $today)
            ->when($tahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId))
            ->first();

        if ($absensi) {
            $status = strtolower((string) $absensi->status);
        } else {
            $status = $now->hour < 10 ? 'belum_absen' : 'alpha';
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
                    'tingkat' => $murid->kelas->tingkat ?? null,
                ] : null,
                'tanggal' => $today,
                'status' => $status,
                'waktu_absen' => $absensi
                    ? Absensi::formatWibTime($absensi->waktu_absen ?: $absensi->jam_datang, 'H:i:s')
                    : null,
                'foto_path' => $absensi?->bukti,
            ],
        ]);
    }
}
