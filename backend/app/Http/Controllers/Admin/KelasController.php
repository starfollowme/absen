<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KelasController extends Controller
{
    /**
     * Tampilkan daftar kelas
     */
    public function index(Request $request)
    {
        $currentAcademicYear = TahunAjaran::getActive();

        $query = Kelas::with([
            'murid',
            'waliKelasAssignments.guru',
            'activeWaliKelasAssignment' => function ($q) use ($currentAcademicYear) {
                $q->when($currentAcademicYear, fn ($sub) => $sub->where('tahun_ajaran_id', $currentAcademicYear->id))
                    ->with('guru');
            },
            'tahunAjaran',
        ]);

        // Search berdasarkan nama kelas
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhere('jurusan', 'like', "%{$search}%")
                    ->orWhere('tingkat', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan tingkat
        if ($request->filled('tingkat')) {
            $query->where('tingkat', $request->tingkat);
        }

        // Filter berdasarkan jurusan
        if ($request->filled('jurusan')) {
            $query->where('jurusan', $request->jurusan);
        }

        // Filter berdasarkan tahun ajaran
        if ($currentAcademicYear) {
            $query->where('tahun_ajaran_id', $currentAcademicYear->id);
        }

        $tanpaWaliCount = (clone $query)
            ->whereDoesntHave('activeWaliKelasAssignment', function ($q) use ($currentAcademicYear) {
                $q->when($currentAcademicYear, fn ($sub) => $sub->where('tahun_ajaran_id', $currentAcademicYear->id));
            })
            ->count();

        $kelas = $query->orderBy('nama_kelas')->paginate(10);

        // Preserve query parameters for pagination
        $kelas->appends($request->query());

        // Get available tingkat and jurusan for filter dropdowns
        $tingkatList = Kelas::query()
            ->when($currentAcademicYear, fn ($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
            ->distinct()->pluck('tingkat')->filter()->sort();

        $jurusanList = Kelas::query()
            ->when($currentAcademicYear, fn ($q) => $q->where('tahun_ajaran_id', $currentAcademicYear->id))
            ->whereNotNull('jurusan')
            ->where('jurusan', '!=', '')
            ->distinct()
            ->pluck('jurusan')
            ->filter()
            ->sort()
            ->values();

        return view('admin.kelas.index', compact('kelas', 'tingkatList', 'jurusanList', 'tanpaWaliCount'));
    }

    /**
     * Tampilkan detail kelas dengan daftar murid
     */
    public function show(Kelas $kelas)
    {
        // Load students in this class with pagination
        $murid = Murid::where('kelas_id', $kelas->id)
            ->orderBy('nama')
            ->paginate(15);
            
        // Load wali kelas information using the new assignment system
        $kelas->load(['waliKelasAssignments.guru', 'tahunAjaran']);
        
        // Get statistics
        $totalMurid = $kelas->murid()->count();
        
        return view('admin.kelas.show', compact('kelas', 'murid', 'totalMurid'));
    }

    /**
     * Form tambah kelas
     */
    public function create()
    {
        // Ambil daftar guru (semua guru bisa jadi wali kelas)
        $availableTeachers = Guru::orderBy('nama')->get();
        
        // Get active academic year
        $currentAcademicYear = TahunAjaran::getActive();
        
        return view('admin.kelas.create', compact('availableTeachers', 'currentAcademicYear'));
    }

    /**
     * Simpan kelas baru
     */
    public function store(Request $request)
    {
        $currentAcademicYear = TahunAjaran::getActive();
        $tahunAjaranId = $currentAcademicYear?->id;

        $validated = $request->validate([
            'nama_kelas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kelas', 'nama_kelas')->where(
                    fn ($q) => $tahunAjaranId
                        ? $q->where('tahun_ajaran_id', $tahunAjaranId)
                        : $q->whereNull('tahun_ajaran_id')
                ),
            ],
            'jurusan' => ['nullable', 'string', 'max:50'],
            'tingkat' => ['required', 'in:10,11,12'],
            'wali_kelas_id' => ['nullable', 'integer', Rule::exists('gurus', 'id')],
        ]);

        // Add tahun_ajaran_id to the validated data
        $validated['tahun_ajaran_id'] = $tahunAjaranId;
        $validated['is_hibernated'] = false;

        // Jangan simpan wali_kelas_id di tabel kelas (legacy FK ke users)
        $waliId = $validated['wali_kelas_id'] ?? null;
        unset($validated['wali_kelas_id']);

        $kelas = Kelas::create($validated);

        $warning = null;
        if (! empty($waliId)) {
            if (! $currentAcademicYear) {
                $warning = 'Kelas berhasil dibuat, namun wali kelas tidak dapat ditugaskan karena tidak ada tahun ajaran aktif.';
            } else {
                try {
                    WaliKelasAssignment::create([
                        'guru_id' => (int) $waliId,
                        'kelas_id' => $kelas->id,
                        'tahun_ajaran_id' => $currentAcademicYear->id,
                        'is_active' => true,
                        'is_hibernated' => false,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Failed to create wali kelas assignment: '.$e->getMessage());
                    $warning = 'Kelas berhasil dibuat, namun wali kelas gagal ditugaskan: '.$e->getMessage();
                }
            }
        }

        $redirect = redirect()->route('admin.kelas.index')->with('success', 'Kelas berhasil dibuat');
        if ($warning) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    /**
     * Form edit kelas
     */
    public function edit(Kelas $kelas)
    {
        // Ambil daftar guru (semua guru bisa jadi wali kelas)
        $availableTeachers = Guru::orderBy('nama')->get();

        // Get current wali kelas assignment
        $currentWaliKelas = $kelas->getCurrentWaliKelas();

        return view('admin.kelas.edit', compact('kelas', 'availableTeachers', 'currentWaliKelas'));
    }

    /**
     * Update kelas
     */
    public function update(Request $request, Kelas $kelas)
    {
        $targetYearId = $kelas->tahun_ajaran_id ?? TahunAjaran::getActive()?->id;

        $validated = $request->validate([
            'nama_kelas' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kelas', 'nama_kelas')
                    ->where(
                        fn ($q) => $kelas->tahun_ajaran_id
                            ? $q->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)
                            : $q->whereNull('tahun_ajaran_id')
                    )
                    ->ignore($kelas->id),
            ],
            'jurusan' => ['nullable', 'string', 'max:50'],
            'tingkat' => ['required', 'in:10,11,12'],
            'wali_kelas_id' => ['nullable', 'integer', Rule::exists('gurus', 'id')],
        ]);

        // Jangan set kolom wali_kelas_id pada tabel kelas (legacy)
        $waliId = $validated['wali_kelas_id'] ?? null;
        unset($validated['wali_kelas_id']);

        $kelas->update($validated);

        $warning = null;

        // Handle wali kelas assignment
        if ($targetYearId) {
            $activeAssignments = WaliKelasAssignment::where('kelas_id', $kelas->id)
                ->where('tahun_ajaran_id', $targetYearId)
                ->active()
                ->get();

            if (! empty($waliId)) {
                $alreadyActive = $activeAssignments->firstWhere('guru_id', (int) $waliId);
                if ($alreadyActive) {
                    WaliKelasAssignment::where('kelas_id', $kelas->id)
                        ->where('tahun_ajaran_id', $targetYearId)
                        ->where('guru_id', '!=', (int) $waliId)
                        ->active()
                        ->delete();
                } else {
                    try {
                        DB::transaction(function () use ($kelas, $targetYearId, $waliId) {
                            $existingForTarget = WaliKelasAssignment::where('guru_id', (int) $waliId)
                                ->where('kelas_id', $kelas->id)
                                ->where('tahun_ajaran_id', $targetYearId)
                                ->first();

                            if ($existingForTarget) {
                                $existingForTarget->reactivate('Diaktifkan melalui edit kelas');
                            } else {
                                WaliKelasAssignment::create([
                                    'guru_id' => (int) $waliId,
                                    'kelas_id' => $kelas->id,
                                    'tahun_ajaran_id' => $targetYearId,
                                    'is_active' => true,
                                    'is_hibernated' => false,
                                ]);
                            }

                            WaliKelasAssignment::where('kelas_id', $kelas->id)
                                ->where('tahun_ajaran_id', $targetYearId)
                                ->where('guru_id', '!=', (int) $waliId)
                                ->active()
                                ->delete();
                        });
                    } catch (\Throwable $e) {
                        Log::warning('Failed to update wali kelas assignment: '.$e->getMessage());
                        $warning = 'Kelas berhasil diperbarui, namun wali kelas gagal ditugaskan: '.$e->getMessage();
                    }
                }
            } else {
                WaliKelasAssignment::where('kelas_id', $kelas->id)
                    ->where('tahun_ajaran_id', $targetYearId)
                    ->active()
                    ->delete();
            }
        } elseif (! empty($waliId)) {
            $warning = 'Kelas berhasil diperbarui, namun wali kelas tidak dapat ditugaskan karena tidak ada tahun ajaran aktif.';
        }

        $redirect = redirect()->route('admin.kelas.index')->with('success', 'Kelas berhasil diperbarui');
        if ($warning) {
            $redirect->with('warning', $warning);
        }

        return $redirect;
    }

    /**
     * Hapus kelas
     */
    public function destroy(Kelas $kelas)
    {
        // Check if there are students in this class
        if ($kelas->murid()->count() > 0) {
            return back()->with('error', 'Tidak dapat menghapus kelas yang masih memiliki murid.');
        }

        DB::transaction(function () use ($kelas) {
            $kelas->waliKelasAssignments()->delete();
            $kelas->guruMapelAssignments()->delete();
            $kelas->delete();
        });

        return redirect()->route('admin.kelas.index')->with('success', 'Kelas berhasil dihapus');
    }

    /**
     * Get students in specific class (AJAX)
     */
    public function getStudents(Request $request, Kelas $kelas)
    {
        $query = $kelas->murid();
        
        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nis', 'like', "%{$search}%");
            });
        }
        
        $students = $query->orderBy('nama')->paginate(15);
        
        return response()->json([
            'success' => true,
            'data' => $students->items(),
            'pagination' => [
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'per_page' => $students->perPage(),
                'total' => $students->total()
            ]
        ]);
    }
    
    /**
     * Export kelas to Excel
     */
    public function export(Request $request)
    {
        $currentAcademicYear = TahunAjaran::getActive();

        $query = Kelas::with([
            'murid',
            'activeWaliKelasAssignment' => function ($q) use ($currentAcademicYear) {
                $q->when($currentAcademicYear, fn ($sub) => $sub->where('tahun_ajaran_id', $currentAcademicYear->id))
                    ->with('guru');
            },
            'tahunAjaran',
        ]);

        // Apply same filters as index
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhere('jurusan', 'like', "%{$search}%")
                    ->orWhere('tingkat', 'like', "%{$search}%");
            });
        }

        if ($request->filled('tingkat')) {
            $query->where('tingkat', $request->tingkat);
        }

        if ($request->filled('jurusan')) {
            $query->where('jurusan', $request->jurusan);
        }

        // Filter by active academic year
        if ($currentAcademicYear) {
            $query->where('tahun_ajaran_id', $currentAcademicYear->id);
        }

        $kelas = $query->orderBy('nama_kelas')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Set headers
        $headers = ['No', 'Nama Kelas', 'Tingkat', 'Jurusan', 'Wali Kelas', 'Jumlah Murid', 'Tahun Ajaran'];
        $sheet->fromArray($headers, null, 'A1');

        // Add data
        $row = 2;
        foreach ($kelas as $index => $k) {
            $currentWaliKelas = $k->activeWaliKelasAssignment->first()?->guru;
            
            $sheet->setCellValue('A' . $row, $index + 1);
            $sheet->setCellValue('B' . $row, $k->nama_kelas);
            $sheet->setCellValue('C' . $row, $k->tingkat ?? '-');
            $sheet->setCellValue('D' . $row, $k->jurusan ?? '-');
            $sheet->setCellValue('E' . $row, $currentWaliKelas ? ($currentWaliKelas->nama ?? $currentWaliKelas->name) : 'Belum ditentukan');
            $sheet->setCellValue('F' . $row, $k->murid->count());
            $sheet->setCellValue('G' . $row, $k->tahunAjaran ? $k->tahunAjaran->nama_tahun : '-');
            $row++;
        }
        
        // Style the headers
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);
        $sheet->getStyle('A1:G1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Auto-size columns
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $writer = new Xlsx($spreadsheet);
        
        $filename = 'data_kelas_' . date('Y-m-d_H-i-s') . '.xlsx';
        $tempFile = storage_path('app/temp/' . $filename);
        
        // Create temp directory if it doesn't exist
        if (!file_exists(storage_path('app/temp/'))) {
            mkdir(storage_path('app/temp/'), 0755, true);
        }
        
        $writer->save($tempFile);
        
        return response()->download($tempFile, $filename)->deleteFileAfterSend(true);
    }
}
