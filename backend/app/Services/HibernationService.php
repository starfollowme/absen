<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\GuruMapelAssignment;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

class HibernationService
{
    /**
     * Hibernasi data dari tahun ajaran yang berakhir.
     */
    public function hibernateAcademicYear($tahunAjaranId)
    {
        try {
            return DB::transaction(function () use ($tahunAjaranId) {
                $tahunAjaran = TahunAjaran::findOrFail($tahunAjaranId);

                Kelas::where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('is_hibernated', false)
                    ->update(['is_hibernated' => true]);

                $studentIds = Murid::where('tahun_ajaran_id', $tahunAjaranId)->pluck('id');
                if ($studentIds->isNotEmpty()) {
                    Murid::whereIn('id', $studentIds)
                        ->where('is_hibernated', false)
                        ->update(['is_hibernated' => true]);

                    // Revoke Sanctum tokens of hibernated students so stale Bearer tokens cannot stay active.
                    PersonalAccessToken::where('tokenable_type', Murid::class)
                        ->whereIn('tokenable_id', $studentIds)
                        ->delete();
                }

                WaliKelasAssignment::where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('is_hibernated', false)
                    ->update([
                        'is_hibernated' => true,
                        'hibernated_at' => now(),
                    ]);

                GuruMapelAssignment::where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                if ($tahunAjaran->is_active) {
                    $tahunAjaran->update(['is_active' => false]);
                }

                Log::info('Academic year hibernated successfully', [
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'nama_tahun' => $tahunAjaran->nama_tahun,
                ]);

                return [
                    'success' => true,
                    'message' => "Tahun ajaran {$tahunAjaran->nama_tahun} berhasil dihibernasi",
                    'data' => [
                        'tahun_ajaran' => $tahunAjaran->fresh(),
                        'hibernated_at' => now(),
                    ],
                ];
            });
        } catch (Throwable $e) {
            Log::error('Failed to hibernate academic year', [
                'tahun_ajaran_id' => $tahunAjaranId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Reaktivasi data untuk tahun ajaran baru.
     */
    public function reactivateForNewAcademicYear($newTahunAjaranId, array $options = [])
    {
        try {
            return DB::transaction(function () use ($newTahunAjaranId, $options) {
                $newTahunAjaran = TahunAjaran::findOrFail($newTahunAjaranId);
                $previousTahunAjaran = $this->getPreviousAcademicYear($newTahunAjaran);

                $results = [
                    'teachers_migrated' => 0,
                    'teachers_skipped' => 0,
                    'classes_reactivated' => 0,
                    'students_migrated' => 0,
                    'students_graduated' => 0,
                    'warnings' => [],
                ];

                if ($previousTahunAjaran) {
                    // Ensure the previous academic year is hibernated/deactivated first (idempotent).
                    $this->hibernateAcademicYear($previousTahunAjaran->id);

                    // Copy classes BEFORE migrating teachers and students so target classes exist in the new year.
                    if ($options['migrate_classes'] ?? false) {
                        $classResults = $this->migrateClasses($previousTahunAjaran->id, $newTahunAjaranId);
                        $results['classes_reactivated'] = $classResults['reactivated'];
                    }

                    $teacherResults = $this->migrateTeachers($previousTahunAjaran->id, $newTahunAjaranId, $options);
                    $results['teachers_migrated'] = $teacherResults['migrated'];
                    $results['teachers_skipped'] = $teacherResults['skipped'];

                    if ($options['migrate_students'] ?? false) {
                        $studentResults = $this->migrateStudents($previousTahunAjaran->id, $newTahunAjaranId);
                        $results['students_migrated'] = $studentResults['migrated'];
                        $results['students_graduated'] = $studentResults['graduated'];

                        if (! empty($studentResults['warnings'])) {
                            $results['warnings'] = array_merge($results['warnings'], $studentResults['warnings']);
                        }
                    }
                }

                $newTahunAjaran->activate();

                Log::info('Academic year reactivated successfully', [
                    'new_tahun_ajaran_id' => $newTahunAjaranId,
                    'results' => $results,
                ]);

                return [
                    'success' => true,
                    'message' => "Tahun ajaran {$newTahunAjaran->nama_tahun} berhasil diaktifkan",
                    'data' => $results,
                ];
            });
        } catch (Throwable $e) {
            Log::error('Failed to reactivate academic year', [
                'tahun_ajaran_id' => $newTahunAjaranId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Migrasi wali kelas dari tahun ajaran sebelumnya ke kelas padanan di tahun baru.
     * Tidak menyalin GuruMapelAssignment agar admin menyusun jadwal mapel baru per tahun ajaran.
     */
    public function migrateTeachers($previousYearId, $currentYearId, array $options = [])
    {
        $migratedCount = 0;
        $skippedCount = 0;

        $teacherFilter = isset($options['teacher_ids']) ? array_map('intval', (array) $options['teacher_ids']) : null;
        $classFilter = isset($options['class_ids']) ? array_map('intval', (array) $options['class_ids']) : null;

        // Query active assignments regardless of hibernation status because hibernateAcademicYear() may have already run.
        $teacherAssignments = WaliKelasAssignment::where('tahun_ajaran_id', $previousYearId)
            ->where('is_active', true)
            ->with(['guru', 'kelas', 'tahunAjaran'])
            ->get()
            ->groupBy('guru_id');

        foreach ($teacherAssignments as $guruId => $assignments) {
            if (empty($guruId)) {
                $skippedCount += $assignments->count();

                continue;
            }

            if ($teacherFilter !== null && ! in_array((int) $guruId, $teacherFilter, true)) {
                $skippedCount += $assignments->count();

                continue;
            }

            foreach ($assignments as $assignment) {
                if ($classFilter !== null && ! in_array((int) $assignment->kelas_id, $classFilter, true)) {
                    continue;
                }

                try {
                    $oldKelas = $assignment->kelas;
                    if (! $oldKelas || ! $assignment->guru) {
                        $skippedCount++;

                        continue;
                    }

                    $targetKelas = Kelas::where('tahun_ajaran_id', $currentYearId)
                        ->where('tingkat', (string) $oldKelas->tingkat)
                        ->where('nama_kelas', $oldKelas->nama_kelas)
                        ->when(
                            $oldKelas->jurusan !== null && $oldKelas->jurusan !== '',
                            fn ($q) => $q->where('jurusan', $oldKelas->jurusan),
                            fn ($q) => $q->where(function ($sub) {
                                $sub->whereNull('jurusan')->orWhere('jurusan', '');
                            })
                        )
                        ->first();

                    if (! $targetKelas) {
                        $skippedCount++;
                        Log::warning('Target class not found for teacher migration', [
                            'guru_id' => $guruId,
                            'old_kelas_id' => $oldKelas->id,
                            'nama_kelas' => $oldKelas->nama_kelas,
                            'current_year_id' => $currentYearId,
                        ]);

                        continue;
                    }

                    if (! $assignment->is_hibernated) {
                        $assignment->hibernate('Dihibernasi untuk migrasi ke tahun ajaran baru');
                    }

                    $existingAssignment = WaliKelasAssignment::where('guru_id', $guruId)
                        ->where('kelas_id', $targetKelas->id)
                        ->where('tahun_ajaran_id', $currentYearId)
                        ->first();

                    if (! $existingAssignment) {
                        $classHasActiveWali = WaliKelasAssignment::where('kelas_id', $targetKelas->id)
                            ->where('tahun_ajaran_id', $currentYearId)
                            ->where('is_active', true)
                            ->where('is_hibernated', false)
                            ->exists();

                        if ($classHasActiveWali) {
                            $skippedCount++;

                            continue;
                        }

                        WaliKelasAssignment::create([
                            'guru_id' => $guruId,
                            'kelas_id' => $targetKelas->id,
                            'tahun_ajaran_id' => $currentYearId,
                            'is_active' => true,
                            'is_hibernated' => false,
                            'notes' => 'Dimigrasikan dari tahun ajaran '.($assignment->tahunAjaran?->nama_tahun ?? $previousYearId),
                        ]);

                        $migratedCount++;
                    } elseif ($existingAssignment->is_hibernated) {
                        $existingAssignment->reactivate('Direaktivasi dari migrasi');
                        $migratedCount++;
                    }
                } catch (Exception $e) {
                    $skippedCount++;
                    Log::warning('Failed to migrate teacher assignment', [
                        'guru_id' => $guruId,
                        'assignment_id' => $assignment->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return [
            'migrated' => $migratedCount,
            'skipped' => $skippedCount,
        ];
    }

    /**
     * Salin struktur rombel tingkat 10, 11, dan 12 dari tahun ajaran sebelumnya.
     */
    public function migrateClasses($previousYearId, $currentYearId)
    {
        $reactivatedCount = 0;

        $previousClasses = Kelas::where('tahun_ajaran_id', $previousYearId)
            ->whereIn('tingkat', ['10', '11', '12'])
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        foreach ($previousClasses as $kelas) {
            // Composite unique constraint is (nama_kelas, tahun_ajaran_id).
            $existingKelas = Kelas::where('nama_kelas', $kelas->nama_kelas)
                ->where('tahun_ajaran_id', $currentYearId)
                ->first();

            if (! $existingKelas) {
                Kelas::create([
                    'nama_kelas' => $kelas->nama_kelas,
                    'jurusan' => $kelas->jurusan,
                    'tingkat' => (string) $kelas->tingkat,
                    'tahun_ajaran_id' => $currentYearId,
                    'is_hibernated' => false,
                ]);

                $reactivatedCount++;
            } elseif ($existingKelas->is_hibernated) {
                $existingKelas->update(['is_hibernated' => false]);
                $reactivatedCount++;
            }
        }

        return ['reactivated' => $reactivatedCount];
    }

    /**
     * Promosikan siswa aktif tingkat 10->11->12 dan luluskan siswa tingkat 12 in-place.
     */
    public function migrateStudents($previousYearId, $currentYearId)
    {
        $migratedCount = 0;
        $graduatedCount = 0;
        $warnings = [];
        $graduatedIds = [];

        // Include students with status = 'aktif' even if hibernateAcademicYear() already marked is_hibernated = true.
        $activeStudents = Murid::where('tahun_ajaran_id', $previousYearId)
            ->where('status', 'aktif')
            ->with('kelas')
            ->get();

        foreach ($activeStudents as $murid) {
            $oldKelas = $murid->kelas;
            if (! $oldKelas) {
                continue;
            }

            $oldTingkat = (int) $oldKelas->tingkat;

            if ($oldTingkat === 12) {
                $murid->update([
                    'status' => 'lulus',
                    'is_hibernated' => true,
                ]);
                $graduatedIds[] = $murid->id;
                $graduatedCount++;

                continue;
            }

            if ($oldTingkat === 10 || $oldTingkat === 11) {
                $targetTingkat = $oldTingkat + 1;
                $targetKelas = $this->findTargetClassForPromotion($oldKelas, (int) $currentYearId, $targetTingkat);

                if ($targetKelas) {
                    $murid->update([
                        'kelas_id' => $targetKelas->id,
                        'tahun_ajaran_id' => $currentYearId,
                        'is_hibernated' => false,
                        'status' => 'aktif',
                    ]);

                    $migratedCount++;
                } else {
                    $warning = "Kelas tujuan tingkat {$targetTingkat} untuk {$oldKelas->nama_kelas} tidak ditemukan di tahun ajaran target.";
                    $warnings[] = $warning;
                    Log::warning($warning, [
                        'murid_id' => $murid->id,
                        'old_kelas_id' => $oldKelas->id,
                        'target_year_id' => $currentYearId,
                    ]);
                }
            }
        }

        if ($graduatedIds !== []) {
            PersonalAccessToken::where('tokenable_type', Murid::class)
                ->whereIn('tokenable_id', $graduatedIds)
                ->delete();
        }

        return [
            'migrated' => $migratedCount,
            'graduated' => $graduatedCount,
            'warnings' => $warnings,
        ];
    }

    /**
     * Ekstrak nomor rombel di akhir nama kelas (mis. "10 PPLG 1" -> "1", "10 TJKT" -> null).
     */
    protected function extractRombelNumber(string $namaKelas): ?string
    {
        $trimmed = trim($namaKelas);
        if ($trimmed === '') {
            return null;
        }

        // Require a non-digit before trailing digits so leading grade levels (e.g. "10 TJKT") are ignored.
        if (preg_match('/[^\d](\d+)$/', $trimmed, $matches)) {
            $normalized = ltrim($matches[1], '0');

            return $normalized === '' ? '0' : $normalized;
        }

        return null;
    }

    /**
     * Hitung ringkasan dry-run dampak pergantian ke tahun ajaran target tanpa mengubah data.
     *
     * @return array<string, mixed>
     */
    public function previewRollover(int $targetYearId): array
    {
        $targetYear = TahunAjaran::findOrFail($targetYearId);
        $previousYear = $this->getPreviousAcademicYear($targetYear);

        $preview = [
            'has_previous_year' => false,
            'previous_year_id' => null,
            'previous_year_name' => null,
            'classes_to_copy' => 0,
            'wali_to_migrate' => 0,
            'guru_mapel_to_deactivate' => 0,
            'promote_10_to_11' => 0,
            'promote_11_to_12' => 0,
            'graduate_12' => 0,
            'unmatched_students' => 0,
            'unmatched_classes' => [],
        ];

        if (! $previousYear) {
            return $preview;
        }

        $previousClasses = Kelas::where('tahun_ajaran_id', $previousYear->id)
            ->whereIn('tingkat', ['10', '11', '12'])
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $existingTargetClasses = Kelas::where('tahun_ajaran_id', $targetYear->id)
            ->orderBy('id')
            ->get();

        $existingByName = $existingTargetClasses->keyBy('nama_kelas');
        $simulatedTargetClasses = $existingTargetClasses->values();
        $classesToCopy = 0;

        foreach ($previousClasses as $kelas) {
            $existing = $existingByName->get($kelas->nama_kelas);
            if (! $existing) {
                $classesToCopy++;
                $simulatedTargetClasses->push(new Kelas([
                    'nama_kelas' => $kelas->nama_kelas,
                    'jurusan' => $kelas->jurusan,
                    'tingkat' => (string) $kelas->tingkat,
                    'tahun_ajaran_id' => $targetYear->id,
                    'is_hibernated' => false,
                ]));
            } elseif ($existing->is_hibernated) {
                $classesToCopy++;
            }
        }

        $simulatedLookup = [];
        foreach ($simulatedTargetClasses as $candidate) {
            $simulatedLookup[$this->classMatchKey($candidate)] = true;
        }

        $waliToMigrate = 0;
        $occupiedSimulatedKeys = [];
        $previousWaliAssignments = WaliKelasAssignment::where('tahun_ajaran_id', $previousYear->id)
            ->where('is_active', true)
            ->with(['guru', 'kelas'])
            ->get();

        foreach ($previousWaliAssignments as $assignment) {
            if (! $assignment->guru || ! $assignment->kelas) {
                continue;
            }

            $key = $this->classMatchKey($assignment->kelas);
            if (! isset($simulatedLookup[$key]) || isset($occupiedSimulatedKeys[$key])) {
                continue;
            }

            $occupiedSimulatedKeys[$key] = true;
            $waliToMigrate++;
        }

        $guruMapelToDeactivate = GuruMapelAssignment::where('tahun_ajaran_id', $previousYear->id)
            ->where('is_active', true)
            ->count();

        $promote10To11 = 0;
        $promote11To12 = 0;
        $graduate12 = 0;
        $unmatchedStudents = 0;
        $unmatchedByClass = [];
        $promotionCache = [];

        $activeStudents = Murid::where('tahun_ajaran_id', $previousYear->id)
            ->where('status', 'aktif')
            ->with('kelas')
            ->get();

        foreach ($activeStudents as $murid) {
            $oldKelas = $murid->kelas;
            if (! $oldKelas) {
                continue;
            }

            $oldTingkat = (int) $oldKelas->tingkat;
            if ($oldTingkat === 12) {
                $graduate12++;

                continue;
            }

            if ($oldTingkat !== 10 && $oldTingkat !== 11) {
                continue;
            }

            $targetTingkat = $oldTingkat + 1;
            if (! array_key_exists($oldKelas->id, $promotionCache)) {
                $promotionCache[$oldKelas->id] = $this->matchTargetClassInCandidates(
                    $oldKelas,
                    $simulatedTargetClasses,
                    $targetTingkat
                );
            }

            if ($promotionCache[$oldKelas->id]) {
                if ($oldTingkat === 10) {
                    $promote10To11++;
                } else {
                    $promote11To12++;
                }

                continue;
            }

            $unmatchedStudents++;
            if (! isset($unmatchedByClass[$oldKelas->id])) {
                $unmatchedByClass[$oldKelas->id] = [
                    'nama_kelas' => $oldKelas->nama_kelas,
                    'target_tingkat' => $targetTingkat,
                    'student_count' => 0,
                ];
            }
            $unmatchedByClass[$oldKelas->id]['student_count']++;
        }

        return [
            'has_previous_year' => true,
            'previous_year_id' => $previousYear->id,
            'previous_year_name' => $previousYear->nama_tahun,
            'classes_to_copy' => $classesToCopy,
            'wali_to_migrate' => $waliToMigrate,
            'guru_mapel_to_deactivate' => $guruMapelToDeactivate,
            'promote_10_to_11' => $promote10To11,
            'promote_11_to_12' => $promote11To12,
            'graduate_12' => $graduate12,
            'unmatched_students' => $unmatchedStudents,
            'unmatched_classes' => array_values($unmatchedByClass),
        ];
    }

    /**
     * Kunci pencocokan kelas berdasarkan tingkat, nama_kelas, dan jurusan.
     */
    protected function classMatchKey(Kelas $kelas): string
    {
        $jurusan = $kelas->jurusan !== null && $kelas->jurusan !== '' ? (string) $kelas->jurusan : '';

        return "{$kelas->tingkat}|{$kelas->nama_kelas}|{$jurusan}";
    }

    /**
     * Cari kelas tujuan kenaikan tingkat di tahun ajaran baru berdasarkan tingkat, jurusan, dan nomor rombel.
     */
    protected function findTargetClassForPromotion(Kelas $oldKelas, int $targetYearId, int $targetTingkat): ?Kelas
    {
        $candidates = Kelas::where('tahun_ajaran_id', $targetYearId)
            ->where('tingkat', (string) $targetTingkat)
            ->when(
                $oldKelas->jurusan !== null && $oldKelas->jurusan !== '',
                fn ($q) => $q->where('jurusan', $oldKelas->jurusan),
                fn ($q) => $q->where(function ($sub) {
                    $sub->whereNull('jurusan')->orWhere('jurusan', '');
                })
            )
            ->orderBy('id')
            ->get();

        return $this->matchTargetClassInCandidates($oldKelas, $candidates, $targetTingkat);
    }

    /**
     * Cocokkan kelas tujuan kenaikan tingkat dari kumpulan kandidat kelas yang tersedia.
     */
    protected function matchTargetClassInCandidates(Kelas $oldKelas, Collection $allCandidates, int $targetTingkat): ?Kelas
    {
        $oldJurusan = $oldKelas->jurusan !== null && $oldKelas->jurusan !== ''
            ? (string) $oldKelas->jurusan
            : '';

        $candidates = $allCandidates->filter(function (Kelas $candidate) use ($targetTingkat, $oldJurusan): bool {
            if ((string) $candidate->tingkat !== (string) $targetTingkat) {
                return false;
            }

            $candidateJurusan = $candidate->jurusan !== null && $candidate->jurusan !== ''
                ? (string) $candidate->jurusan
                : '';

            return $candidateJurusan === $oldJurusan;
        })->values();

        if ($candidates->isEmpty()) {
            return null;
        }

        $oldRombel = $this->extractRombelNumber((string) $oldKelas->nama_kelas);

        if ($oldRombel !== null) {
            $rombelMatches = $candidates->filter(
                fn (Kelas $candidate) => $this->extractRombelNumber((string) $candidate->nama_kelas) === $oldRombel
            )->values();

            if ($rombelMatches->count() === 1) {
                return $rombelMatches->first();
            }

            if ($rombelMatches->count() > 1) {
                return $this->pickClosestClassByRemainder($oldKelas, $rombelMatches);
            }

            return null;
        }

        $unnumberedMatches = $candidates->filter(
            fn (Kelas $candidate) => $this->extractRombelNumber((string) $candidate->nama_kelas) === null
        )->values();

        if ($unnumberedMatches->count() === 1) {
            return $unnumberedMatches->first();
        }

        if ($unnumberedMatches->count() > 1) {
            return $this->pickClosestClassByRemainder($oldKelas, $unnumberedMatches);
        }

        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        return null;
    }

    /**
     * Tie-breaker jika ada lebih dari satu kandidat kelas dengan jurusan dan nomor rombel yang sama.
     */
    protected function pickClosestClassByRemainder(Kelas $oldKelas, Collection $matches): Kelas
    {
        $stripGradeAndNumber = static function (string $namaKelas): string {
            $normalized = preg_replace('/^(?:10|11|12|XII|XI|X)[\s\-_]*/i', '', trim($namaKelas)) ?? trim($namaKelas);
            $normalized = preg_replace('/(?:[\s\-_]*\d+)$/', '', $normalized) ?? $normalized;

            return strtolower(trim($normalized));
        };

        $oldDescriptor = $stripGradeAndNumber((string) $oldKelas->nama_kelas);

        $exactMatch = $matches->first(
            fn (Kelas $candidate) => $stripGradeAndNumber((string) $candidate->nama_kelas) === $oldDescriptor
        );

        return $exactMatch ?? $matches->first();
    }
    
    /**
     * Mendapatkan tahun ajaran sebelumnya
     */
    protected function getPreviousAcademicYear(TahunAjaran $currentYear)
    {
        return TahunAjaran::where('tahun_mulai', '<', $currentYear->tahun_mulai)
                          ->orderBy('tahun_mulai', 'desc')
                          ->first();
    }
    
    /**
     * Membersihkan data lama (opsional, untuk menghemat storage)
     */
    public function cleanupOldData($tahunAjaranId, $keepAbsensi = true)
    {
        DB::beginTransaction();
        
        try {
            $tahunAjaran = TahunAjaran::findOrFail($tahunAjaranId);
            $deletedRecords = [];
            
            // Hapus assignment lama (tapi keep record untuk audit)
            $assignmentCount = WaliKelasAssignment::where('tahun_ajaran_id', $tahunAjaranId)
                                                 ->where('is_hibernated', true)
                                                 ->count();
            
            // Jangan hapus absensi kecuali diminta khusus (untuk keperluan laporan)
            if (!$keepAbsensi) {
                $absensiCount = Absensi::where('tahun_ajaran_id', $tahunAjaranId)->delete();
                $deletedRecords['absensi'] = $absensiCount;
            }
            
            $deletedRecords['assignments'] = $assignmentCount;
            
            DB::commit();
            
            Log::info("Old data cleaned up", [
                'tahun_ajaran_id' => $tahunAjaranId,
                'deleted_records' => $deletedRecords
            ]);
            
            return [
                'success' => true,
                'message' => "Data lama tahun ajaran {$tahunAjaran->nama_tahun} berhasil dibersihkan",
                'data' => $deletedRecords
            ];
            
        } catch (Exception $e) {
            DB::rollback();
            
            Log::error("Failed to cleanup old data", [
                'tahun_ajaran_id' => $tahunAjaranId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Generate laporan migrasi tahun ajaran
     */
    public function generateMigrationReport($fromYearId, $toYearId)
    {
        $fromYear = TahunAjaran::findOrFail($fromYearId);
        $toYear = TahunAjaran::findOrFail($toYearId);
        
        return [
            'from_year' => $fromYear->nama_tahun,
            'to_year' => $toYear->nama_tahun,
            'teachers' => [
                'hibernated' => WaliKelasAssignment::where('tahun_ajaran_id', $fromYearId)
                                                  ->where('is_hibernated', true)
                                                  ->count(),
                'active_in_new_year' => WaliKelasAssignment::where('tahun_ajaran_id', $toYearId)
                                                          ->where('is_active', true)
                                                          ->count()
            ],
            'classes' => [
                'hibernated' => Kelas::where('tahun_ajaran_id', $fromYearId)
                                     ->where('is_hibernated', true)
                                     ->count(),
                'active_in_new_year' => Kelas::where('tahun_ajaran_id', $toYearId)
                                             ->where('is_hibernated', false)
                                             ->count()
            ],
            'students' => [
                'hibernated' => Murid::where('tahun_ajaran_id', $fromYearId)
                                     ->where('is_hibernated', true)
                                     ->count(),
                'active_in_new_year' => Murid::where('tahun_ajaran_id', $toYearId)
                                             ->where('is_hibernated', false)
                                             ->count()
            ]
        ];
    }
}
