<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TahunAjaran;
use App\Models\Kelas;
use App\Models\Murid;
use App\Models\Absensi;
use App\Models\WaliKelasAssignment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class TahunAjaranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Seeder ini akan:
     * 1. Membuat tahun ajaran default
     * 2. Migrasi data existing ke sistem tahun ajaran
     */
    public function run(): void
    {
        DB::beginTransaction();
        
        try {
            // 1. Buat tahun ajaran default
            $this->createDefaultAcademicYears();
            
            // 2. Migrasi data existing
            $this->migrateExistingData();
            
            // 3. Buat assignment untuk wali kelas existing
            $this->createWaliKelasAssignments();
            
            DB::commit();
            
            $this->command->info('✅ Seeder tahun ajaran berhasil dijalankan');
            
        } catch (\Exception $e) {
            DB::rollback();
            
            Log::error('Failed to seed academic years', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            $this->command->error('❌ Gagal menjalankan seeder: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Membuat tahun ajaran default
     */
    protected function createDefaultAcademicYears()
    {
        $this->command->info('📅 Membuat tahun ajaran default...');
        
        $currentYear = Carbon::now()->year;
        $currentMonth = Carbon::now()->month;
        
        // Tentukan tahun ajaran berdasarkan bulan saat ini
        // Jika bulan Juli-Desember, tahun ajaran dimulai dari tahun ini
        // Jika bulan Januari-Juni, tahun ajaran dimulai dari tahun lalu
        if ($currentMonth >= 7) {
            $startYear = $currentYear;
            $endYear = $currentYear + 1;
        } else {
            $startYear = $currentYear - 1;
            $endYear = $currentYear;
        }
        
        // Buat beberapa tahun ajaran
        $academicYears = [
            [
                'tahun_mulai' => $startYear - 1,
                'tahun_selesai' => $startYear,
                'is_active' => false,
                'deskripsi' => 'Tahun ajaran sebelumnya (untuk testing hibernasi)'
            ],
            [
                'tahun_mulai' => $startYear,
                'tahun_selesai' => $endYear,
                'is_active' => true,
                'deskripsi' => 'Tahun ajaran aktif saat ini'
            ],
            [
                'tahun_mulai' => $endYear,
                'tahun_selesai' => $endYear + 1,
                'is_active' => false,
                'deskripsi' => 'Tahun ajaran yang akan datang'
            ]
        ];
        
        foreach ($academicYears as $yearData) {
            $tahunAjaran = TahunAjaran::where('tahun_mulai', $yearData['tahun_mulai'])
                                     ->where('tahun_selesai', $yearData['tahun_selesai'])
                                     ->first();
            
            if (!$tahunAjaran) {
                $tahunAjaran = new TahunAjaran();
                $tahunAjaran->tahun_mulai = $yearData['tahun_mulai'];
                $tahunAjaran->tahun_selesai = $yearData['tahun_selesai'];
                $tahunAjaran->is_active = $yearData['is_active'];
                $tahunAjaran->deskripsi = $yearData['deskripsi'];
                $tahunAjaran->generateNamaTahun();
                $tahunAjaran->save();
                
                $this->command->info("   ✓ Tahun ajaran {$tahunAjaran->nama_tahun} dibuat");
            } else {
                $this->command->info("   - Tahun ajaran {$tahunAjaran->nama_tahun} sudah ada");
            }
        }
    }
    
    /**
     * Migrasi data existing ke sistem tahun ajaran
     */
    protected function migrateExistingData()
    {
        $this->command->info('🔄 Migrasi data existing...');
        
        $activeTahunAjaran = TahunAjaran::getActive();
        if (!$activeTahunAjaran) {
            throw new \Exception('Tidak ada tahun ajaran aktif');
        }
        
        // Migrasi kelas yang belum punya tahun_ajaran_id
        $kelasWithoutYear = Kelas::whereNull('tahun_ajaran_id')->count();
        if ($kelasWithoutYear > 0) {
            Kelas::whereNull('tahun_ajaran_id')
                  ->update([
                      'tahun_ajaran_id' => $activeTahunAjaran->id,
                      'is_hibernated' => false
                  ]);
            
            $this->command->info("   ✓ {$kelasWithoutYear} kelas dimigrasikan ke tahun ajaran {$activeTahunAjaran->nama_tahun}");
        }
        
        // Migrasi murid yang belum punya tahun_ajaran_id
        $muridWithoutYear = Murid::whereNull('tahun_ajaran_id')->count();
        if ($muridWithoutYear > 0) {
            Murid::whereNull('tahun_ajaran_id')
                  ->update([
                      'tahun_ajaran_id' => $activeTahunAjaran->id,
                      'is_hibernated' => false
                  ]);
            
            $this->command->info("   ✓ {$muridWithoutYear} murid dimigrasikan ke tahun ajaran {$activeTahunAjaran->nama_tahun}");
        }
        
        // Migrasi absensi yang belum punya tahun_ajaran_id
        $absensiWithoutYear = Absensi::whereNull('tahun_ajaran_id')->count();
        if ($absensiWithoutYear > 0) {
            Absensi::whereNull('tahun_ajaran_id')
                    ->update(['tahun_ajaran_id' => $activeTahunAjaran->id]);
            
            $this->command->info("   ✓ {$absensiWithoutYear} data absensi dimigrasikan ke tahun ajaran {$activeTahunAjaran->nama_tahun}");
        }
    }
    
    /**
     * Membuat assignment untuk wali kelas yang sudah ada
     */
    protected function createWaliKelasAssignments()
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('kelas', 'wali_kelas_id')) {
            return;
        }

        $this->command->info('👥 Membuat assignment wali kelas...');
        
        $activeTahunAjaran = TahunAjaran::getActive();
        if (!$activeTahunAjaran) {
            return;
        }
        
        // Ambil semua kelas yang punya wali kelas
        $kelasWithWali = Kelas::whereNotNull('wali_kelas_id')
                              ->where('tahun_ajaran_id', $activeTahunAjaran->id)
                              ->with('waliKelas')
                              ->get();
        
        $assignmentCount = 0;
        $skippedCount = 0;
        
        foreach ($kelasWithWali as $kelas) {
            // Cek apakah assignment sudah ada
            $existingAssignment = WaliKelasAssignment::where('guru_id', $kelas->wali_kelas_id)
                                                     ->where('kelas_id', $kelas->id)
                                                     ->where('tahun_ajaran_id', $activeTahunAjaran->id)
                                                     ->first();
            
            if (!$existingAssignment) {
                try {
                    WaliKelasAssignment::create([
                        'guru_id' => $kelas->wali_kelas_id,
                        'kelas_id' => $kelas->id,
                        'tahun_ajaran_id' => $activeTahunAjaran->id,
                        'is_active' => true,
                        'is_hibernated' => false,
                        'activated_at' => now(),
                        'notes' => 'Dibuat otomatis dari data existing'
                    ]);
                    
                    $assignmentCount++;
                    
                } catch (\Exception $e) {
                    $skippedCount++;
                    $this->command->warn("   ⚠️  Gagal membuat assignment untuk {$kelas->waliKelas->name} - {$kelas->nama_kelas}: {$e->getMessage()}");
                }
            } else {
                $skippedCount++;
            }
        }
        
        $this->command->info("   ✓ {$assignmentCount} assignment wali kelas dibuat");
        if ($skippedCount > 0) {
            $this->command->info("   - {$skippedCount} assignment sudah ada atau dilewati");
        }
        
        // Validasi batas maksimal kelas per guru
        $this->validateTeacherLimits($activeTahunAjaran);
    }
    
    /**
     * Validasi batas maksimal kelas per guru
     */
    protected function validateTeacherLimits($tahunAjaran)
    {
        $this->command->info('🔍 Validasi batas kelas per guru...');
        
        $teacherStats = WaliKelasAssignment::where('tahun_ajaran_id', $tahunAjaran->id)
                                          ->where('is_active', true)
                                          ->where('is_hibernated', false)
                                          ->select('guru_id', DB::raw('COUNT(*) as class_count'))
                                          ->groupBy('guru_id')
                                          ->having('class_count', '>', WaliKelasAssignment::MAX_CLASSES_PER_TEACHER)
                                          ->with('guru')
                                          ->get();
        
        if ($teacherStats->count() > 0) {
            $this->command->warn('   ⚠️  Ditemukan guru yang melebihi batas maksimal kelas:');
            
            foreach ($teacherStats as $stat) {
                $guru = \App\Models\Guru::find($stat->guru_id);
                $this->command->warn("      - {$guru->nama}: {$stat->class_count} kelas (maksimal " . WaliKelasAssignment::MAX_CLASSES_PER_TEACHER . ")");
            }
            
            $this->command->warn('   💡 Silakan hibernasi beberapa kelas atau ubah assignment secara manual.');
        } else {
            $this->command->info('   ✓ Semua guru dalam batas maksimal kelas yang diizinkan');
        }
    }
    
    /**
     * Membuat sample data untuk testing (optional)
     */
    protected function createSampleData()
    {
        if (!app()->environment('local', 'development')) {
            return;
        }
        
        $this->command->info('🧪 Membuat sample data untuk testing...');
        
        // Implementasi sample data jika diperlukan
        // Bisa dibuat kelas, murid, dan assignment sample untuk testing
    }
}
