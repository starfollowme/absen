<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class GuruMapelAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Guru)) {
            return response()->json(['success' => false, 'message' => 'Hanya guru'], 403);
        }
        $active = TahunAjaran::getActive();
        $assignments = GuruMapelAssignment::with('kelas')
            ->where('guru_id', $user->id)
            ->when($active, fn($q) => $q->where('tahun_ajaran_id', $active->id))
            ->orderByDesc('is_active')
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'kelas' => [
                        'id' => $a->kelas_id,
                        'nama_kelas' => $a->kelas?->nama_kelas,
                        'jurusan' => $a->kelas?->jurusan,
                    ],
                    'mapel' => $a->mapel,
                    'is_active' => (bool) $a->is_active,
                ];
            });

        return response()->json(['success' => true, 'data' => $assignments]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Guru)) {
            return response()->json(['success' => false, 'message' => 'Hanya guru'], 403);
        }
        $validated = $request->validate([
            'kelas_id' => ['required','integer','exists:kelas,id'],
            'mapel' => ['nullable','string','max:100'],
            'is_active' => ['nullable','boolean'],
        ]);
        $active = TahunAjaran::getActive();
        if (!$active) {
            return response()->json(['success' => false, 'message' => 'Tahun ajaran aktif tidak ditemukan'], 422);
        }
        $normalizedMapel = trim((string) ($validated['mapel'] ?? ''));

        $assignment = GuruMapelAssignment::updateOrCreate(
            [
                'guru_id' => $user->id,
                'kelas_id' => $validated['kelas_id'],
                'tahun_ajaran_id' => $active->id,
                'mapel' => $normalizedMapel,
            ],
            [
                'is_active' => (bool)($validated['is_active'] ?? true),
            ]
        );
        return response()->json(['success' => true, 'data' => $assignment]);
    }

    public function toggle($id, Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Guru)) {
            return response()->json(['success' => false, 'message' => 'Hanya guru'], 403);
        }
        $assignment = GuruMapelAssignment::where('id', $id)->where('guru_id', $user->id)->firstOrFail();
        $assignment->is_active = !$assignment->is_active;
        $assignment->save();
        return response()->json(['success' => true, 'data' => ['id' => $assignment->id, 'is_active' => $assignment->is_active]]);
    }

    public function destroy($id, Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Guru)) {
            return response()->json(['success' => false, 'message' => 'Hanya guru'], 403);
        }
        GuruMapelAssignment::where('id',$id)->where('guru_id',$user->id)->delete();
        return response()->json(['success' => true]);
    }

    public function kelasSaya(Request $request)
    {
        $user = $request->user();
        if (!($user instanceof Guru)) {
            return response()->json(['success' => false, 'message' => 'Hanya guru'], 403);
        }
        $active = TahunAjaran::getActive();
        $tahunId = $active?->id;
        $items = GuruMapelAssignment::with('kelas')
            ->where('guru_id',$user->id)
            ->when($tahunId, fn($q)=>$q->where('tahun_ajaran_id',$tahunId))
            ->where('is_active', true)
            ->get()
            ->map(fn($a)=>[
                'id'=>$a->kelas_id,
                'nama_kelas'=>$a->kelas?->nama_kelas,
                'jurusan'=>$a->kelas?->jurusan,
            ]);
        return response()->json(['success'=>true,'data'=>$items]);
    }
}

