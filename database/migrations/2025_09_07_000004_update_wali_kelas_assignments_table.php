<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wali_kelas_assignments', function (Blueprint $table) {
            // Drop existing foreign key dan index
            $table->dropForeign(['user_id']);
            $table->dropUnique('unique_teacher_class_year');
            $table->dropIndex(['user_id', 'tahun_ajaran_id', 'is_active']);
            
            // Rename user_id ke guru_id
            $table->renameColumn('user_id', 'guru_id');
        });
        
        Schema::table('wali_kelas_assignments', function (Blueprint $table) {
            // Add foreign key to gurus table
            $table->foreign('guru_id')->references('id')->on('gurus')->onDelete('cascade');
            
            // Recreate unique constraint dan indexes dengan nama kolom baru
            $table->unique(['guru_id', 'kelas_id', 'tahun_ajaran_id'], 'unique_guru_class_year');
            $table->index(['guru_id', 'tahun_ajaran_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wali_kelas_assignments', function (Blueprint $table) {
            // Drop foreign key dan constraints
            $table->dropForeign(['guru_id']);
            $table->dropUnique('unique_guru_class_year');
            $table->dropIndex(['guru_id', 'tahun_ajaran_id', 'is_active']);
            
            // Rename guru_id back to user_id
            $table->renameColumn('guru_id', 'user_id');
        });
        
        Schema::table('wali_kelas_assignments', function (Blueprint $table) {
            // Restore original foreign key and constraints
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['user_id', 'kelas_id', 'tahun_ajaran_id'], 'unique_teacher_class_year');
            $table->index(['user_id', 'tahun_ajaran_id', 'is_active']);
        });
    }
};
