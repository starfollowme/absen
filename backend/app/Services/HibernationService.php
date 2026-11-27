<?php

namespace App\Services;

use App\Models\TahunAjaran;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Absensi;
use App\Models\WaliKelasAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class HibernationService
{
    /**
     * Hibernasi data dari tahun ajaran yang berakhir
     */
    public function hibernateAcademicYear($tahunAjaranId)
    {
        DB::beginTransaction();
        
        try {
            $tahunAjaran = TahunAjaran::findOrFail($tahunAjaranId);
            
            // Hibernasi semua kelas
            Kelas::where('tahun_ajaran_id', $tahunAjaranId)
                  ->update(['is_hibernated' => true]);
            
            // Hibernasi semua murid
            Murid::where('tahun_ajaran_id', $tahunAjaranId)
                  ->update(['is_hibernated' => true]);
            
            // Hibernasi semua assignment wali kelas
            WaliKelasAssignment::where('tahun_ajaran_id', $tahunAjaranId)
                               ->update([
                                   'is_hibernated' => true,
                                   'hibernated_at' => now()
                               ]);
            
            // Nonaktifkan tahun ajaran
            $tahunAjaran->update(['is_active' => false]);
            
            DB::commit();
            
            Log::info("Academic year hibernated successfully", [
                'tahun_ajaran_id' => $tahunAjaranId,
                'nama_tahun' => $tahunAjaran->nama_tahun
            ]);
            
            return [
                'success' => true,
                'message' => "Tahun ajaran {$tahunAjaran->nama_tahun} berhasil dihibernasi",
                'data' => [
                    'tahun_ajaran' => $tahunAjaran,
                    'hibernated_at' => now()
                ]
            ];
            
        } catch (Exception $e) {
            DB::rollback();
            
            Log::error("Failed to hibernate academic year", [
                'tahun_ajaran_id' => $tahunAjaranId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Reaktivasi data untuk tahun ajaran baru
     */
    public function reactivateForNewAcademicYear($newTahunAjaranId, array $options = [])
    {
        DB::beginTransaction();
        
        try {
            $newTahunAjaran = TahunAjaran::findOrFail($newTahunAjaranId);
            $previousTahunAjaran = $this->getPreviousAcademicYear($newTahunAjaran);
            
            $results = [
                'teachers_migrated' => 0,
                'teachers_skipped' => 0,
                'classes_reactivated' => 0,
                'students_migrated' => 0,
                'warnings' => []
            ];
            
            if ($previousTahunAjaran) {
                // Migrasi guru dari tahun sebelumnya
                $teacherResults = $this->migrateTeachers($previousTahunAjaran->id, $newTahunAjaranId, $options);
                $results['teachers_migrated'] = $teacherResults['migrated'];
                $results['teachers_skipped'] = $teacherResults['skipped'];
                
                // Migrasi kelas dan murid jika diperlukan
                if ($options['migrate_classes'] ?? false) {
                    $classResults = $this->migrateClasses($previousTahunAjaran->id, $newTahunAjaranId);
                    $results['classes_reactivated'] = $classResults['reactivated'];
                }
                
                if ($options['migrate_students'] ?? false) {
                    $studentResults = $this->migrateStudents($previousTahunAjaran->id, $newTahunAjaranId);
                    $results['students_migrated'] = $studentResults['migrated'];
                }
            }
            
            // Aktifkan tahun ajaran baru
            $newTahunAjaran->activate();
            
            DB::commit();
            
            Log::info("Academic year reactivated successfully", [
                'new_tahun_ajaran_id' => $newTahunAjaranId,
                'results' => $results
            ]);
            
            return [
                'success' => true,
                'message' => "Tahun ajaran {$newTahunAjaran->nama_tahun} berhasil diaktifkan",
                'data' => $results
            ];
            
        } catch (Exception $e) {
            DB::rollback();
            
            Log::error("Failed to reactivate academic year", [
                'tahun_ajaran_id' => $newTahunAjaranId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Migrasi guru dari tahun ajaran sebelumnya
     */
    protected function migrateTeachers($previousYearId, $currentYearId, array $options = [])
    {
        $migratedCount = 0;
        $skippedCount = 0;
        
        // Dapatkan semua guru yang aktif di tahun sebelumnya
        $teacherAssignments = WaliKelasAssignment::where('tahun_ajaran_id', $previousYearId)
                                                ->where('is_active', true)
                                                ->where('is_hibernated', false)
                                                ->with(['user', 'kelas'])
                                                ->get()
                                                ->groupBy('user_id');
        
        foreach ($teacherAssignments as $userId => $assignments) {
            try {
                $kelasIds = $assignments->pluck('kelas_id')->toArray();
                
                // Jika ada filter guru tertentu
                if (isset($options['teacher_ids']) && !in_array($userId, $options['teacher_ids'])) {
                    $skippedCount += count($assignments);
                    continue;
                }
                
                // Jika ada filter kelas tertentu
                if (isset($options['class_ids'])) {
                    $kelasIds = array_intersect($kelasIds, $options['class_ids']);
                }
                
                $result = WaliKelasAssignment::migrateFromPreviousYear(
                    $userId, 
                    $previousYearId, 
                    $currentYearId, 
                    $kelasIds
                );
                
                $migratedCount += $result['migrated'];
                $skippedCount += $result['skipped'];
                
            } catch (Exception $e) {
                $skippedCount += count($assignments);
                Log::warning("Failed to migrate teacher assignments", [
                    'user_id' => $userId,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        return [
            'migrated' => $migratedCount,
            'skipped' => $skippedCount
        ];
    }
    
    /**
     * Migrasi kelas dari tahun ajaran sebelumnya
     */
    protected function migrateClasses($previousYearId, $currentYearId)
    {
        $reactivatedCount = 0;
        
        $hibernatedClasses = Kelas::where('tahun_ajaran_id', $previousYearId)
                                  ->where('is_hibernated', true)
                                  ->get();
        
        foreach ($hibernatedClasses as $kelas) {
            // Cek apakah kelas sudah ada di tahun baru
            $existingKelas = Kelas::where('nama_kelas', $kelas->nama_kelas)
                                  ->where('jurusan', $kelas->jurusan)
                                  ->where('tingkat', $kelas->tingkat)
                                  ->where('tahun_ajaran_id', $currentYearId)
                                  ->first();
            
            if (!$existingKelas) {
                // Buat kelas baru untuk tahun ajaran baru
                Kelas::create([
                    'nama_kelas' => $kelas->nama_kelas,
                    'jurusan' => $kelas->jurusan,
                    'tingkat' => $kelas->tingkat,
                    'tahun_ajaran_id' => $currentYearId,
                    'is_hibernated' => false,
                    'wali_kelas_id' => null // Akan diset melalui assignment
                ]);
                
                $reactivatedCount++;
            }
        }
        
        return ['reactivated' => $reactivatedCount];
    }
    
    /**
     * Migrasi murid dari tahun ajaran sebelumnya
     */
    protected function migrateStudents($previousYearId, $currentYearId)
    {
        $migratedCount = 0;
        
        $hibernatedStudents = Murid::where('tahun_ajaran_id', $previousYearId)
                                   ->where('is_hibernated', true)
                                   ->with('kelas')
                                   ->get();
        
        foreach ($hibernatedStudents as $murid) {
            // Cari kelas yang sesuai di tahun ajaran baru
            $newKelas = Kelas::where('nama_kelas', $murid->kelas->nama_kelas)
                             ->where('jurusan', $murid->kelas->jurusan)
                             ->where('tingkat', $murid->kelas->tingkat)
                             ->where('tahun_ajaran_id', $currentYearId)
                             ->first();
            
            if ($newKelas) {
                // Cek apakah murid sudah ada di tahun baru
                $existingMurid = Murid::where('nis', $murid->nis)
                                     ->where('tahun_ajaran_id', $currentYearId)
                                     ->first();
                
                if (!$existingMurid) {
                    // Buat record murid baru untuk tahun ajaran baru
                    Murid::create([
                        'nis' => $murid->nis,
                        'nama' => $murid->nama,
                        'kelas_id' => $newKelas->id,
                        'gambar' => $murid->gambar,
                        'tahun_ajaran_id' => $currentYearId,
                        'is_hibernated' => false
                    ]);
                    
                    $migratedCount++;
                }
            }
        }
        
        return ['migrated' => $migratedCount];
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
