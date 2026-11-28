<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\GuruMapelAssignment;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeachingAssignmentController extends Controller
{
    public function index(Request $request)
    {
        $activeYear = TahunAjaran::getActive();
        $tahunAjaranList = TahunAjaran::orderByDesc('tahun_mulai')->get();
        $selectedYearId = $request->has('tahun_ajaran_id')
            ? $request->input('tahun_ajaran_id')
            : $activeYear?->id;

        $guruList = Guru::orderBy('nama')->get();
        $kelasList = Kelas::when($selectedYearId, fn ($q) => $q->where('tahun_ajaran_id', $selectedYearId))
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $assignmentsQuery = GuruMapelAssignment::with(['guru', 'kelas', 'tahunAjaran'])
            ->when($selectedYearId, fn ($q) => $q->where('tahun_ajaran_id', $selectedYearId));

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $assignmentsQuery->where(function ($q) use ($search) {
                $q->where('mapel', 'like', "%{$search}%")
                    ->orWhereHas('guru', fn ($gq) => $gq->where('nama', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"))
                    ->orWhereHas('kelas', fn ($kq) => $kq->where('nama_kelas', 'like', "%{$search}%"));
            });
        }

        $assignments = $assignmentsQuery
            ->orderByDesc('is_active')
            ->orderBy('guru_id')
            ->orderBy('kelas_id')
            ->orderBy('mapel')
            ->get();

        return view('admin.assignments.index', compact(
            'assignments',
            'guruList',
            'kelasList',
            'activeYear',
            'tahunAjaranList',
            'selectedYearId'
        ));
    }

    public function store(Request $request)
    {
        $activeYear = TahunAjaran::getActive();
        if (! $activeYear) {
            return back()->with('error', 'Tahun ajaran aktif tidak ditemukan');
        }

        $validated = $request->validate([
            'guru_id' => ['required', 'integer', 'exists:gurus,id'],
            'kelas_id' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $activeYear->id),
            ],
            'mapel' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $normalizedMapel = trim((string) ($validated['mapel'] ?? ''));

        GuruMapelAssignment::updateOrCreate(
            [
                'guru_id' => (int) $validated['guru_id'],
                'kelas_id' => (int) $validated['kelas_id'],
                'tahun_ajaran_id' => $activeYear->id,
                'mapel' => $normalizedMapel,
            ],
            [
                'is_active' => $request->boolean('is_active', true),
            ]
        );

        return back()->with('success', 'Penugasan berhasil disimpan');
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

