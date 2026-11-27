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
        Schema::create('wali_kelas_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // Guru/Wali Kelas
            $table->unsignedBigInteger('kelas_id'); // Kelas yang diampu
            $table->unsignedBigInteger('tahun_ajaran_id'); // Tahun Ajaran
            $table->boolean('is_active')->default(true); // Status aktif
            $table->boolean('is_hibernated')->default(false); // Status hibernasi
            $table->datetime('activated_at')->nullable(); // Waktu aktivasi
            $table->datetime('hibernated_at')->nullable(); // Waktu hibernasi
            $table->text('notes')->nullable(); // Catatan
            $table->timestamps();
            
            // Foreign Keys
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('kelas_id')->references('id')->on('kelas')->onDelete('cascade');
            $table->foreign('tahun_ajaran_id')->references('id')->on('tahun_ajaran')->onDelete('cascade');
            
            // Unique constraint: satu guru hanya bisa mengampu satu kelas yang sama per tahun ajaran
            $table->unique(['user_id', 'kelas_id', 'tahun_ajaran_id'], 'unique_teacher_class_year');
            
            // Indexes untuk optimisasi query
            $table->index(['user_id', 'tahun_ajaran_id', 'is_active']);
            $table->index(['tahun_ajaran_id', 'is_hibernated']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wali_kelas_assignments');
    }
};
