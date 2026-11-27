<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\WaliKelasAssignment;
use App\Models\GuruMapelAssignment;
use Illuminate\Support\Facades\DB;

class TeacherAssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Creates sample assignments for testing the teacher dashboard
     */
    public function run(): void
    {
        $this->command->info('🎯 Creating teacher assignments for testing...');
        
        DB::beginTransaction();
        
        try {
            $activeTahunAjaran = TahunAjaran::getActive();
            if (!$activeTahunAjaran) {
                $this->command->error('No active academic year found. Please run TahunAjaranSeeder first.');
                return;
            }

            // Get the test teacher (Budi Santoso)
            $guru = Guru::where('nip', '198501012010011001')->first();
            if (!$guru) {
                $this->command->error('Test teacher (Budi Santoso) not found. Please run GuruSeeder first.');
                return;
            }

            // Get some sample classes
            $kelas = Kelas::where('tahun_ajaran_id', $activeTahunAjaran->id)
                          ->where('is_hibernated', false)
                          ->take(5)
                          ->get();

            if ($kelas->isEmpty()) {
                $this->command->error('No classes found. Please run KelasSeeder first.');
                return;
            }

            $this->command->info("Assigning teacher: {$guru->nama} (NIP: {$guru->nip})");
            $this->command->info("Academic year: {$activeTahunAjaran->nama_tahun}");

            // Create homeroom assignments (wali kelas) - assign 2 classes
            $homeRoomClasses = $kelas->take(2);
            foreach ($homeRoomClasses as $index => $class) {
                $existing = WaliKelasAssignment::where('guru_id', $guru->id)
                    ->where('kelas_id', $class->id)
                    ->where('tahun_ajaran_id', $activeTahunAjaran->id)
                    ->first();

                if (!$existing) {
                    WaliKelasAssignment::create([
                        'guru_id' => $guru->id,
                        'kelas_id' => $class->id,
                        'tahun_ajaran_id' => $activeTahunAjaran->id,
                        'is_active' => true,
                        'is_hibernated' => false,
                        'activated_at' => now(),
                        'notes' => 'Created by TeacherAssignmentSeeder for testing'
                    ]);
                    
                    $this->command->info("  ✓ Homeroom assignment: {$class->nama_kelas}");
                } else {
                    $this->command->info("  - Homeroom assignment already exists: {$class->nama_kelas}");
                }
            }

            // Create subject teaching assignments (guru mapel) - assign 3 additional classes
            $subjectClasses = $kelas->skip(2)->take(3);
            $subjects = ['Matematika', 'Bahasa Indonesia', 'IPA'];
            
            foreach ($subjectClasses as $index => $class) {
                $subject = $subjects[$index] ?? 'Mata Pelajaran';
                
                $existing = GuruMapelAssignment::where('guru_id', $guru->id)
                    ->where('kelas_id', $class->id)
                    ->where('tahun_ajaran_id', $activeTahunAjaran->id)
                    ->first();

                if (!$existing) {
                    GuruMapelAssignment::create([
                        'guru_id' => $guru->id,
                        'kelas_id' => $class->id,
                        'tahun_ajaran_id' => $activeTahunAjaran->id,
                        'mapel' => $subject,
                        'is_active' => true,
                    ]);
                    
                    $this->command->info("  ✓ Subject assignment: {$class->nama_kelas} - {$subject}");
                } else {
                    $this->command->info("  - Subject assignment already exists: {$class->nama_kelas}");
                }
            }

            // Create assignments for other teachers as well
            $this->createOtherTeacherAssignments($activeTahunAjaran);

            DB::commit();
            $this->command->info('✅ Teacher assignments created successfully!');
            
        } catch (\Exception $e) {
            DB::rollback();
            $this->command->error('❌ Failed to create teacher assignments: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Create assignments for other teachers to have more realistic data
     */
    private function createOtherTeacherAssignments($activeTahunAjaran)
    {
        $this->command->info('📚 Creating assignments for other teachers...');
        
        $otherGurus = Guru::where('nip', '!=', '198501012010011001')->get();
        $remainingKelas = Kelas::where('tahun_ajaran_id', $activeTahunAjaran->id)
                               ->where('is_hibernated', false)
                               ->whereNotIn('id', function($query) use ($activeTahunAjaran) {
                                   $query->select('kelas_id')
                                         ->from('wali_kelas_assignments')
                                         ->where('tahun_ajaran_id', $activeTahunAjaran->id)
                                         ->where('is_active', true);
                               })
                               ->get();

        foreach ($otherGurus as $guru) {
            // Assign 1-2 classes to each teacher
            if ($remainingKelas->count() > 0) {
                $classCount = min(2, $remainingKelas->count());
                $assignedClasses = $remainingKelas->random($classCount);
                
                // Ensure $assignedClasses is always a collection
                if (!is_iterable($assignedClasses)) {
                    $assignedClasses = collect([$assignedClasses]);
                }
            } else {
                $assignedClasses = collect([]);
            }
            
            foreach ($assignedClasses as $class) {
                try {
                    WaliKelasAssignment::create([
                        'guru_id' => $guru->id,
                        'kelas_id' => $class->id,
                        'tahun_ajaran_id' => $activeTahunAjaran->id,
                        'is_active' => true,
                        'is_hibernated' => false,
                        'activated_at' => now(),
                        'notes' => 'Created by TeacherAssignmentSeeder for testing'
                    ]);
                    
                    $this->command->info("  ✓ {$guru->nama}: {$class->nama_kelas}");
                    
                    // Remove from remaining classes to avoid duplicates
                    $remainingKelas = $remainingKelas->reject(function($item) use ($class) {
                        return $item->id === $class->id;
                    });
                    
                } catch (\Exception $e) {
                    // Skip if assignment already exists or violates constraints
                    continue;
                }
            }
        }
    }
}