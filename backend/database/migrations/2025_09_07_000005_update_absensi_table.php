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
        // Check if user_id column still exists and needs to be renamed
        if (Schema::hasColumn('absensi', 'user_id')) {
            Schema::table('absensi', function (Blueprint $table) {
                // Drop existing foreign key for user_id only
                $table->dropForeign(['user_id']);
                
                // Rename only user_id to guru_id, keep murid_id as is
                $table->renameColumn('user_id', 'guru_id');
            });
        }
        
        Schema::table('absensi', function (Blueprint $table) {
            // Add new foreign key for guru_id only if it doesn't exist, keep existing murid_id foreign key
            $foreignKeys = collect(DB::select("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'absensi' AND COLUMN_NAME = 'guru_id' AND REFERENCED_TABLE_NAME IS NOT NULL"))->pluck('CONSTRAINT_NAME');
            
            if ($foreignKeys->isEmpty()) {
                $table->foreign('guru_id')->references('id')->on('gurus')->onDelete('cascade');
            }
            
            // Add tahun_ajaran_id if not exists
            if (!Schema::hasColumn('absensi', 'tahun_ajaran_id')) {
                $table->unsignedBigInteger('tahun_ajaran_id')->after('guru_id');
                $table->foreign('tahun_ajaran_id')->references('id')->on('tahun_ajaran')->onDelete('cascade');
            }
            
            // Add indexes only if they don't exist
            $indexes = collect(DB::select("SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'absensi'"))->pluck('INDEX_NAME');
            
            if (!$indexes->contains('absensi_murid_id_tanggal_index')) {
                $table->index(['murid_id', 'tanggal']);
            }
            if (!$indexes->contains('absensi_guru_id_tanggal_index')) {
                $table->index(['guru_id', 'tanggal']);
            }
            if (!$indexes->contains('absensi_tahun_ajaran_id_tanggal_index')) {
                $table->index(['tahun_ajaran_id', 'tanggal']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absensi', function (Blueprint $table) {
            // Drop foreign keys
            $table->dropForeign(['guru_id']);
            $table->dropForeign(['tahun_ajaran_id']);
            
            // Drop indexes
            $table->dropIndex(['murid_id', 'tanggal']);
            $table->dropIndex(['guru_id', 'tanggal']);
            $table->dropIndex(['tahun_ajaran_id', 'tanggal']);
            
            // Rename columns back
            $table->renameColumn('guru_id', 'user_id');
            
            // Drop tahun_ajaran_id if it was added
            $table->dropColumn('tahun_ajaran_id');
        });
        
        Schema::table('absensi', function (Blueprint $table) {
            // Restore original foreign key
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }
};
