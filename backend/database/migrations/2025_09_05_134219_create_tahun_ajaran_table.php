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
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tahun', 50)->unique(); // e.g., '2024/2025'
            $table->year('tahun_mulai'); // e.g., 2024
            $table->year('tahun_selesai'); // e.g., 2025
            $table->boolean('is_active')->default(false);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            
            // Index untuk pencarian cepat
            $table->index(['is_active', 'tahun_mulai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tahun_ajaran');
    }
};
