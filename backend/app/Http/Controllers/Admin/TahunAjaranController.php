<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use App\Services\HibernationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Exception;

class TahunAjaranController extends Controller
{
    protected $hibernationService;

    public function __construct(HibernationService $hibernationService)
    {
        $this->hibernationService = $hibernationService;
    }

    /**
     * Format rollover warning strings into a concise flash message for admin alerts.
     *
     * @param  array<int, string>  $warnings
     */
    private function formatRolloverWarnings(array $warnings): string
    {
        $uniqueWarnings = array_values(array_unique(array_filter($warnings)));
        $count = count($warnings);

        return "Perhatian ({$count} siswa tetap dihibernasi): " . implode(' | ', $uniqueWarnings);
    }

    /**
     * Menampilkan daftar tahun ajaran.
     */
    public function index(Request $request)
    {
        $query = TahunAjaran::orderBy('tahun_mulai', 'desc');

        // Filter berdasarkan status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $tahunAjaranList = $query->paginate(10);
        $activeTahunAjaran = TahunAjaran::getActive();

        return view('admin.tahun-ajaran.index', compact('tahunAjaranList', 'activeTahunAjaran'));
    }

    /**
     * Menampilkan form untuk membuat tahun ajaran baru.
     */
    public function create()
    {
        return view('admin.tahun-ajaran.create');
    }

    /**
     * Menyimpan tahun ajaran baru.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tahun_mulai' => 'required|integer|min:2000|max:2100',
            'tahun_selesai' => 'required|integer|min:2000|max:2100|gt:tahun_mulai',
            'deskripsi' => 'nullable|string|max:500',
            'auto_activate' => 'boolean',
            'migrate_classes' => 'boolean',
            'migrate_students' => 'boolean',
        ], [
            'tahun_mulai.required' => 'Tahun mulai harus diisi.',
            'tahun_selesai.required' => 'Tahun selesai harus diisi.',
            'tahun_selesai.gt' => 'Tahun selesai harus lebih besar dari tahun mulai.'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                           ->withErrors($validator)
                           ->withInput();
        }

        try {
            DB::beginTransaction();

            $tahunAjaran = new TahunAjaran();
            $tahunAjaran->tahun_mulai = $request->tahun_mulai;
            $tahunAjaran->tahun_selesai = $request->tahun_selesai;
            $tahunAjaran->deskripsi = $request->deskripsi;
            $tahunAjaran->is_active = $request->boolean('auto_activate');

            // Generate nama tahun otomatis
            $tahunAjaran->generateNamaTahun();

            // Cek duplikasi
            $existing = TahunAjaran::where('nama_tahun', $tahunAjaran->nama_tahun)->first();
            if ($existing) {
                throw new Exception('Tahun ajaran ' . $tahunAjaran->nama_tahun . ' sudah ada.');
            }

            $tahunAjaran->save();

            $activationResult = null;
            // Jika auto activate, migrasi data dari tahun sebelumnya
            if ($request->boolean('auto_activate')) {
                $migrationOptions = [
                    'migrate_classes' => $request->boolean('migrate_classes'),
                    'migrate_students' => $request->boolean('migrate_students')
                ];

                $activationResult = $this->hibernationService->reactivateForNewAcademicYear($tahunAjaran->id, $migrationOptions);
            }

            DB::commit();

            $redirect = redirect()->route('admin.tahun-ajaran.index')
                                  ->with('success', 'Tahun ajaran berhasil dibuat.');

            if (! empty($activationResult['data']['warnings'])) {
                $redirect->with('warning', $this->formatRolloverWarnings($activationResult['data']['warnings']));
            }

            return $redirect;

        } catch (Exception $e) {
            DB::rollback();

            Log::error('Gagal membuat tahun ajaran', [
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return redirect()->back()
                           ->with('error', 'Gagal membuat tahun ajaran: ' . $e->getMessage())
                           ->withInput();
        }
    }

    /**
     * Menampilkan detail tahun ajaran.
     */
    public function show($id)
    {
        $tahunAjaran = TahunAjaran::with([
            'kelas.waliKelas.user', // Memuat relasi user dari waliKelas
            'murid.kelas',
            'waliKelasAssignments.user',
            'waliKelasAssignments.kelas'
        ])->findOrFail($id);

        $statistics = [
            'total_kelas' => $tahunAjaran->kelas()->count(),
            'total_kelas_aktif' => $tahunAjaran->kelas()->where('is_hibernated', false)->count(),
            'total_murid' => $tahunAjaran->murid()->count(),
            'total_murid_aktif' => $tahunAjaran->murid()->where('is_hibernated', false)->count(),
            'total_guru' => $tahunAjaran->waliKelasAssignments()->distinct('guru_id')->count('guru_id'),
            'total_guru_aktif' => $tahunAjaran->waliKelasAssignments()->where('is_active', true)->distinct('guru_id')->count('guru_id'),
            'total_absensi' => $tahunAjaran->absensi()->count()
        ];

        return view('admin.tahun-ajaran.show', compact('tahunAjaran', 'statistics'));
    }

    /**
     * Menampilkan form untuk mengedit tahun ajaran.
     */
    public function edit($id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);
        return view('admin.tahun-ajaran.edit', compact('tahunAjaran'));
    }

    /**
     * Memperbarui tahun ajaran.
     */
    public function update(Request $request, $id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'tahun_mulai' => 'required|integer|min:2000|max:2100',
            'tahun_selesai' => 'required|integer|min:2000|max:2100|gt:tahun_mulai',
            'deskripsi' => 'nullable|string|max:500'
        ], [
            'tahun_mulai.required' => 'Tahun mulai harus diisi.',
            'tahun_selesai.required' => 'Tahun selesai harus diisi.',
            'tahun_selesai.gt' => 'Tahun selesai harus lebih besar dari tahun mulai.'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                           ->withErrors($validator)
                           ->withInput();
        }

        try {
            DB::beginTransaction();

            // Jika tahun ajaran aktif, hanya izinkan update deskripsi
            if ($tahunAjaran->is_active) {
                $tahunAjaran->deskripsi = $request->deskripsi;
            } else {
                // Update semua field jika tidak aktif
                $tahunAjaran->tahun_mulai = $request->tahun_mulai;
                $tahunAjaran->tahun_selesai = $request->tahun_selesai;
                $tahunAjaran->deskripsi = $request->deskripsi;

                // Generate nama tahun otomatis
                $tahunAjaran->generateNamaTahun();

                // Cek duplikasi dengan tahun ajaran lain
                $existing = TahunAjaran::where('nama_tahun', $tahunAjaran->nama_tahun)
                                      ->where('id', '!=', $tahunAjaran->id)
                                      ->first();
                if ($existing) {
                    throw new Exception('Tahun ajaran ' . $tahunAjaran->nama_tahun . ' sudah ada.');
                }
            }

            $tahunAjaran->save();

            DB::commit();

            return redirect()->route('admin.tahun-ajaran.index')
                           ->with('success', 'Tahun ajaran berhasil diperbarui.');

        } catch (Exception $e) {
            DB::rollback();

            Log::error('Gagal memperbarui tahun ajaran', [
                'tahun_ajaran_id' => $id,
                'error' => $e->getMessage(),
                'request_data' => $request->all()
            ]);

            return redirect()->back()
                           ->with('error', 'Gagal memperbarui tahun ajaran: ' . $e->getMessage())
                           ->withInput();
        }
    }

    /**
     * Mengaktifkan tahun ajaran.
     */
    public function activate(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $tahunAjaran = TahunAjaran::findOrFail($id);

            // Hibernasi tahun ajaran yang sedang aktif (jika ada)
            $currentActive = TahunAjaran::getActive();
            if ($currentActive && $currentActive->id !== $tahunAjaran->id) {
                $this->hibernationService->hibernateAcademicYear($currentActive->id);
            }

            // Aktifkan tahun ajaran baru dengan opsi migrasi
            // Opsi ini biasanya dikirim dari form konfirmasi aktivasi
            $migrationOptions = [
                'migrate_classes' => $request->boolean('migrate_classes', true), // Default true jika tidak ada input
                'migrate_students' => $request->boolean('migrate_students', true) // Default true
            ];

            $result = $this->hibernationService->reactivateForNewAcademicYear($tahunAjaran->id, $migrationOptions);

            DB::commit();

            $redirect = redirect()->back()
                                  ->with('success', $result['message']);

            if (! empty($result['data']['warnings'])) {
                $redirect->with('warning', $this->formatRolloverWarnings($result['data']['warnings']));
            }

            return $redirect;

        } catch (Exception $e) {
            DB::rollback();

            Log::error('Gagal mengaktifkan tahun ajaran', [
                'tahun_ajaran_id' => $id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()
                           ->with('error', 'Gagal mengaktifkan tahun ajaran: ' . $e->getMessage());
        }
    }

    /**
     * Menghibernasi tahun ajaran.
     */
    public function hibernate($id)
    {
        try {
            DB::beginTransaction();
            $result = $this->hibernationService->hibernateAcademicYear($id);
            DB::commit();

            return redirect()->back()
                           ->with('success', $result['message']);
        } catch (Exception $e) {
            DB::rollback();
            Log::error('Gagal menghibernasi tahun ajaran', [
                'tahun_ajaran_id' => $id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()
                           ->with('error', 'Gagal menghibernasi tahun ajaran: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan form untuk migrasi data guru.
     */
    public function migrateTeachers($id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);
        $previousYear = TahunAjaran::where('tahun_mulai', '<', $tahunAjaran->tahun_mulai)
                                  ->orderBy('tahun_mulai', 'desc')
                                  ->first();

        if (!$previousYear) {
            return redirect()->back()
                           ->with('warning', 'Tidak ada tahun ajaran sebelumnya untuk migrasi.');
        }

        // Ambil semua assignment dari tahun sebelumnya
        $previousAssignments = WaliKelasAssignment::where('tahun_ajaran_id', $previousYear->id)
                                                  ->with(['user', 'kelas'])
                                                  ->get()
                                                  ->groupBy('guru_id'); // Grupkan berdasarkan guru_id

        return view('admin.tahun-ajaran.migrate-teachers', compact(
            'tahunAjaran',
            'previousYear',
            'previousAssignments'
        ));
    }

    /**
     * Memproses migrasi data guru.
     */
    public function processMigrateTeachers(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'teacher_assignments' => 'required|array',
            'teacher_assignments.*.guru_id' => 'required|exists:gurus,id',
            'teacher_assignments.*.class_ids' => 'required|array|min:1',
            'teacher_assignments.*.class_ids.*' => 'required|exists:kelas,id'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                           ->withErrors($validator)
                           ->withInput();
        }

        try {
            DB::beginTransaction();

            $tahunAjaran = TahunAjaran::findOrFail($id);
            $successCount = 0;
            $errorCount = 0;

            foreach ($request->teacher_assignments as $assignment) {
                try {
                    $guruId = $assignment['guru_id'];
                    $classIds = $assignment['class_ids'];

                    // Buat assignment baru untuk setiap kelas yang dipilih
                    foreach ($classIds as $kelasId) {
                        WaliKelasAssignment::updateOrCreate(
                            [
                                'guru_id' => $guruId,
                                'kelas_id' => $kelasId,
                                'tahun_ajaran_id' => $tahunAjaran->id,
                            ],
                            [
                                'is_active' => true,
                                'is_hibernated' => false,
                                'notes' => 'Dimigrasikan secara manual pada ' . now()
                            ]
                        );
                    }
                    $successCount++;

                } catch (Exception $e) {
                    $errorCount++;
                    Log::warning('Gagal memigrasikan assignment guru', [
                        'guru_id' => $assignment['guru_id'] ?? null,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            DB::commit();

            $message = "Migrasi selesai: {$successCount} guru berhasil diproses.";
            if ($errorCount > 0) {
                $message .= " {$errorCount} guru gagal diproses.";
            }

            return redirect()->route('admin.tahun-ajaran.show', $id)
                           ->with('success', $message);

        } catch (Exception $e) {
            DB::rollback();

            Log::error('Gagal memproses migrasi guru', [
                'tahun_ajaran_id' => $id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()
                           ->with('error', 'Terjadi kesalahan saat migrasi: ' . $e->getMessage())
                           ->withInput();
        }
    }

    /**
     * Menghasilkan laporan migrasi.
     */
    public function migrationReport($id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);
        $previousYear = TahunAjaran::where('tahun_mulai', '<', $tahunAjaran->tahun_mulai)
                                  ->orderBy('tahun_mulai', 'desc')
                                  ->first();

        if (!$previousYear) {
            return redirect()->back()
                           ->with('warning', 'Tidak ada tahun ajaran sebelumnya untuk membuat laporan.');
        }

        $report = $this->hibernationService->generateMigrationReport($previousYear->id, $tahunAjaran->id);

        return view('admin.tahun-ajaran.migration-report', compact(
            'tahunAjaran',
            'previousYear',
            'report'
        ));
    }

    /**
     * Mengatur tahun ajaran aktif untuk sesi pengguna.
     */
    public function setActive(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tahun_ajaran_id' => 'required|exists:tahun_ajarans,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Tahun ajaran tidak valid.'], 400);
        }

        $tahunAjaranId = $request->input('tahun_ajaran_id');
        $tahunAjaran = TahunAjaran::find($tahunAjaranId);

        session(['active_tahun_ajaran_id' => $tahunAjaran->id]);

        return response()->json([
            'success' => true,
            'message' => 'Tahun ajaran berhasil diubah ke ' . $tahunAjaran->nama_tahun,
            'data' => [
                'id' => $tahunAjaran->id,
                'nama_tahun' => $tahunAjaran->nama_tahun
            ]
        ]);
    }

    /**
     * API: Mendapatkan semua tahun ajaran.
     */
    public function apiIndex()
    {
        $tahunAjaranList = TahunAjaran::orderBy('tahun_mulai', 'desc')->get();
        $activeTahunAjaran = TahunAjaran::getActive();

        return response()->json([
            'success' => true,
            'data' => [
                'tahun_ajaran_list' => $tahunAjaranList,
                'active_tahun_ajaran' => $activeTahunAjaran
            ]
        ]);
    }

    /**
     * Menghapus tahun ajaran (hanya jika tidak ada data terkait).
     */
    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $tahunAjaran = TahunAjaran::findOrFail($id);

            // Periksa apakah ini adalah tahun ajaran yang sedang aktif
            if ($tahunAjaran->is_active) {
                return redirect()->back()
                               ->with('error', 'Tidak dapat menghapus tahun ajaran yang sedang aktif.');
            }

            // Periksa apakah ada data terkait
            $hasData = $tahunAjaran->kelas()->exists() ||
                      $tahunAjaran->murid()->exists() ||
                      $tahunAjaran->absensi()->exists() ||
                      $tahunAjaran->waliKelasAssignments()->exists();

            if ($hasData) {
                return redirect()->back()
                               ->with('error', 'Tidak dapat menghapus tahun ajaran karena memiliki data terkait (kelas, murid, absensi, dll).');
            }

            $tahunAjaran->delete();

            DB::commit();

            return redirect()->route('admin.tahun-ajaran.index')
                           ->with('success', 'Tahun ajaran berhasil dihapus.');

        } catch (Exception $e) {
            DB::rollback();

            Log::error('Gagal menghapus tahun ajaran', [
                'tahun_ajaran_id' => $id,
                'error' => $e->getMessage()
            ]);

            return redirect()->back()
                           ->with('error', 'Gagal menghapus tahun ajaran: ' . $e->getMessage());
        }
    }
}
