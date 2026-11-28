<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Closure;
use Illuminate\Http\Request;

class EnsureTeacherCanTeach
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $kelasId = (int) ($request->route('id_kelas') ?? $request->input('id_kelas') ?? $request->input('kelas_id'));
        if ($kelasId <= 0) {
            return response()->json(['success' => false, 'message' => 'ID Kelas diperlukan'], 400);
        }

        if ($user instanceof Admin) {
            return $next($request);
        }

        if ($user instanceof Guru) {
            $active = TahunAjaran::getActive();
            if (!$active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tahun ajaran aktif tidak ditemukan.',
                ], 403);
            }

            $isWali = WaliKelasAssignment::where('guru_id', $user->id)
                ->where('kelas_id', $kelasId)
                ->where('tahun_ajaran_id', $active->id)
                ->where('is_active', true)
                ->where('is_hibernated', false)
                ->exists();

            $hasAssignment = $isWali || GuruMapelAssignment::where('guru_id', $user->id)
                ->where('kelas_id', $kelasId)
                ->where('tahun_ajaran_id', $active->id)
                ->where('is_active', true)
                ->exists();

            if ($hasAssignment) {
                return $next($request);
            }

            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki penugasan aktif untuk kelas ini.',
            ], 403);
        }

        return response()->json([
            'success' => false,
            'message' => 'Akses ditolak.',
        ], 403);
    }
}

