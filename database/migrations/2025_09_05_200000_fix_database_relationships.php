<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add missing indexes for better performance
        
        // 1. Users table indexes
        Schema::table('users', function (Blueprint $table) {
            // Add index for NIP untuk faster lookup
            if (!$this->indexExists('users', 'users_nip_index')) {
                $table->index('nip');
            }
        });
        
        // 2. Murid table indexes
        Schema::table('murid', function (Blueprint $table) {
            // Add composite index untuk query berdasarkan kelas dan tahun ajaran
            if (!$this->indexExists('murid', 'murid_kelas_tahun_index')) {
                $table->index(['kelas_id', 'tahun_ajaran_id'], 'murid_kelas_tahun_index');
            }
            
            // Add index untuk query murid aktif
            if (!$this->indexExists('murid', 'murid_hibernated_index')) {
                $table->index('is_hibernated', 'murid_hibernated_index');
            }
        });
        
        // 3. Kelas table indexes
        Schema::table('kelas', function (Blueprint $table) {
            // Add index untuk wali kelas lookup (legacy system)
            if (!$this->indexExists('kelas', 'kelas_wali_index')) {
                $table->index('wali_kelas_id', 'kelas_wali_index');
            }
        });
        
        // 4. Absensi table indexes
        Schema::table('absensi', function (Blueprint $table) {
            // Add composite indexes untuk query absensi
            if (!$this->indexExists('absensi', 'absensi_murid_date_index')) {
                $table->index(['murid_id', 'tanggal'], 'absensi_murid_date_index');
            }
            
            if (!$this->indexExists('absensi', 'absensi_tahun_status_index')) {
                $table->index(['tahun_ajaran_id', 'status'], 'absensi_tahun_status_index');
            }
            
            if (!$this->indexExists('absensi', 'absensi_user_date_index')) {
                $table->index(['user_id', 'tanggal'], 'absensi_user_date_index');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove indexes
        Schema::table('users', function (Blueprint $table) {
            if ($this->indexExists('users', 'users_nip_index')) {
                $table->dropIndex('users_nip_index');
            }
        });
        
        Schema::table('murid', function (Blueprint $table) {
            if ($this->indexExists('murid', 'murid_kelas_tahun_index')) {
                $table->dropIndex('murid_kelas_tahun_index');
            }
            if ($this->indexExists('murid', 'murid_hibernated_index')) {
                $table->dropIndex('murid_hibernated_index');
            }
        });
        
        Schema::table('kelas', function (Blueprint $table) {
            if ($this->indexExists('kelas', 'kelas_wali_index')) {
                $table->dropIndex('kelas_wali_index');
            }
        });
        
        Schema::table('absensi', function (Blueprint $table) {
            if ($this->indexExists('absensi', 'absensi_murid_date_index')) {
                $table->dropIndex('absensi_murid_date_index');
            }
            if ($this->indexExists('absensi', 'absensi_tahun_status_index')) {
                $table->dropIndex('absensi_tahun_status_index');
            }
            if ($this->indexExists('absensi', 'absensi_user_date_index')) {
                $table->dropIndex('absensi_user_date_index');
            }
        });
    }
    
    /**
     * Check if an index exists
     */
    private function indexExists(string $table, string $index): bool
    {
        try {
            $connection = Schema::getConnection();
            $schemaManager = $connection->getDoctrineSchemaManager();
            $indexes = $schemaManager->listTableIndexes($table);
            
            return isset($indexes[$index]);
        } catch (\Exception $e) {
            // Fallback to query-based check
            $database = $connection->getDatabaseName();
            $result = DB::select(
                "SELECT COUNT(*) as count FROM information_schema.statistics 
                 WHERE table_schema = ? AND table_name = ? AND index_name = ?",
                [$database, $table, $index]
            );
            
            return $result[0]->count > 0;
        }
    }
};