<?php

namespace App\Http\Middleware;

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
        $kelasId = (int) ($request->route('id_kelas') ?? $request->get('kelas_id'));

        if (!$user || !$kelasId) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        // Jika user adalah Guru model baru
        if ($user instanceof Guru) {
            $active = TahunAjaran::getActive();
            $tahunId = $active?->id;

            // 1) wali kelas aktif
            $isWali = false;
            if ($tahunId) {
                $isWali = WaliKelasAssignment::where('guru_id', $user->id)
                    ->where('kelas_id', $kelasId)
                    ->where('tahun_ajaran_id', $tahunId)
                    ->where('is_active', true)
                    ->where('is_hibernated', false)
                    ->exists();
            }

            // 2) penugasan mapel aktif
            $hasAssignment = GuruMapelAssignment::where('guru_id', $user->id)
                ->where('kelas_id', $kelasId)
                ->when($tahunId, fn($q) => $q->where('tahun_ajaran_id', $tahunId))
                ->where('is_active', true)
                ->exists();

            if ($isWali || $hasAssignment) {
                return $next($request);
            }

            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki penugasan aktif untuk kelas ini.'
            ], 403);
        }

        // Legacy user tipe lain: izinkan saja untuk kompatibilitas
        return $next($request);
    }
}

