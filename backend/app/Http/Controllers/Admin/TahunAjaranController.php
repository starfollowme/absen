<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use App\Services\HibernationService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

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
        $query = TahunAjaran::withCount([
            'kelas',
            'murid',
            'absensi',
            'waliKelasAssignments',
            'guruMapelAssignments',
        ])->orderBy('tahun_mulai', 'desc');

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

        $rolloverPreviews = [];
        foreach ($tahunAjaranList as $tahunAjaran) {
            if ($tahunAjaran->canActivate($activeTahunAjaran)) {
                $rolloverPreviews[$tahunAjaran->id] = $this->hibernationService->previewRollover($tahunAjaran->id);
            }
        }

        return view('admin.tahun-ajaran.index', compact(
            'tahunAjaranList',
            'activeTahunAjaran',
            'rolloverPreviews'
        ));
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

            $autoActivate = $request->boolean('auto_activate');
            $currentActive = $autoActivate ? TahunAjaran::getActive() : null;

            if ($currentActive && (int) $request->tahun_mulai < (int) $currentActive->tahun_mulai) {
                DB::rollBack();

                return redirect()->back()
                    ->with('error', "Tidak dapat mengaktifkan tahun ajaran lampau ({$request->tahun_mulai}/{$request->tahun_selesai}) saat tahun ajaran aktif adalah {$currentActive->nama_tahun}.")
                    ->withInput();
            }

            $tahunAjaran = new TahunAjaran();
            $tahunAjaran->tahun_mulai = $request->tahun_mulai;
            $tahunAjaran->tahun_selesai = $request->tahun_selesai;
            $tahunAjaran->deskripsi = $request->deskripsi;
            $tahunAjaran->is_active = false;

            // Generate nama tahun otomatis
            $tahunAjaran->generateNamaTahun();

            // Cek duplikasi
            $existing = TahunAjaran::where('nama_tahun', $tahunAjaran->nama_tahun)->first();
            if ($existing) {
                throw new Exception('Tahun ajaran ' . $tahunAjaran->nama_tahun . ' sudah ada.');
            }

            $tahunAjaran->save();

            $activationResult = null;
            // Jika auto activate, hibernasi tahun aktif sekarang lalu migrasi data dari tahun sebelumnya
            if ($autoActivate) {
                if ($currentActive) {
                    $this->hibernationService->hibernateAcademicYear($currentActive->id);
                }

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
            'kelas.activeWaliKelasAssignment.guru',
            'murid.kelas',
            'waliKelasAssignments.guru',
            'waliKelasAssignments.kelas',
        ])->findOrFail($id);

        $previousYear = TahunAjaran::where('tahun_mulai', '<', $tahunAjaran->tahun_mulai)
            ->orderBy('tahun_mulai', 'desc')
            ->first();

        $activeTahunAjaran = TahunAjaran::getActive();
        $rolloverPreview = $tahunAjaran->canActivate($activeTahunAjaran)
            ? $this->hibernationService->previewRollover($tahunAjaran->id)
            : null;

        $statistics = [
            'total_kelas' => $tahunAjaran->kelas()->count(),
            'total_kelas_aktif' => $tahunAjaran->kelas()->where('is_hibernated', false)->count(),
            'total_murid' => $tahunAjaran->murid()->count(),
            'total_murid_aktif' => $tahunAjaran->murid()->active()->count(),
            'total_guru' => $tahunAjaran->waliKelasAssignments()->distinct('guru_id')->count('guru_id'),
            'total_guru_aktif' => $tahunAjaran->waliKelasAssignments()->active()->distinct('guru_id')->count('guru_id'),
            'total_absensi' => $tahunAjaran->absensi()->count(),
        ];

        return view('admin.tahun-ajaran.show', compact(
            'tahunAjaran',
            'statistics',
            'previousYear',
            'activeTahunAjaran',
            'rolloverPreview'
        ));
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
            $currentActive = TahunAjaran::getActive();

            if ($tahunAjaran->is_active) {
                DB::rollBack();

                return redirect()->back()
                    ->with('info', "Tahun ajaran {$tahunAjaran->nama_tahun} sudah berstatus aktif.");
            }

            if (! $tahunAjaran->canActivate($currentActive)) {
                DB::rollBack();

                return redirect()->back()
                    ->with('error', "Tahun ajaran arsip ({$tahunAjaran->nama_tahun}) tidak dapat diaktifkan kembali. Aktivasi hanya diperbolehkan untuk periode berikutnya atau pemulihan periode berjalan.");
            }

            // Hibernasi tahun ajaran yang sedang aktif (jika ada)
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
     * Menghibernasi tahun ajaran dengan konfirmasi eksplisit penutupan periode.
     */
    public function hibernate(Request $request, $id)
    {
        if (! $request->boolean('confirm_freeze')) {
            return redirect()->back()
                           ->with('error', 'Konfirmasi penutupan periode diperlukan sebelum menghibernasi tahun ajaran aktif.');
        }

        try {
            DB::beginTransaction();
            $tahunAjaran = TahunAjaran::findOrFail($id);

            if (! $tahunAjaran->is_active) {
                DB::rollBack();

                return redirect()->back()
                               ->with('warning', "Tahun ajaran {$tahunAjaran->nama_tahun} tidak sedang aktif sehingga tidak perlu dihibernasi.");
            }

            $result = $this->hibernationService->hibernateAcademicYear($tahunAjaran->id);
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
     * Petakan setiap kelas_id tahun sebelumnya ke kelas padanan di tahun ajaran target.
     *
     * @return array<int, int>
     */
    private function buildSuggestedClassMap($previousAssignments, $targetClasses): array
    {
        $suggestedClassMap = [];

        foreach ($previousAssignments->flatten() as $assignment) {
            $oldKelas = $assignment->kelas;
            if (! $oldKelas || isset($suggestedClassMap[$oldKelas->id])) {
                continue;
            }

            $oldTingkat = (string) $oldKelas->tingkat;
            $oldJurusan = trim((string) ($oldKelas->jurusan ?? ''));
            $oldNama = trim((string) $oldKelas->nama_kelas);

            $matched = $targetClasses->first(function (Kelas $target) use ($oldTingkat, $oldJurusan, $oldNama): bool {
                return (string) $target->tingkat === $oldTingkat
                    && trim((string) ($target->jurusan ?? '')) === $oldJurusan
                    && trim((string) $target->nama_kelas) === $oldNama;
            }) ?? $targetClasses->first(function (Kelas $target) use ($oldTingkat, $oldNama): bool {
                return (string) $target->tingkat === $oldTingkat
                    && trim((string) $target->nama_kelas) === $oldNama;
            });

            if ($matched) {
                $suggestedClassMap[$oldKelas->id] = $matched->id;
            }
        }

        return $suggestedClassMap;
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

        if (! $previousYear) {
            return redirect()->back()
                ->with('warning', 'Tidak ada tahun ajaran sebelumnya untuk migrasi.');
        }

        // Ambil semua assignment aktif dari tahun sebelumnya (meski sudah dihibernasi)
        $previousAssignments = WaliKelasAssignment::where('tahun_ajaran_id', $previousYear->id)
            ->where('is_active', true)
            ->with(['guru', 'kelas'])
            ->get()
            ->filter(fn (WaliKelasAssignment $assignment): bool => $assignment->guru !== null)
            ->groupBy('guru_id');

        $targetClasses = Kelas::where('tahun_ajaran_id', $tahunAjaran->id)
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $suggestedClassMap = $this->buildSuggestedClassMap($previousAssignments, $targetClasses);

        return view('admin.tahun-ajaran.migrate-teachers', compact(
            'tahunAjaran',
            'previousYear',
            'previousAssignments',
            'targetClasses',
            'suggestedClassMap'
        ));
    }

    /**
     * Memproses migrasi data guru.
     */
    public function processMigrateTeachers(Request $request, $id)
    {
        $tahunAjaran = TahunAjaran::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'teacher_assignments' => ['required', 'array', 'min:1'],
            'teacher_assignments.*.guru_id' => ['required', 'integer', 'exists:gurus,id'],
            'teacher_assignments.*.class_ids' => ['nullable', 'array'],
            'teacher_assignments.*.class_ids.*' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')->where('tahun_ajaran_id', $tahunAjaran->id),
            ],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $teacherAssignments = $validated['teacher_assignments'];

        $hasAnySelectedClass = collect($teacherAssignments)
            ->contains(fn (array $item): bool => ! empty($item['class_ids']));

        if (! $hasAnySelectedClass) {
            return redirect()->back()
                ->with('warning', 'Tidak ada kelas yang dipilih untuk dimigrasikan.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $guruMap = Guru::whereIn('id', collect($teacherAssignments)->pluck('guru_id')->unique())->get()->keyBy('id');
            $kelasIds = collect($teacherAssignments)->pluck('class_ids')->flatten()->filter()->unique();
            $kelasMap = Kelas::where('tahun_ajaran_id', $tahunAjaran->id)->whereIn('id', $kelasIds)->get()->keyBy('id');

            $processedTeachers = 0;
            $migratedAssignments = 0;
            $alreadyActiveAssignments = 0;
            $skippedMessages = [];

            foreach ($teacherAssignments as $assignment) {
                $guruId = (int) $assignment['guru_id'];
                $classIds = array_values(array_unique(array_map('intval', $assignment['class_ids'] ?? [])));

                if ($classIds === []) {
                    continue;
                }

                $guru = $guruMap->get($guruId);
                $guruLabel = $guru ? $guru->nama : "Guru #{$guruId}";
                $teacherMigrated = false;

                foreach ($classIds as $kelasId) {
                    $kelas = $kelasMap->get($kelasId);
                    $kelasLabel = $kelas ? $kelas->nama_kelas : "Kelas #{$kelasId}";

                    $existingAssignment = WaliKelasAssignment::where('guru_id', $guruId)
                        ->where('kelas_id', $kelasId)
                        ->where('tahun_ajaran_id', $tahunAjaran->id)
                        ->first();

                    if ($existingAssignment && $existingAssignment->is_active && ! $existingAssignment->is_hibernated) {
                        $alreadyActiveAssignments++;
                        continue;
                    }

                    $otherActiveAssignment = WaliKelasAssignment::with('guru')
                        ->where('kelas_id', $kelasId)
                        ->where('tahun_ajaran_id', $tahunAjaran->id)
                        ->where('is_active', true)
                        ->where('is_hibernated', false)
                        ->where('guru_id', '!=', $guruId)
                        ->first();

                    if ($otherActiveAssignment) {
                        $holderName = $otherActiveAssignment->guru?->nama ?? "Guru #{$otherActiveAssignment->guru_id}";
                        $skippedMessages[] = "Kelas {$kelasLabel} sudah diampu oleh {$holderName}.";
                        continue;
                    }

                    $activeClassCount = WaliKelasAssignment::getActiveClassCount($guruId, $tahunAjaran->id);
                    if ($activeClassCount >= WaliKelasAssignment::MAX_CLASSES_PER_TEACHER) {
                        $skippedMessages[] = "{$guruLabel} sudah mencapai batas maksimal ".WaliKelasAssignment::MAX_CLASSES_PER_TEACHER.' kelas.';
                        continue;
                    }

                    if ($existingAssignment) {
                        $existingAssignment->update([
                            'is_active' => true,
                            'is_hibernated' => false,
                            'activated_at' => now(),
                            'hibernated_at' => null,
                            'notes' => 'Dimigrasikan secara manual pada '.now(),
                        ]);
                    } else {
                        WaliKelasAssignment::create([
                            'guru_id' => $guruId,
                            'kelas_id' => $kelasId,
                            'tahun_ajaran_id' => $tahunAjaran->id,
                            'is_active' => true,
                            'is_hibernated' => false,
                            'notes' => 'Dimigrasikan secara manual pada '.now(),
                        ]);
                    }

                    $migratedAssignments++;
                    $teacherMigrated = true;
                }

                if ($teacherMigrated) {
                    $processedTeachers++;
                }
            }

            DB::commit();

            if ($migratedAssignments === 0 && $alreadyActiveAssignments === 0 && $skippedMessages !== []) {
                return redirect()->route('admin.tahun-ajaran.show', $tahunAjaran->id)
                    ->with('error', 'Migrasi gagal: '.implode(' | ', array_unique($skippedMessages)));
            }

            if ($migratedAssignments === 0 && $alreadyActiveAssignments > 0) {
                $redirect = redirect()->route('admin.tahun-ajaran.show', $tahunAjaran->id)
                    ->with('success', 'Penugasan wali kelas yang dipilih sudah aktif.');

                if ($skippedMessages !== []) {
                    $redirect->with('warning', 'Sebagian penugasan dilewati: '.implode(' | ', array_unique($skippedMessages)));
                }

                return $redirect;
            }

            $message = "Migrasi selesai: {$processedTeachers} guru ({$migratedAssignments} penugasan kelas) berhasil diproses.";
            $redirect = redirect()->route('admin.tahun-ajaran.show', $tahunAjaran->id)
                ->with('success', $message);

            if ($skippedMessages !== []) {
                $redirect->with('warning', 'Sebagian penugasan dilewati: '.implode(' | ', array_unique($skippedMessages)));
            }

            return $redirect;
        } catch (Exception $e) {
            DB::rollback();

            Log::error('Gagal memproses migrasi guru', [
                'tahun_ajaran_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat migrasi: '.$e->getMessage())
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
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id'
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
                DB::rollBack();

                return redirect()->back()
                               ->with('error', 'Tidak dapat menghapus tahun ajaran yang sedang aktif.');
            }

            // Periksa apakah ada data terkait
            if ($tahunAjaran->hasRelatedData()) {
                DB::rollBack();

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
