<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\GuruMapelAssignment;
use App\Models\TahunAjaran;

class TeachingAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $activeYear = TahunAjaran::getActive();
        $tahunId = $activeYear?->id;

        $guruList = Guru::orderBy('nama')->get();
        $kelasList = Kelas::when($tahunId, fn($q)=>$q->where('tahun_ajaran_id', $tahunId))
            ->orderBy('tingkat')->orderBy('nama_kelas')->get();

        $assignments = GuruMapelAssignment::with(['guru','kelas'])
            ->when($tahunId, fn($q)=>$q->where('tahun_ajaran_id', $tahunId))
            ->orderByDesc('is_active')
            ->orderBy('guru_id')
            ->get();

        return view('admin.assignments.index', compact('assignments','guruList','kelasList','activeYear'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'guru_id' => ['required','integer','exists:gurus,id'],
            'kelas_id' => ['required','integer','exists:kelas,id'],
            'mapel' => ['nullable','string','max:100'],
            'is_active' => ['nullable','boolean']
        ]);

        $activeYear = TahunAjaran::getActive();
        if (!$activeYear) {
            return back()->with('error','Tahun ajaran aktif tidak ditemukan');
        }

        GuruMapelAssignment::updateOrCreate(
            [
                'guru_id' => $request->guru_id,
                'kelas_id' => $request->kelas_id,
                'tahun_ajaran_id' => $activeYear->id,
            ],
            [
                'mapel' => $request->mapel,
                'is_active' => (bool)$request->boolean('is_active', true)
            ]
        );

        return back()->with('success','Penugasan berhasil disimpan');
    }

    public function toggle($id)
    {
        $assignment = GuruMapelAssignment::findOrFail($id);
        $assignment->is_active = !$assignment->is_active;
        $assignment->save();
        return back()->with('success','Status penugasan diperbarui');
    }

    public function destroy($id)
    {
        GuruMapelAssignment::where('id',$id)->delete();
        return back()->with('success','Penugasan dihapus');
    }
}

