<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Guru;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use App\Models\GuruMapelAssignment;
use App\Http\Resources\KelasResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KelasController extends Controller
{
    /**
     * Display a listing of the resource.
     * For teachers: returns only classes they are assigned to (homeroom + subject teaching)
     * For admins: returns all classes
     *
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            
            // If user is a Guru (teacher), filter by their assignments
            if ($user instanceof Guru) {
                $kelas = $this->getTeacherClasses($user);
            } else {
                // For admin users or other types, return all classes
                $kelas = Kelas::with(['tahunAjaran'])->get();
            }

            // Return sample data if no classes found


            // Return a collection of KelasResource
            return response()->json([
                'success' => true,
                'data' => KelasResource::collection($kelas),
                'message' => 'Data kelas berhasil diambil'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data kelas: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get classes assigned to a specific teacher
     * Includes both homeroom (wali kelas) and subject teaching assignments
     *
     * @param Guru $guru
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getTeacherClasses(Guru $guru)
    {
        $activeTahunAjaran = TahunAjaran::getActive();
        if (!$activeTahunAjaran) {
            return collect([]);
        }

        $kelasIds = collect();

        // Get homeroom classes (wali kelas assignments)
        $waliKelasIds = WaliKelasAssignment::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $activeTahunAjaran->id)
            ->where('is_active', true)
            ->where('is_hibernated', false)
            ->pluck('kelas_id');

        $kelasIds = $kelasIds->merge($waliKelasIds);

        // Get subject teaching classes (guru mapel assignments)
        $mapelKelasIds = GuruMapelAssignment::where('guru_id', $guru->id)
            ->where('tahun_ajaran_id', $activeTahunAjaran->id)
            ->where('is_active', true)
            ->pluck('kelas_id');

        $kelasIds = $kelasIds->merge($mapelKelasIds);

        // Remove duplicates and get unique class IDs
        $uniqueKelasIds = $kelasIds->unique();

        if ($uniqueKelasIds->isEmpty()) {
            return collect([]);
        }

        // Fetch the classes with their relationships
        return Kelas::whereIn('id', $uniqueKelasIds)
            ->where('tahun_ajaran_id', $activeTahunAjaran->id)
            ->where('is_hibernated', false)
            ->with(['tahunAjaran'])
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();
    }
}
