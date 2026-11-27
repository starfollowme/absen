<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Jadikan kolom guru_id nullable agar absensi oleh murid tidak gagal
        Schema::table('absensi', function (Blueprint $table) {
            try {
                $table->dropForeign(['guru_id']);
            } catch (\Throwable $e) {
                // abaikan jika FK belum ada
            }
        });

        // Ubah tipe kolom menjadi nullable tanpa doctrine/dbal
        DB::statement('ALTER TABLE `absensi` MODIFY `guru_id` BIGINT UNSIGNED NULL');

        // Tambahkan kembali FK dengan on delete set null
        Schema::table('absensi', function (Blueprint $table) {
            try {
                $table->foreign('guru_id')
                    ->references('id')->on('gurus')
                    ->nullOnDelete(); // SET NULL saat guru dihapus
            } catch (\Throwable $e) {
                // abaikan jika gagal menambah FK (mis. duplikasi); tidak kritis untuk fungsionalitas
            }
        });
    }

    public function down(): void
    {
        // Kembalikan ke NOT NULL (tidak direkomendasikan; hanya untuk rollback)
        Schema::table('absensi', function (Blueprint $table) {
            try {
                $table->dropForeign(['guru_id']);
            } catch (\Throwable $e) {
                // ignore
            }
        });

        DB::statement('ALTER TABLE `absensi` MODIFY `guru_id` BIGINT UNSIGNED NOT NULL');

        Schema::table('absensi', function (Blueprint $table) {
            try {
                $table->foreign('guru_id')
                    ->references('id')->on('gurus')
                    ->cascadeOnDelete();
            } catch (\Throwable $e) {
                // ignore
            }
        });
    }
};

